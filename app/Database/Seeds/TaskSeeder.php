<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Faker\Factory;

class TaskSeeder extends Seeder
{
    public function run()
    {
        $faker = Factory::create();
        $now = date('Y-m-d H:i:s');
        $data = [];

        $this->call(UserSeeder::class);

        $userIds = array_map(
            'intval',
            array_column(
                $this->db->table('users')
                    ->select('id')
                    ->whereIn('id', range(1, 10))
                    ->get()
                    ->getResultArray(),
                'id',
            ),
        );

        for ($i = 0; $i < 50; $i++) {
            $data[] = [
                'title' => $faker->sentence(6, true),
                'description' => $faker->paragraph(3, true),
                'status' => $faker->randomElement(['pending', 'in_progress', 'completed']),
                'priority' => $faker->randomElement(['basse', 'moyenne', 'haute']),
                'created_at' => $now,
                'updated_at' => $now,
                'user_id' => $faker->randomElement($userIds),
            ];
        }

        $this->db->table('tasks')->insertBatch($data);
    }
}
