<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('DISPATCH_ADMIN_EMAIL');
        $password = env('DISPATCH_ADMIN_PASSWORD');

        if (!$email || !$password || str_contains($password, 'ChangeThisBeforeDeployment')) {
            throw new RuntimeException('Set a unique DISPATCH_ADMIN_EMAIL and strong DISPATCH_ADMIN_PASSWORD in the deployment environment before seeding the administrator.');
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => env('DISPATCH_ADMIN_NAME', 'Rosewell Administrator'), 'password' => $password, 'role' => 'admin'],
        );

        $dispatcherEmail = env('DISPATCHER_EMAIL');
        $dispatcherPassword = env('DISPATCHER_PASSWORD');
        if ($dispatcherEmail && $dispatcherPassword) {
            User::updateOrCreate(
                ['email' => $dispatcherEmail],
                ['name' => env('DISPATCHER_NAME', 'Rosewell Dispatcher'), 'password' => $dispatcherPassword, 'role' => 'dispatcher'],
            );
        }
    }
}
