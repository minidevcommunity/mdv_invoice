<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $now  = date('Y-m-d H:i:s');
        $data = [
            [
                'username'          => 'admin',
                'email'             => 'admin@example.com',
                'password'          => password_hash('password123', PASSWORD_BCRYPT),
                'name'              => 'Administrator',
                'role'              => 'admin',
                'status'            => 'active',
                'email_verified_at' => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'username'          => 'inactive_user',
                'email'             => 'inactive@example.com',
                'password'          => password_hash('password123', PASSWORD_BCRYPT),
                'name'              => 'Inactive User',
                'role'              => 'staff',
                'status'            => 'inactive',
                'email_verified_at' => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ];

        foreach ($data as $user) {
            $existing = $this->db->table('users')->where('username', $user['username'])->get()->getRow();
            if (! $existing) {
                $this->db->table('users')->insert($user);
                $userId = (int) $this->db->insertID();
            } else {
                $userId = (int) $existing->id;
            }

            if ($userId > 0 && $this->db->tableExists('user_roles')) {
                $hasRole = $this->db->table('user_roles')
                    ->where('user_id', $userId)
                    ->where('role_slug', $user['role'])
                    ->countAllResults();
                if ($hasRole === 0) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $userId,
                        'role_slug'  => $user['role'],
                        'is_primary' => 1,
                        'created_at' => $now,
                    ]);
                }
            }
        }
    }
}
