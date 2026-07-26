<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Predictable accounts for Postman / manual testing ───────────
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $alice = User::factory()->create([
            'name' => 'Alice Rahman',
            'email' => 'alice@example.com',
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob Islam',
            'email' => 'bob@example.com',
        ]);

        $carol = User::factory()->create([
            'name' => 'Carol Chowdhury',
            'email' => 'carol@example.com',
        ]);

        // Extra random members so filters/pagination have something to chew on.
        User::factory(6)->create();

        // ── Engineering: Alice owns it, Bob + Carol are members ─────────
        $engineering = Team::factory()->create([
            'name' => 'Engineering',
            'created_by' => $alice->id,
        ]);
        $engineering->members()->attach($alice->id, ['role' => 'owner']);
        $engineering->members()->attach($bob->id, ['role' => 'member']);
        $engineering->members()->attach($carol->id, ['role' => 'member']);

        // ── Marketing: Bob owns it, Alice is a member (Carol is not) ────
        $marketing = Team::factory()->create([
            'name' => 'Marketing',
            'created_by' => $bob->id,
        ]);
        $marketing->members()->attach($bob->id, ['role' => 'owner']);
        $marketing->members()->attach($alice->id, ['role' => 'member']);

        // ── Projects + tasks for Engineering ─────────────────────────────
        $apiRevamp = Project::factory()->create([
            'team_id' => $engineering->id,
            'name' => 'Task Management API',
            'status' => 'active',
            'created_by' => $alice->id,
        ]);

        $mobileApp = Project::factory()->create([
            'team_id' => $engineering->id,
            'name' => 'Mobile App Revamp',
            'status' => 'on_hold',
            'created_by' => $bob->id,
        ]);

        $engineers = [$alice->id, $bob->id, $carol->id];

        foreach ([$apiRevamp, $mobileApp] as $project) {
            Task::factory()
                ->count(6)
                ->state(fn () => [
                    'project_id' => $project->id,
                    'assigned_to' => fake()->randomElement([...$engineers, null]),
                    'created_by' => fake()->randomElement($engineers),
                ])
                ->create();
        }

        // ── Project + tasks for Marketing ────────────────────────────────
        $launchCampaign = Project::factory()->create([
            'team_id' => $marketing->id,
            'name' => 'Q3 Launch Campaign',
            'status' => 'active',
            'created_by' => $bob->id,
        ]);

        Task::factory()
            ->count(5)
            ->state(fn () => [
                'project_id' => $launchCampaign->id,
                'assigned_to' => fake()->randomElement([$alice->id, $bob->id, null]),
                'created_by' => $bob->id,
            ])
            ->create();

        // ── A handful of unrelated teams so pagination has real volume ──
        Team::factory(3)
            ->has(Project::factory()->count(2)->has(Task::factory()->count(4)))
            ->hasAttached(User::factory()->count(3), ['role' => 'member'], 'members')
            ->create();

        $this->command?->info('Seeded demo data. Test accounts (password for all: "password"):');
        $this->command?->table(
            ['Role', 'Email', 'Notes'],
            [
                ['admin', 'admin@example.com', 'Full access to everything'],
                ['member', 'alice@example.com', 'Owns Engineering, member of Marketing'],
                ['member', 'bob@example.com', 'Owns Marketing, member of Engineering'],
                ['member', 'carol@example.com', 'Member of Engineering only'],
            ]
        );
    }
}
