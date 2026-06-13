<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
      
        $roles = ['admin', 'landlord', 'user'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

     
        $admin = User::updateOrCreate(
            ['email' => 'quantran@gmail.com'], // Mình tự đổi email cho khớp với tên bạn nhé
            [
                'name' => 'Quân Trần',
                'slug' => Str::slug('Quân Trần'),
                'phone' => '0123456789',
                'password' => '12345678',
            ]
        );

        $admin->syncRoles(['admin']);

       
        $fakeUsers = [
            ['name' => 'Nguyễn Văn A', 'email' => 'a@gmail.com', 'role' => 'landlord'],
            ['name' => 'Trần Thị B', 'email' => 'b@gmail.com', 'role' => 'landlord'],
            ['name' => 'Lê Văn C', 'email' => 'c@gmail.com', 'role' => 'landlord'],
            ['name' => 'Phạm Thị D', 'email' => 'd@gmail.com', 'role' => 'landlord'],
            ['name' => 'Hoàng Văn E', 'email' => 'e@gmail.com', 'role' => 'landlord'],
        ];

        foreach ($fakeUsers as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'slug' => Str::slug($item['name']),
                    'phone' => '09' . rand(10000000, 99999999),
                    'password' => '12345678',
                ]
            );

            $user->syncRoles([$item['role']]);
        }
    }
}