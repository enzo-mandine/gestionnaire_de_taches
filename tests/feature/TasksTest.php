<?php

use App\Models\TaskModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class TasksTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';

    protected $DBGroup = 'tests';

    public function testBoardDisplaysOnlyCurrentUsersTasksAndCreateForm(): void
    {
        $user = $this->createUser('alice@example.com');
        $otherUser = $this->createUser('bob@example.com');
        $tasks = new TaskModel();
        $tasks->insert([
            'title' => 'Tâche personnelle',
            'description' => 'Description personnelle',
            'status' => 'pending',
            'priority' => 'haute',
            'due_date' => '2026-12-10',
            'user_id' => $user['id'],
        ]);
        $tasks->insert([
            'title' => 'Tâche privée de Bob',
            'description' => '',
            'status' => 'pending',
            'priority' => 'basse',
            'user_id' => $otherUser['id'],
        ]);

        $page = $this->withSession(['user' => $user])->get('/tasks');
        $page->assertOK();
        $page->assertSee('Tâche personnelle');
        $page->assertDontSee('Tâche privée de Bob');
        $page->assertSee('10/12/2026');

        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//button[@data-bs-target="#createTaskModal"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//form[@method="post" and contains(@action, "tasks/create")]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//input[@name="title" and @required]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//textarea[@name="description"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//select[@name="priority" and @required]/option[@value=""]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal"]//select[@name="priority" and @required]/option[@value=""]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//input[@name="due_date"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="has_due_date" and not(@checked) and @aria-controls="taskDueDateFields"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="taskDueDateFields" and @hidden]//input[@name="due_date" and @disabled]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//input[@name="' . csrf_token() . '"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal" and @data-reopen="false"]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/task-board.js") and @defer]')->length);
        $this->assertSame(1, $xpath->query('//article[@tabindex="0" and @data-update-url]')->length);
        $this->assertSame(1, $xpath->query('//article[@draggable="true" and contains(@data-status-url, "/status")]')->length);
        $this->assertSame(3, $xpath->query('//section[contains(@class, "kanban-column") and @data-status]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="changeTaskStatusForm" and @method="post"]//input[@name="' . csrf_token() . '"]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-title="Tâche personnelle"]/span[contains(@class, "kanban-card-priority") and contains(., "haute")]')->length);
        $this->assertSame(1, $xpath->query('//article//button[@data-bs-target="#deleteTaskModal" and @aria-label]/*[local-name()="svg"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal"]//form[@method="post"]//input[@name="' . csrf_token() . '"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="deleteTaskModal"]//form[@method="post"]//input[@name="' . csrf_token() . '"]')->length);
    }

    public function testCreatingTaskPersistsItForCurrentUserAndShowsItOnBoard(): void
    {
        $user = $this->createUser('alice@example.com');
        $otherUser = $this->createUser('bob@example.com');

        $response = $this->withSession(['user' => $user])->post('/tasks/create', [
            csrf_token() => csrf_hash(),
            'title' => '  Préparer le planning  ',
            'description' => '  Organiser la semaine  ',
            'priority' => 'haute',
            'due_date' => '2026-12-10',
            'status' => 'completed',
            'user_id' => $otherUser['id'],
        ]);

        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('success');
        $task = (new TaskModel())->where('user_id', $user['id'])->first();
        $this->assertNotNull($task);
        $this->assertSame('Préparer le planning', $task['title']);
        $this->assertSame('Organiser la semaine', $task['description']);
        $this->assertSame('pending', $task['status']);
        $this->assertSame('haute', $task['priority']);
        $this->assertSame('2026-12-10', $task['due_date']);
        $this->assertSame((int) $user['id'], (int) $task['user_id']);

        $page = $this->withSession($_SESSION)->get('/tasks');
        $page->assertSee('Préparer le planning');
        $page->assertSee('10/12/2026');
    }

    public function testBoardGroupsTasksAndKeepsEmptyColumns(): void
    {
        $user = $this->createUser('alice@example.com');
        $tasks = new TaskModel();
        foreach ([
            ['title' => 'Première tâche', 'status' => 'pending', 'priority' => 'basse'],
            ['title' => 'Deuxième tâche', 'status' => 'pending', 'priority' => 'moyenne'],
            ['title' => 'Tâche terminée', 'status' => 'completed', 'priority' => 'haute'],
        ] as $task) {
            $tasks->insert($task + ['description' => '', 'user_id' => $user['id']]);
        }

        $page = $this->withSession(['user' => $user])->get('/tasks');
        $page->assertOK();
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(2, $xpath->query('//section[@aria-labelledby="column-pending"]//article')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="column-completed"]//article[h3="Tâche terminée"]')->length);
        $this->assertSame(0, $xpath->query('//section[@aria-labelledby="column-in_progress"]//article')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="column-in_progress"]//div[contains(@class, "kanban-empty")]')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="column-pending"]//span[contains(@class, "kanban-count") and normalize-space()="2"]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-title="Première tâche"]/span[contains(@class, "kanban-card-priority") and contains(., "basse")]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-title="Deuxième tâche"]/span[contains(@class, "kanban-card-priority") and contains(., "moyenne")]')->length);
        $this->assertSame(1, $xpath->query('//article[@data-title="Tâche terminée"]/span[contains(@class, "kanban-card-priority") and contains(., "haute")]')->length);
    }

    public function testTaskWithoutDueDateDisplaysItsTitleAndPriority(): void
    {
        $user = $this->createUser('alice@example.com');
        (new TaskModel())->insert([
            'title' => 'Tâche sans échéance',
            'description' => 'Description à masquer',
            'priority' => 'basse',
            'status' => 'completed',
            'user_id' => $user['id'],
        ]);

        $page = $this->withSession(['user' => $user])->get('/tasks');
        $page->assertSee('Tâche sans échéance');
        $page->assertDontSee('Échéance :');
        $page->assertDontSee('Créée le');
    }

    public function testCreatingTaskWithOptionalFieldsEmpty(): void
    {
        $user = $this->createUser('alice@example.com');
        $response = $this->withSession(['user' => $user])->post('/tasks/create', [
            csrf_token() => csrf_hash(),
            'title' => 'Tâche simple',
            'description' => '',
            'priority' => 'moyenne',
        ]);

        $response->assertRedirectTo('/tasks');
        $task = (new TaskModel())->where('user_id', $user['id'])->first();
        $this->assertNotNull($task);
        $this->assertSame('moyenne', $task['priority']);
        $this->assertNull($task['due_date']);
    }

    public function testDatabaseRejectsNullPriority(): void
    {
        $user = $this->createUser('alice@example.com');

        $this->expectException(DatabaseException::class);
        $this->db->table('tasks')->insert([
            'title' => 'Tâche sans priorité',
            'description' => '',
            'priority' => null,
            'user_id' => $user['id'],
        ]);
    }

    public function testTaskSeederAssignsValidPriorities(): void
    {
        $this->seed(\App\Database\Seeds\TaskSeeder::class);
        $tasks = (new TaskModel())->findAll();

        $this->assertCount(50, $tasks);
        foreach ($tasks as $task) {
            $this->assertContains($task['priority'], ['basse', 'moyenne', 'haute']);
        }
    }

    #[DataProvider('invalidTasks')]
    public function testInvalidTaskReopensFormWithoutSaving(array $overrides, string $invalidField): void
    {
        $user = $this->createUser('alice@example.com');
        $data = array_replace([
            'title' => 'Titre conservé',
            'description' => 'Description conservée',
            'priority' => 'haute',
            'has_due_date' => '1',
            'due_date' => '2026-12-10',
        ], $overrides);
        $data[csrf_token()] = csrf_hash();

        $response = $this->withSession(['user' => $user])->post('/tasks/create', $data);
        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('errors');
        $response->assertSessionHas('openCreateTaskModal', true);
        $this->assertArrayHasKey($invalidField, $_SESSION['errors']);
        $this->assertSame(0, (new TaskModel())->countAllResults());

        $page = $this->withSession($_SESSION)->get('/tasks');
        $page->assertSee('Le formulaire contient des erreurs');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal" and @data-reopen="true"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal"]//div[@role="alert"]')->length);
        $this->assertSame($data['title'], $xpath->query('//input[@name="title"]')->item(0)->getAttribute('value'));
        $this->assertSame($data['description'], $xpath->query('//textarea[@name="description"]')->item(0)->textContent);
        $this->assertSame($data['due_date'], $xpath->query('//input[@name="due_date"]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//input[@name="has_due_date" and @checked]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="taskDueDateFields" and not(@hidden)]//input[@name="due_date" and not(@disabled)]')->length);
        if ($invalidField !== 'priority') {
            $this->assertSame($data['priority'], $xpath->query('//select[@name="priority"]/option[@selected]')->item(0)->getAttribute('value'));
        }
    }

    public static function invalidTasks(): array
    {
        return [
            'blank title' => [['title' => '   '], 'title'],
            'long title' => [['title' => str_repeat('a', 256)], 'title'],
            'invalid priority' => [['priority' => 'urgente'], 'priority'],
            'empty priority' => [['priority' => ''], 'priority'],
            'invalid date' => [['due_date' => '2026-02-30'], 'due_date'],
            'enabled empty date' => [['title' => '', 'due_date' => ''], 'title'],
        ];
    }

    public function testAnonymousUserCannotCreateTask(): void
    {
        $response = $this->post('/tasks/create', [
            csrf_token() => csrf_hash(),
            'title' => 'Tâche anonyme',
        ]);

        $response->assertRedirectTo('login');
        $this->assertSame(0, (new TaskModel())->countAllResults());
    }

    public function testCreatingTaskRequiresCsrfToken(): void
    {
        $user = $this->createUser('alice@example.com');
        try {
            $this->withSession(['user' => $user])->post('/tasks/create', [
                'title' => 'Tâche sans jeton',
            ]);
            $this->fail('Une requête sans jeton CSRF doit être rejetée.');
        } catch (SecurityException $exception) {
            $this->assertSame(403, $exception->getCode());
        }
        $this->assertSame(0, (new TaskModel())->countAllResults());
    }

    public function testTaskCanBeEditedIncludingItsStatusAndOptionalFields(): void
    {
        $user = $this->createUser('alice@example.com');
        $otherUser = $this->createUser('bob@example.com');
        $id = $this->createTask($user['id']);
        $untouchedId = $this->createTask($user['id']);

        $page = $this->withSession(['user' => $user])->get('/tasks');
        $page->assertOK();
        $page->assertSee('Tâche initiale');
        $page->assertSee('Description initiale');
        $this->assertStringContainsString('2026-12-10', $page->getBody());
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//article[contains(@data-update-url, "/tasks/' . $id . '/update") and @data-title="Tâche initiale" and @data-description="Description initiale" and @data-status="pending" and @data-priority="haute" and @data-due-date="2026-12-10"]')->length);

        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/update', [
            csrf_token() => csrf_hash(),
            'title' => '  Tâche modifiée  ',
            'description' => 'Nouvelle description',
            'status' => 'in_progress',
            'priority' => 'basse',
            'due_date' => '',
            'user_id' => $otherUser['id'],
        ]);
        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('success');

        $task = (new TaskModel())->find($id);
        $this->assertSame('Tâche modifiée', $task['title']);
        $this->assertSame('Nouvelle description', $task['description']);
        $this->assertSame('in_progress', $task['status']);
        $this->assertSame('basse', $task['priority']);
        $this->assertNull($task['due_date']);
        $this->assertSame((int) $user['id'], (int) $task['user_id']);
        $this->assertSame('Tâche initiale', (new TaskModel())->find($untouchedId)['title']);
        $board = $this->withSession($_SESSION)->get('/tasks');
        $board->assertSee('Tâche modifiée');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($board->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="column-in_progress"]//article//h3[text()="Tâche modifiée"]')->length);
    }

    #[DataProvider('validStatuses')]
    public function testMovingTaskChangesOnlyItsStatus(string $status): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/status', [
            csrf_token() => csrf_hash(),
            'status' => $status,
            'title' => 'Ne pas modifier',
        ]);

        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('success');
        $task = (new TaskModel())->find($id);
        $this->assertSame($status, $task['status']);
        $this->assertSame('Tâche initiale', $task['title']);
        $this->assertSame('Description initiale', $task['description']);
        $this->assertSame('haute', $task['priority']);
        $this->assertSame('2026-12-10', $task['due_date']);
        $this->assertSame((int) $user['id'], (int) $task['user_id']);

        $page = $this->withSession($_SESSION)->get('/tasks');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//section[@data-status="' . $status . '"]//article[@data-title="Tâche initiale"]')->length);
    }

    public static function validStatuses(): array
    {
        return [
            'pending' => ['pending'],
            'in progress' => ['in_progress'],
            'completed' => ['completed'],
        ];
    }

    public function testMovingTaskRejectsInvalidStatus(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/status', [
            csrf_token() => csrf_hash(),
            'status' => 'inconnu',
        ]);

        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('error');
        $this->assertSame('pending', (new TaskModel())->find($id)['status']);
    }

    public function testInvalidUpdateKeepsExistingTaskAndRestoresForm(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/update', [
            csrf_token() => csrf_hash(),
            'title' => 'Titre conservé "A&B"',
            'description' => 'Description conservée',
            'status' => 'autre',
            'priority' => 'urgente',
            'due_date' => '2026-02-30',
        ]);

        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('errors');
        $response->assertSessionHas('openEditTaskModal', $id);
        $this->assertArrayHasKey('status', $_SESSION['errors']);
        $this->assertArrayHasKey('priority', $_SESSION['errors']);
        $this->assertArrayHasKey('due_date', $_SESSION['errors']);
        $task = (new TaskModel())->find($id);
        $this->assertSame('Tâche initiale', $task['title']);
        $this->assertSame('pending', $task['status']);

        $page = $this->withSession($_SESSION)->get('/tasks');
        $page->assertSee('Le formulaire contient des erreurs');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal" and @data-reopen="true"]//form[contains(@action, "/tasks/' . $id . '/update")]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal"]//div[@role="alert"]')->length);
        $this->assertSame('Titre conservé "A&B"', $xpath->query('//div[@id="editTaskModal"]//input[@name="title"]')->item(0)->getAttribute('value'));
        $this->assertSame('Description conservée', $xpath->query('//div[@id="editTaskModal"]//textarea[@name="description"]')->item(0)->textContent);
        $this->assertSame('', $xpath->query('//div[@id="createTaskModal"]//input[@name="title"]')->item(0)->getAttribute('value'));
    }

    public function testUpdateWithoutPriorityIsRejected(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/update', [
            csrf_token() => csrf_hash(),
            'title' => 'Titre modifié',
            'description' => '',
            'status' => 'pending',
        ]);

        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('openEditTaskModal', $id);
        $this->assertArrayHasKey('priority', $_SESSION['errors']);
        $task = (new TaskModel())->find($id);
        $this->assertSame('Tâche initiale', $task['title']);
        $this->assertSame('haute', $task['priority']);
    }

    public function testTaskDeletionRequiresConfirmationAndRemovesTask(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $untouchedId = $this->createTask($user['id']);
        $page = $this->withSession(['user' => $user])->get('/tasks');
        $page->assertOK();
        $page->assertSee('Tâche initiale');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//button[@data-bs-target="#deleteTaskModal" and contains(@data-delete-url, "/tasks/' . $id . '/delete") and @data-title="Tâche initiale"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="deleteTaskModal"]//form[@method="post"]')->length);
        $this->assertNotNull((new TaskModel())->find($id));

        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/delete', [
            csrf_token() => csrf_hash(),
        ]);
        $response->assertRedirectTo('/tasks');
        $response->assertSessionHas('success');
        $this->assertNull((new TaskModel())->find($id));
        $this->assertNotNull((new TaskModel())->find($untouchedId));
    }

    public function testInvalidEditPreservesSelectionsInTheCorrectModal(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/update', [
            csrf_token() => csrf_hash(),
            'title' => '',
            'description' => 'Texte conservé',
            'status' => 'completed',
            'priority' => 'basse',
            'due_date' => '2026-12-11',
        ]);
        $response->assertRedirectTo('/tasks');

        $page = $this->withSession($_SESSION)->get('/tasks');
        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal" and @data-reopen="true"]//select[@name="status"]/option[@value="completed" and @selected]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal"]//select[@name="priority"]/option[@value="basse" and @selected]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="editTaskModal"]//input[@name="due_date" and @value="2026-12-11"]')->length);
        $this->assertSame(1, $xpath->query('//div[@id="createTaskModal" and @data-reopen="false"]//input[@name="due_date" and @disabled]')->length);
    }

    #[DataProvider('otherTaskActions')]
    public function testCannotAccessOrModifyAnotherUsersTask(string $method, string $action): void
    {
        $user = $this->createUser('alice@example.com');
        $otherUser = $this->createUser('bob@example.com');
        $id = $this->createTask($otherUser['id']);
        $path = '/tasks/' . $id . '/' . $action;
        $data = [
            csrf_token() => csrf_hash(),
            'title' => 'Modification interdite',
            'status' => 'completed',
        ];
        $request = $this->withSession(['user' => $user]);
        try {
            $method === 'get' ? $request->get($path) : $request->post($path, $data);
            $this->fail('Une tâche appartenant à un autre utilisateur doit être introuvable.');
        } catch (PageNotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }
        $task = (new TaskModel())->find($id);
        $this->assertSame('Tâche initiale', $task['title']);
        $this->assertSame('pending', $task['status']);
    }

    public static function otherTaskActions(): array
    {
        return [
            'update' => ['post', 'update'],
            'status' => ['post', 'status'],
            'delete' => ['post', 'delete'],
        ];
    }

    #[DataProvider('otherTaskActions')]
    public function testAnonymousUserCannotAccessTaskActions(string $method, string $action): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $path = '/tasks/' . $id . '/' . $action;
        $response = $method === 'get'
            ? $this->get($path)
            : $this->post($path, [csrf_token() => csrf_hash()]);
        $response->assertRedirectTo('login');
        $this->assertNotNull((new TaskModel())->find($id));
    }

    #[DataProvider('writeTaskActions')]
    public function testTaskChangesRequireCsrfToken(string $action): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        try {
            $this->withSession(['user' => $user])->post('/tasks/' . $id . '/' . $action, [
                'title' => 'Tâche modifiée',
                'status' => 'completed',
            ]);
            $this->fail('Une requête sans jeton CSRF doit être rejetée.');
        } catch (SecurityException $exception) {
            $this->assertSame(403, $exception->getCode());
        }
        $task = (new TaskModel())->find($id);
        $this->assertSame('Tâche initiale', $task['title']);
        $this->assertSame('pending', $task['status']);
    }

    public static function writeTaskActions(): array
    {
        return [
            'update' => ['update'],
            'status' => ['status'],
            'delete' => ['delete'],
        ];
    }

    private function createTask(int $userId): int
    {
        return (int) (new TaskModel())->insert([
            'user_id' => $userId,
            'title' => 'Tâche initiale',
            'description' => 'Description initiale',
            'status' => 'pending',
            'priority' => 'haute',
            'due_date' => '2026-12-10',
        ]);
    }

    private function createUser(string $email): array
    {
        $id = (new UserModel())->insert([
            'nom' => 'Test User',
            'email' => $email,
            'password_hash' => password_hash('StrongPassword123', PASSWORD_DEFAULT),
        ]);

        return ['id' => $id, 'nom' => 'Test User', 'email' => $email];
    }
}
