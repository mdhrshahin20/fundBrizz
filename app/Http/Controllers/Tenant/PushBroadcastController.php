<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Support\Push\PushSender;
use App\Support\TenantAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin composer for sending a web-push notification to everyone who has
 * subscribed on the hosted site. Delivery is handled by {@see PushSender}.
 */
class PushBroadcastController extends Controller
{
    public function index(PushSender $sender): Response
    {
        return Inertia::render('tenant/push', [
            'configured' => $sender->configured(),
            'subscriberCount' => PushSubscription::query()->count(),
        ]);
    }

    public function send(Request $request, PushSender $sender): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'url', 'max:2048'],
        ]);

        if (! $sender->configured()) {
            return back()->with('error', 'Web push is not configured yet. Ask your platform administrator to generate VAPID keys.');
        }

        $sent = $sender->send(
            PushSubscription::all(),
            $data['title'],
            $data['body'],
            $data['url'] ?? null,
        );

        TenantAudit::record('push.sent', TenantAudit::MODULE_SETTINGS, null, [
            'title' => $data['title'],
            'delivered' => $sent,
        ]);

        return back()->with('status', "Notification sent to {$sent} device".($sent === 1 ? '' : 's').'.');
    }
}
