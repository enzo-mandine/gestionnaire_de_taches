<?php

use App\Models\TaskModel;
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

}
