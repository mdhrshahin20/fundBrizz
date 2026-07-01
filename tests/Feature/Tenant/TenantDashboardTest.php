<?php

namespace Tests\Feature\Tenant;

use App\Models\Project;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Dash Co',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'dash']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_the_dashboard_reports_tenant_scoped_project_and_task_counts(): void
    {
        $owner = $this->tenant->run(function () {
            $project = Project::factory()->create();
            Task::factory()->count(3)->create(['project_id' => $project->id, 'is_completed' => false]);
            Task::factory()->completed()->create(['project_id' => $project->id]);

            $user = User::create([
                'name' => 'Owner',
                'email' => 'owner@dash.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });

        $this->actingAs($owner)
            ->get('http://dash.'.Tenant::centralDomain().'/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/dashboard')
                ->where('stats.projects', 1)
                ->where('stats.open_tasks', 3)
                ->where('stats.completed_tasks', 1)
                ->where('stats.members', 1)
                ->has('recentProjects', 1)
            );
    }
}
