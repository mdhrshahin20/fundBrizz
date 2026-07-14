<?php

namespace Tests\Feature\Tenant;

use App\Models\PushSubscription;
use App\Models\Tenant;
use App\Models\TenantAuditLog;
use App\Models\User;
use App\Support\PlatformSettings;
use App\Support\Push\PushSender;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Bright Futures',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'bright']);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function url(string $path): string
    {
        return 'http://bright.'.Tenant::centralDomain().$path;
    }

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@bright.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    private function configureVapid(): void
    {
        PlatformSettings::put([
            'vapid_public_key' => 'BPublicKeyExample',
            'vapid_private_key' => Crypt::encryptString('private-key-example'),
        ]);
    }

    public function test_a_super_admin_can_generate_vapid_keys(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/settings/push/generate')
            ->assertRedirect();

        Cache::flush();
        $this->assertNotSame('', (string) PlatformSettings::get('vapid_public_key'));
        $this->assertNotNull(PlatformSettings::get('vapid_private_key'));
    }

    public function test_a_visitor_can_subscribe_to_push(): void
    {
        $this->postJson($this->url('/push/subscribe'), [
            'endpoint' => 'https://push.example.com/abc123',
            'keys' => ['p256dh' => 'p256dh-key', 'auth' => 'auth-key'],
        ])->assertOk()->assertJsonPath('ok', true);

        $this->tenant->run(function (): void {
            $sub = PushSubscription::first();
            $this->assertNotNull($sub);
            $this->assertSame('https://push.example.com/abc123', $sub->endpoint);
            $this->assertSame(hash('sha256', 'https://push.example.com/abc123'), $sub->endpoint_hash);
        });
    }

    public function test_subscribing_twice_with_the_same_endpoint_is_idempotent(): void
    {
        $payload = [
            'endpoint' => 'https://push.example.com/abc123',
            'keys' => ['p256dh' => 'k1', 'auth' => 'a1'],
        ];

        $this->postJson($this->url('/push/subscribe'), $payload)->assertOk();
        $this->postJson($this->url('/push/subscribe'), [
            ...$payload,
            'keys' => ['p256dh' => 'k2', 'auth' => 'a2'],
        ])->assertOk();

        $this->tenant->run(function (): void {
            $this->assertSame(1, PushSubscription::count());
            $this->assertSame('k2', PushSubscription::first()->public_key);
        });
    }

    public function test_the_composer_shows_the_subscriber_count(): void
    {
        $this->configureVapid();
        $admin = $this->admin();

        $this->tenant->run(function (): void {
            PushSubscription::create([
                'endpoint' => 'https://push.example.com/x',
                'endpoint_hash' => hash('sha256', 'https://push.example.com/x'),
                'public_key' => 'k',
                'auth_token' => 'a',
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/push'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/push')
                ->where('configured', true)
                ->where('subscriberCount', 1));
    }

    public function test_sending_delivers_to_subscribers(): void
    {
        $this->configureVapid();
        $admin = $this->admin();

        $this->tenant->run(function (): void {
            PushSubscription::create([
                'endpoint' => 'https://push.example.com/x',
                'endpoint_hash' => hash('sha256', 'https://push.example.com/x'),
                'public_key' => 'k',
                'auth_token' => 'a',
            ]);
        });

        // Swap the sender for a spy so we don't hit a real push service.
        $fake = new class extends PushSender
        {
            public function configured(): bool
            {
                return true;
            }

            public function send(iterable $subscriptions, string $title, string $body, ?string $url = null): int
            {
                return iterator_count(is_array($subscriptions) ? new \ArrayIterator($subscriptions) : $subscriptions);
            }
        };
        $this->app->instance(PushSender::class, $fake);

        $this->actingAs($admin)
            ->from($this->url('/push'))
            ->post($this->url('/push'), [
                'title' => 'We hit our goal!',
                'body' => 'Thank you for your support.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', fn ($status) => str_contains((string) $status, '1 device'));

        $this->tenant->run(function (): void {
            $log = TenantAuditLog::where('action', 'push.sent')->first();
            $this->assertNotNull($log);
        });
    }

    public function test_sending_without_vapid_keys_reports_an_error(): void
    {
        $admin = $this->admin(); // no VAPID configured

        $this->actingAs($admin)
            ->from($this->url('/push'))
            ->post($this->url('/push'), [
                'title' => 'Hello',
                'body' => 'World',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
