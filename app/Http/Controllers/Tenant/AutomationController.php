<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAutomationRequest;
use App\Http\Requests\UpdateAutomationRequest;
use App\Models\Automation;
use App\Models\Message;
use App\Support\Automations\AutomationEngine;
use App\Support\Automations\AutomationRecipes;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin marketing automations: add a recipe, tune its steps, toggle it on.
 * The engine ({@see AutomationEngine}) does the sending.
 */
class AutomationController extends Controller
{
    /** @var array<string, string> */
    private const TRIGGER_LABELS = [
        Automation::TRIGGER_DONATION_COMPLETED => 'After a donation',
        Automation::TRIGGER_DONATION_ABANDONED => 'Abandoned donation',
    ];

    public function index(): Response
    {
        $automations = Automation::query()
            ->withCount(['runs as enrolled_count'])
            ->latest()
            ->get()
            ->map(fn (Automation $a): array => [
                'id' => $a->id,
                'name' => $a->name,
                'trigger' => $a->trigger,
                'trigger_label' => self::TRIGGER_LABELS[$a->trigger] ?? $a->trigger,
                'enabled' => $a->enabled,
                'steps_count' => count($a->steps),
                'enrolled_count' => (int) $a->getAttribute('enrolled_count'),
            ])
            ->all();

        return Inertia::render('tenant/automations/index', [
            'automations' => $automations,
            'recipes' => $this->recipeCatalog(),
            'stats' => [
                'total' => count($automations),
                'active' => Automation::where('enabled', true)->count(),
                'sent' => Message::whereNotNull('automation_id')->count(),
            ],
        ]);
    }

    public function store(StoreAutomationRequest $request): RedirectResponse
    {
        $recipe = AutomationRecipes::find($request->validated()['recipe']);

        // Validated by the request rule; the null-guard keeps static analysis happy.
        if ($recipe === null) {
            abort(404);
        }

        $automation = Automation::create([
            'name' => $recipe['name'],
            'trigger' => $recipe['trigger'],
            'conditions' => $recipe['conditions'],
            'steps' => $recipe['steps'],
            'enabled' => false,
        ]);

        return redirect()
            ->route('tenant.automations.show', $automation)
            ->with('status', 'Automation added — review the steps, then switch it on.');
    }

    public function show(Automation $automation): Response
    {
        $recent = Message::query()
            ->where('automation_id', $automation->id)
            ->with('donor:id,name')
            ->latest('id')
            ->take(50)
            ->get()
            ->map(fn (Message $m): array => [
                'name' => $m->donor?->name,
                'to_address' => $m->to_address,
                'status' => $m->status,
                'sent_at' => $m->sent_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('tenant/automations/show', [
            'automation' => [
                'id' => $automation->id,
                'name' => $automation->name,
                'trigger' => $automation->trigger,
                'trigger_label' => self::TRIGGER_LABELS[$automation->trigger] ?? $automation->trigger,
                'enabled' => $automation->enabled,
                'conditions' => $automation->conditions,
                'steps' => $automation->steps,
            ],
            'mergeTags' => ['first_name', 'donor_name', 'organization', 'amount', 'campaign'],
            'messages' => $recent,
            'sentCount' => count($recent),
        ]);
    }

    public function update(UpdateAutomationRequest $request, Automation $automation): RedirectResponse
    {
        $data = $request->validated();

        $automation->update([
            'name' => $data['name'],
            'enabled' => $data['enabled'],
            'steps' => array_map(fn (array $step): array => [
                'delay_hours' => (int) $step['delay_hours'],
                'channel' => $step['channel'],
                'subject' => $step['subject'],
                'body' => $step['body'],
            ], $data['steps']),
        ]);

        return back()->with('status', 'Automation saved.');
    }

    public function destroy(Automation $automation): RedirectResponse
    {
        $automation->delete();

        return redirect()
            ->route('tenant.automations.index')
            ->with('status', 'Automation deleted.');
    }

    /**
     * The add-a-recipe gallery.
     *
     * @return array<int, array{key: string, name: string, description: string, trigger_label: string, steps_count: int}>
     */
    private function recipeCatalog(): array
    {
        return collect(AutomationRecipes::all())
            ->map(fn (array $recipe, string $key): array => [
                'key' => $key,
                'name' => $recipe['name'],
                'description' => $recipe['description'],
                'trigger_label' => self::TRIGGER_LABELS[$recipe['trigger']] ?? $recipe['trigger'],
                'steps_count' => count($recipe['steps']),
            ])
            ->values()
            ->all();
    }
}
