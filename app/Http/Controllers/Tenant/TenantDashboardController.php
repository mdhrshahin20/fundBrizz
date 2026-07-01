<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantDashboardController extends Controller
{
    /**
     * The tenant's main dashboard. Runs entirely against the tenant database.
     */
    public function index(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/dashboard', [
            'workspace' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'trial_ends_at' => $tenant->trial_ends_at,
            ],
            'stats' => [
                'members' => User::query()->count(),
                'projects' => Project::query()->count(),
                'open_tasks' => Task::query()->where('is_completed', false)->count(),
                'completed_tasks' => Task::query()->where('is_completed', true)->count(),
            ],
            'recentProjects' => Project::query()->latest()->take(5)->get()->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'total_tasks' => $project->tasks()->count(),
                'completed_tasks' => $project->tasks()->where('is_completed', true)->count(),
            ]),
        ]);
    }
}
