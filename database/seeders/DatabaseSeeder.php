<?php

namespace Database\Seeders;

use App\Actions\Organizations\CreateOrganization;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (config('demo.enabled')) {
            $this->call(DemoSeeder::class);

            return;
        }

        // Local development: one verified admin who owns an organization.
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'is_admin' => true,
        ]);

        app(CreateOrganization::class)->handle($user, 'Test Organization');
    }
}
