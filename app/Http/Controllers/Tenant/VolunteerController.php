<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\LogVolunteerHoursRequest;
use App\Http\Requests\UpdateVolunteerRequest;
use App\Models\Volunteer;
use App\Models\VolunteerHour;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Tenant-admin volunteer roster: review signups, filter by skill/status, log
 * hours, and issue a certificate of appreciation (PDF).
 */
class VolunteerController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $skill = $request->string('skill')->toString();

        $volunteers = Volunteer::query()
            ->withSum('hours as total_minutes', 'minutes')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($skill !== '', fn ($q) => $q->whereJsonContains('skills', $skill))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Volunteer $v): array => [
                'id' => $v->id,
                'name' => $v->name,
                'email' => $v->email,
                'phone' => $v->phone,
                'skills' => $v->skills ?? [],
                'status' => $v->status,
                'total_hours' => round(((int) $v->getAttribute('total_minutes')) / 60, 1),
                'created_at' => $v->created_at?->toDateString(),
            ])
            ->all();

        return Inertia::render('tenant/volunteers/index', [
            'volunteers' => $volunteers,
            'filters' => ['status' => $status, 'skill' => $skill],
            'allSkills' => $this->allSkills(),
            'stats' => [
                'total' => Volunteer::count(),
                'active' => Volunteer::where('status', Volunteer::STATUS_ACTIVE)->count(),
                'pending' => Volunteer::where('status', Volunteer::STATUS_PENDING)->count(),
                'hours' => round(((int) VolunteerHour::sum('minutes')) / 60, 1),
            ],
        ]);
    }

    public function show(Volunteer $volunteer): Response
    {
        return Inertia::render('tenant/volunteers/show', [
            'volunteer' => [
                'id' => $volunteer->id,
                'name' => $volunteer->name,
                'email' => $volunteer->email,
                'phone' => $volunteer->phone,
                'skills' => $volunteer->skills ?? [],
                'availability' => $volunteer->availability ?? [],
                'status' => $volunteer->status,
                'notes' => $volunteer->notes,
                'total_hours' => $volunteer->totalHours(),
            ],
            'hours' => $volunteer->hours()->orderByDesc('date')->orderByDesc('id')->get()
                ->map(fn (VolunteerHour $h): array => [
                    'id' => $h->id,
                    'hours' => round($h->minutes / 60, 2),
                    'date' => $h->date->toDateString(),
                    'note' => $h->note,
                ])->all(),
            'availabilityOptions' => Volunteer::AVAILABILITY,
        ]);
    }

    public function update(UpdateVolunteerRequest $request, Volunteer $volunteer): RedirectResponse
    {
        $data = $request->validated();

        $volunteer->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'skills' => $data['skills'] ?? [],
            'availability' => $data['availability'] ?? [],
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('status', 'Volunteer updated.');
    }

    public function destroy(Volunteer $volunteer): RedirectResponse
    {
        $volunteer->delete();

        return redirect()
            ->route('tenant.volunteers.index')
            ->with('status', 'Volunteer removed.');
    }

    public function logHours(LogVolunteerHoursRequest $request, Volunteer $volunteer): RedirectResponse
    {
        $data = $request->validated();

        $volunteer->hours()->create([
            'minutes' => (int) round(((float) $data['hours']) * 60),
            'date' => $data['date'],
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', 'Hours logged.');
    }

    public function destroyHours(Volunteer $volunteer, VolunteerHour $hour): RedirectResponse
    {
        abort_if($hour->volunteer_id !== $volunteer->id, 404);

        $hour->delete();

        return back()->with('status', 'Hours entry removed.');
    }

    /**
     * A printable certificate of appreciation (PDF) for the volunteer's hours.
     */
    public function certificate(Volunteer $volunteer): HttpResponse
    {
        $tenant = tenant();

        return Pdf::loadView('volunteers.certificate', [
            'organization' => (string) $tenant->name,
            'brand' => $tenant->primaryColor(),
            'logo' => $tenant->logo_url,
            'name' => $volunteer->name,
            'hours' => $volunteer->totalHours(),
            'issuedAt' => now()->format('F j, Y'),
        ])->download('certificate-'.$volunteer->id.'.pdf');
    }

    /**
     * Distinct skills across all volunteers, for the filter dropdown.
     *
     * @return array<int, string>
     */
    private function allSkills(): array
    {
        return Volunteer::query()
            ->whereNotNull('skills')
            ->pluck('skills')
            ->flatMap(fn ($skills): array => is_array($skills) ? $skills : [])
            ->map(fn ($skill): string => (string) $skill)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
