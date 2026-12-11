<?php

use App\Models\TaskModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TaskTestFixtures;

/**
 * @internal
 */
final class TaskStatusTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use TaskTestFixtures;

    protected $namespace = 'App';

    protected $DBGroup = 'tests';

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

    public function testAjaxStatusChangesReturnFreshCsrfTokens(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $token = csrf_hash();

        foreach (['in_progress', 'completed'] as $status) {
            $response = $this->withSession(['user' => $user])
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/tasks/' . $id . '/status', [
                    csrf_token() => $token,
                    'status' => $status,
                ]);
            $response->assertOK();
            $result = json_decode($response->getJSON(), true);
            $this->assertTrue($result['success']);
            $this->assertNotEmpty($result['csrfHash']);
            $this->assertNotSame($token, $result['csrfHash']);
            $this->assertSame(csrf_hash(), $result['csrfHash']);
            $this->assertSame($status, (new TaskModel())->find($id)['status']);
            $token = $result['csrfHash'];
        }
    }

    public function testAjaxStatusChangeRejectsInvalidStatusWithFreshCsrfToken(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        $token = csrf_hash();
        $response = $this->withSession(['user' => $user])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/tasks/' . $id . '/status', [
                csrf_token() => $token,
                'status' => 'inconnu',
            ]);

        $response->assertStatus(422);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['message']);
        $this->assertNotSame($token, $result['csrfHash']);
        $this->assertSame(csrf_hash(), $result['csrfHash']);
        $this->assertSame('pending', (new TaskModel())->find($id)['status']);
    }

    public function testAjaxStatusChangeRequiresCsrfToken(): void
    {
        $user = $this->createUser('alice@example.com');
        $id = $this->createTask($user['id']);
        try {
            $this->withSession(['user' => $user])
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/tasks/' . $id . '/status', ['status' => 'completed']);
            $this->fail('Une requête AJAX sans jeton CSRF doit être rejetée.');
        } catch (SecurityException $exception) {
            $this->assertSame(403, $exception->getCode());
        }
        $this->assertSame('pending', (new TaskModel())->find($id)['status']);
    }

    public function testAjaxCannotMoveAnotherUsersTask(): void
    {
        $user = $this->createUser('alice@example.com');
        $otherUser = $this->createUser('bob@example.com');
        $id = $this->createTask($otherUser['id']);
        try {
            $this->withSession(['user' => $user])
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/tasks/' . $id . '/status', [
                    csrf_token() => csrf_hash(),
                    'status' => 'completed',
                ]);
            $this->fail("La tâche d'un autre utilisateur doit être introuvable.");
        } catch (PageNotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }
        $this->assertSame('pending', (new TaskModel())->find($id)['status']);
    }
}
