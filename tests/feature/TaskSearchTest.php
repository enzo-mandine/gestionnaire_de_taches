<?php

use App\Controllers\Tasks;
use App\Models\TaskModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TaskTestFixtures;

/**
 * @internal
 */
final class TaskSearchTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use TaskTestFixtures;

    protected $namespace = 'App';

    protected $DBGroup = 'tests';

    public function testSearchMatchesTitleAndDescriptionOfCurrentUserOnly(): void
    {
        $user  = $this->createUser('alice@example.com');
        $other = $this->createUser('bob@example.com');
        $this->insertTask($user['id'], 'Réunion client', 'Préparer le dossier', 'haute');
        $this->insertTask($user['id'], 'Courses', 'Acheter une réunion de fruits', 'basse');
        $this->insertTask($user['id'], 'Sport', 'Aller courir', 'moyenne');
        $this->insertTask($other['id'], 'Réunion secrète de Bob', '', 'haute');

        $page = $this->withSession(['user' => $user])->get('/tasks', ['q' => 'réunion']);

        $page->assertOK();
        $page->assertSee('Réunion client');
        $page->assertSee('Courses');
        $page->assertDontSee('Sport');
        $page->assertDontSee('Réunion secrète de Bob');
        $page->assertSee('2 tâches trouvées');
    }

    public function testSearchTreatsLikeWildcardsAsPlainCharacters(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Remise de 50% fournisseur', '', 'haute');
        $this->insertTask($user['id'], 'Tâche ordinaire', '', 'haute');

        $page = $this->withSession(['user' => $user])->get('/tasks', ['q' => '%']);

        $page->assertSee('Remise de 50% fournisseur');
        $page->assertDontSee('Tâche ordinaire');
    }

    public function testPriorityFilterKeepsOnlyMatchingTasks(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Urgence', '', 'haute');
        $this->insertTask($user['id'], 'Détente', '', 'basse');

        $page = $this->withSession(['user' => $user])->get('/tasks', ['priority' => 'haute']);

        $page->assertSee('Urgence');
        $page->assertDontSee('Détente');
        $page->assertSee('1 tâche trouvée');
    }

    public function testUnknownPriorityFilterIsIgnored(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Urgence', '', 'haute');
        $this->insertTask($user['id'], 'Détente', '', 'basse');

        $page = $this->withSession(['user' => $user])->get('/tasks', ['priority' => 'nimporte']);

        $page->assertOK();
        $page->assertSee('Urgence');
        $page->assertSee('Détente');
        $page->assertSee('2 tâches au total');
    }

    public function testBoardWithoutFilterShowsTotalAndNoLimitNotice(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Unique', '', 'haute');

        $page = $this->withSession(['user' => $user])->get('/tasks');

        $page->assertSee('1 tâche au total');
        $page->assertDontSee('Affichage limité');
    }

    public function testBoardShowsOnlyTheMostRecentTasksBeyondTheLimit(): void
    {
        $user  = $this->createUser('alice@example.com');
        $extra = 5;
        $total = Tasks::BOARD_LIMIT + $extra;
        $rows  = [];

        for ($i = 1; $i <= $total; $i++) {
            $rows[] = [
                'user_id'     => $user['id'],
                'title'       => sprintf('Tâche %03d', $i),
                'description' => '',
                'status'      => 'pending',
                'priority'    => 'basse',
            ];
        }
        (new TaskModel())->insertBatch($rows);

        $page = $this->withSession(['user' => $user])->get('/tasks');

        $page->assertOK();
        $page->assertSee(sprintf('Affichage limité aux %d tâches les plus récentes sur %d', Tasks::BOARD_LIMIT, $total));
        $page->assertSee(sprintf('Tâche %03d', $total));
        $page->assertSee(sprintf('Tâche %03d', $extra + 1));
        $page->assertDontSee(sprintf('Tâche %03d', $extra));
        $page->assertDontSee('Tâche 001');
    }

    public function testArrayFilterParametersAreIgnored(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Urgence', '', 'haute');

        $page = $this->withSession(['user' => $user])->get('/tasks?q[]=x&priority[]=haute');

        $page->assertOK();
        $page->assertSee('Urgence');
        $page->assertSee('1 tâche au total');
    }

    public function testTaskFormsKeepTheActiveFilters(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Urgence', '', 'haute');
        $id = (int) (new TaskModel())->where('user_id', $user['id'])->first()['id'];

        $page = $this->withSession(['user' => $user])->get('/tasks', ['q' => 'urg', 'priority' => 'haute']);

        $query = '?q=urg&amp;priority=haute';
        $page->assertSee(site_url('tasks/create') . $query);
        $page->assertSee(site_url('tasks/' . $id . '/update') . $query);
        $page->assertSee(site_url('tasks/' . $id . '/status') . $query);
        $page->assertSee(site_url('tasks/' . $id . '/delete') . $query);
    }

    public function testActionsRedirectToTheFilteredBoard(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Urgence', '', 'haute');
        $id = (int) (new TaskModel())->where('user_id', $user['id'])->first()['id'];

        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/update?q=urg&priority=haute', [
            csrf_token() => csrf_hash(),
            'title'      => 'Urgence modifiée',
            'description' => '',
            'status'     => 'in_progress',
            'priority'   => 'haute',
            'due_date'   => '',
        ]);

        $response->assertRedirectTo(site_url('tasks') . '?q=urg&priority=haute');

        $response = $this->withSession(['user' => $user])->post('/tasks/' . $id . '/delete?priority[]=x', [
            csrf_token() => csrf_hash(),
        ]);

        $response->assertRedirectTo(site_url('tasks'));
    }

    public function testInvalidUpdateReopensEditFormForTaskOutsideTheBoard(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->insertTask($user['id'], 'Ancienne tâche', '', 'basse');
        $id = (int) (new TaskModel())->where('user_id', $user['id'])->first()['id'];

        // La tâche ne correspond pas au filtre affiché après l'erreur.
        $page = $this->withSession(['user' => $user, 'openEditTaskModal' => $id, '__ci_vars' => ['openEditTaskModal' => 'new']])
            ->get('/tasks', ['priority' => 'haute']);

        $page->assertOK();
        $page->assertSee('data-reopen="true"');
        $page->assertSee(site_url('tasks/' . $id . '/update') . '?priority=haute');
    }

    private function insertTask(int $userId, string $title, string $description, string $priority): void
    {
        (new TaskModel())->insert([
            'user_id'     => $userId,
            'title'       => $title,
            'description' => $description,
            'status'      => 'pending',
            'priority'    => $priority,
        ]);
    }
}
