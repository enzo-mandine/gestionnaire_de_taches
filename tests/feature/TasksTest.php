<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class TasksTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testTaskBoardDisplaysPriorityAndDueDate(): void
    {
        $response = $this->withSession([
            'user' => [
                'id'  => 1,
                'nom' => 'Alice Example',
            ],
        ])->get('/tasks');

        $response->assertSee('Priorité : haute');
        $response->assertSee('Échéance :');
        $response->assertSee('10/12/2026');
    }
}
