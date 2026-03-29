<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenant = \App\Models\Tenant::create([
            'name' => 'AgentCIS Demo Tenant'
        ]);

        $user = \App\Models\User::factory()->create([
            'name' => 'AgentCIS Admin',
            'email' => 'admin@agentcis.com',
            'password' => bcrypt('password'),
            'tenant_id' => $tenant->id
        ]);

        // Create a default user for receiving notifications
        \App\Models\User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@agentcis.com',
            'tenant_id' => $tenant->id
        ]);
    }
}
