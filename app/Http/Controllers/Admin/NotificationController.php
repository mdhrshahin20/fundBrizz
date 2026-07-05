<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The notification center: the platform's transactional emails and whether each
 * is enabled. Toggles are stored as `notify.<key>` platform settings.
 */
class NotificationController extends Controller
{
    /**
     * @var array<int, array{key: string, name: string, trigger: string}>
     */
    private const NOTIFICATIONS = [
        ['key' => 'welcome', 'name' => 'Welcome', 'trigger' => 'A workspace is provisioned'],
        ['key' => 'payment_success', 'name' => 'Payment success', 'trigger' => 'An invoice is paid'],
        ['key' => 'payment_failed', 'name' => 'Payment failed', 'trigger' => 'A charge is declined'],
        ['key' => 'invoice_ready', 'name' => 'Invoice ready', 'trigger' => 'A new invoice is issued'],
        ['key' => 'subscription_renewed', 'name' => 'Subscription renewed', 'trigger' => 'A subscription renews'],
        ['key' => 'trial_ending', 'name' => 'Trial ending', 'trigger' => 'A trial has 3 days left'],
        ['key' => 'canceled', 'name' => 'Subscription canceled', 'trigger' => 'A subscription is canceled'],
        ['key' => 'refunded', 'name' => 'Refunded', 'trigger' => 'A payment is refunded'],
        ['key' => 'upgrade_complete', 'name' => 'Upgrade complete', 'trigger' => 'A plan is upgraded'],
    ];

    public function index(): Response
    {
        $notifications = array_map(fn (array $n): array => [
            ...$n,
            'enabled' => PlatformSettings::get('notify.'.$n['key'], '1') === '1',
        ], self::NOTIFICATIONS);

        return Inertia::render('admin/notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
            'enabled' => ['required', 'boolean'],
        ]);

        PlatformSettings::put(['notify.'.$data['key'] => $data['enabled'] ? '1' : '0']);

        Audit::record('notification.toggled', 'notifications', $data['key'], ['enabled' => $data['enabled']]);

        return back()->with('status', 'Notification updated.');
    }
}
