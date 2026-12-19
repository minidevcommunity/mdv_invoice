<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SuperadminSeeder extends Seeder
{
    public function run()
    {
        $now        = date('Y-m-d H:i:s');
        $superadmin = [
            'username'          => 'superadmin',
            'email'             => 'superadmin@mdvinvoice.local',
            'password'          => password_hash('superadmin123', PASSWORD_BCRYPT),
            'name'              => 'Super Admin',
            'role'              => 'superadmin',
            'status'            => 'active',
            'email_verified_at' => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ];

        $existing = $this->db->table('users')
            ->groupStart()
                ->where('username', $superadmin['username'])
                ->orWhere('email', $superadmin['email'])
            ->groupEnd()
            ->get()
            ->getRow();

        if (! $existing) {
            $this->db->table('users')->insert($superadmin);
            $userId = (int) $this->db->insertID();
        } else {
            $userId = (int) $existing->id;
            $this->db->table('users')->where('id', $userId)->update([
                'role'              => 'superadmin',
                'status'            => 'active',
                'password'          => $superadmin['password'],
                'email_verified_at' => $now,
                'updated_at'        => $now,
            ]);
        }

        if ($userId > 0 && $this->db->tableExists('user_roles')) {
            $hasRole = $this->db->table('user_roles')
                ->where('user_id', $userId)
                ->where('role_slug', 'superadmin')
                ->countAllResults();
            if ($hasRole === 0) {
                $this->db->table('user_roles')->insert([
                    'user_id'    => $userId,
                    'role_slug'  => 'superadmin',
                    'is_primary' => 1,
                    'created_at' => $now,
                ]);
            }
        }
    }
}
