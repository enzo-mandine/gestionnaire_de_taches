<?php

use App\Models\TaskModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\TaskTestFixtures;

/**
 * @internal
 */
final class TaskOwnershipTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use TaskTestFixtures;

    protected $namespace = 'App';

    protected $DBGroup = 'tests';

    public function testTaskWithoutOwnerIsRejectedByTheDatabase(): void
    {
        $this->expectException(DatabaseException::class);

        (new TaskModel())->insert([
            'user_id'     => null,
            'title'       => 'Tâche orpheline',
            'description' => '',
            'status'      => 'pending',
            'priority'    => 'basse',
        ]);
    }

    public function testTaskWithUnknownOwnerIsRejectedByTheDatabase(): void
    {
        $this->expectException(DatabaseException::class);

        $this->createTask(999999);
    }

    public function testDeletingAUserDeletesTheirTasksOnly(): void
    {
        $alice = $this->createUser('alice@example.com');
        $bob   = $this->createUser('bob@example.com');
        $this->createTask($alice['id']);
        $this->createTask($alice['id']);
        $bobTaskId = $this->createTask($bob['id']);

        (new UserModel())->delete($alice['id']);

        $tasks = new TaskModel();
        $this->assertSame(0, $tasks->where('user_id', $alice['id'])->countAllResults());
        $this->assertSame(1, $tasks->countAllResults());
        $this->assertNotNull($tasks->find($bobTaskId));
    }
}
