<?php

namespace Tests\Support;

use App\Models\TaskModel;
use App\Models\UserModel;

trait TaskTestFixtures
{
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
