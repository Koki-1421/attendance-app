<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * 一般ユーザーと管理者の初期データを生成する。
     */
    public function run(): void
    {
        $users = [
            [
                'name' => '一般ユーザーA',
                'email' => 'user1@example.com',
                'admin_status' => false,
            ],
            [
                'name' => '一般ユーザーB',
                'email' => 'user2@example.com',
                'admin_status' => false,
            ],
            [
                'name' => '管理者',
                'email' => 'user3@example.com',
                'admin_status' => true,
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew([
                'email' => $data['email'],
            ]);

            $user->name = $data['name'];
            $user->password = Hash::make('password');
            $user->admin_status = $data['admin_status'];
            $user->email_verified_at = now();

            $user->save();
        }
    }
}
