<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FreshUsersSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->delete();

        // 1 Superadmin
        User::create([
            'name' => 'Rajibul Islam',
            'first_name' => 'Rajibul',
            'last_name' => 'Islam',
            'display_name' => 'Rajibul Islam',
            'email' => 'rajibul@eclicksoftwares.in',
            'password' => Hash::make('12345678'),
            'role' => 'superadmin',
            'status' => 'active',
        ]);

        // 2 Admins
        for ($i = 1; $i <= 2; $i++) {
            User::create([
                'name' => "Admin User {$i}",
                'first_name' => 'Admin',
                'last_name' => "User {$i}",
                'display_name' => "Admin {$i}",
                'email' => "admin{$i}@sayobrightfuture.com.au",
                'password' => Hash::make('12345678'),
                'role' => 'admin',
                'status' => 'active',
                'module_permissions' => ['dashboard', 'media', 'pages', 'banners', 'blog', 'testimonials', 'services', 'menus', 'faqs', 'inquiries', 'settings', 'smtp'],
            ]);
        }

        // 3 Editors (no page creation)
        for ($i = 1; $i <= 3; $i++) {
            User::create([
                'name' => "Editor User {$i}",
                'first_name' => 'Editor',
                'last_name' => "User {$i}",
                'display_name' => "Editor {$i}",
                'email' => "editor{$i}@sayobrightfuture.com.au",
                'password' => Hash::make('12345678'),
                'role' => 'editor',
                'status' => 'active',
                'module_permissions' => ['dashboard', 'media', 'pages', 'banners', 'blog', 'testimonials', 'services', 'faqs'],
            ]);
        }

        // 6 Authors (blog posts only, own posts only)
        for ($i = 1; $i <= 6; $i++) {
            User::create([
                'name' => "Author User {$i}",
                'first_name' => 'Author',
                'last_name' => "User {$i}",
                'display_name' => "Author {$i}",
                'email' => "author{$i}@sayobrightfuture.com.au",
                'password' => Hash::make('12345678'),
                'role' => 'author',
                'status' => 'active',
                'module_permissions' => ['dashboard', 'blog'],
            ]);
        }
    }
}
