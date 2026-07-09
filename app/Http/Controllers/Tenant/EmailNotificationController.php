<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmailSettingsRequest;
use App\Http\Requests\UpdateEmailTemplateRequest;
use App\Mail\TenantNotificationMail;
use App\Models\EmailTemplate;
use App\Support\TenantEmailTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The tenant's email-notification centre: outbound "from" settings plus an editor
 * (with live preview) for each transactional email sent to donors and the team.
 */
class EmailNotificationController extends Controller
{
    public function index(): Response
    {
        $tenant = tenant();

        $templates = collect(TenantEmailTemplates::all())->map(function (array $def, string $key): array {
            $resolved = EmailTemplate::resolve($key);

            return [
                'key' => $key,
                'label' => $def['label'],
                'audience' => $def['audience'],
                'description' => $def['description'],
                'subject' => $resolved['subject'],
                'body' => $resolved['body'],
                'enabled' => $resolved['enabled'],
            ];
        })->values();

        return Inertia::render('tenant/emails', [
            'settings' => $tenant->emailSettings(),
            'templates' => $templates,
            'tags' => TenantEmailTemplates::TAGS,
            'sampleContext' => TenantEmailTemplates::sampleContext(),
            'branding' => $tenant->branding(),
        ]);
    }

    public function updateSettings(UpdateEmailSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'email_notifications_enabled' => (bool) ($data['enabled'] ?? false),
            'email_from_name' => $data['from_name'] ?? null,
            'email_from_address' => $data['from_address'] ?? null,
            'email_reply_to' => $data['reply_to'] ?? null,
        ])->save();

        return back()->with('status', 'Email settings saved.');
    }

    public function updateTemplate(UpdateEmailTemplateRequest $request, string $key): RedirectResponse
    {
        abort_unless(TenantEmailTemplates::has($key), 404);

        $data = $request->validated();

        EmailTemplate::query()->updateOrCreate(
            ['key' => $key],
            [
                'subject' => $data['subject'],
                'body' => $data['body'],
                'enabled' => (bool) ($data['enabled'] ?? true),
            ],
        );

        return back()->with('status', 'Template saved.');
    }

    public function sendTest(string $key): RedirectResponse
    {
        abort_unless(TenantEmailTemplates::has($key), 404);

        $tenant = tenant();
        $recipient = request()->user()?->email;

        if (blank($recipient)) {
            return back()->with('error', 'Your account has no email address.');
        }

        $template = EmailTemplate::resolve($key);
        $context = TenantEmailTemplates::sampleContext();

        Mail::to($recipient)->queue(new TenantNotificationMail(
            TenantEmailTemplates::render($template['subject'], $context),
            TenantEmailTemplates::render($template['body'], $context),
            (string) $tenant->name,
            $tenant->branding(),
            $tenant->emailSettings(),
        ));

        return back()->with('status', "Test email sent to {$recipient}.");
    }
}
