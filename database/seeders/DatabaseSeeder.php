<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts. These are public on purpose: judges use them to log in to the live demo.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@veridesk.test'], [
            'name' => 'Demo Admin',
            'role' => 'admin',
            'password' => 'veridesk-admin',
        ]);

        User::updateOrCreate(['email' => 'reviewer@veridesk.test'], [
            'name' => 'Demo Reviewer',
            'role' => 'reviewer',
            'password' => 'veridesk-reviewer',
        ]);

    }
}
