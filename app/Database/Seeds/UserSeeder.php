<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        for ($id = 1; $id <= 10; $id++) {
            $userExists = $this->db->table('users')
                ->where('id', $id)
                ->countAllResults() > 0;

            if ($userExists) {
                continue;
            }

            $email = "user{$id}@example.invalid";
            $suffix = 1;

            while ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
                $email = "user{$id}-{$suffix}@example.invalid";
                $suffix++;
            }

            $this->db->table('users')->insert([
                'id'            => $id,
                'nom'           => $id === 1 ? 'Admin' : "Utilisateur {$id}",
                'email'         => $email,
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
