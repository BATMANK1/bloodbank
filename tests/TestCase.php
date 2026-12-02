<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seed the roles and permissions from config/permissions.php.
     */
    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * Assert that an Artisan command is in the schedule (routes/console.php) with this cron expression.
     */
    protected function assertScheduled(string $command, string $expression): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, $command));

        $this->assertCount(1, $events, "$command is not scheduled");
        $this->assertSame($expression, $events->first()->expression);
    }

    /**
     * Create a user with the given role (roles must be seeded first).
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }
}
