<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentGatewayKeysRequest;
use App\Http\Requests\UpdatePayPalCredentialsRequest;
use App\Models\PaymentGateway;
use App\Support\Payments\DonationCheckout;
use App\Support\Payments\StripeConnect;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Each tenant configures its own donation payment gateway here, choosing between:
 *  - Stripe Connect: connect an existing Stripe account (platform-managed onboarding).
 *  - Own API keys: paste the tenant's own Stripe keys (charges land directly on it).
 * Gated by the billing permissions.
 */
class PaymentGatewayController extends Controller
{
    public function show(Request $request, StripeConnect $connect, DonationCheckout $checkout): Response
    {
        $tenant = tenant();
        $gateway = PaymentGateway::current();

        return Inertia::render('tenant/payment-gateway', [
            'canManage' => $request->user()->can(RolesAndPermissions::BILLING_MANAGE),
            // Connect requires the *platform* to have Stripe configured.
            'connectAvailable' => $connect->enabled(),
            'readiness' => $gateway->readiness($tenant->connectReady()),
            'mode' => $gateway->mode,
            // "Active" means a gateway that actually charges online (Stripe/PayPal).
            'active' => $checkout->enabled() || $gateway->usesPayPal(),
            'offlineActive' => $gateway->usesOffline(),
            'connect' => [
                'connected' => filled($tenant->stripe_connect_id),
                'ready' => $tenant->connectReady(),
            ],
            'keys' => [
                'configured' => filled($gateway->secret_key),
                'publishable_key' => $gateway->publishable_key,
            ],
            'paypal' => [
                'configured' => $gateway->paypalConfigured(),
                'client_id' => $gateway->paypal_client_id,
                'environment' => $gateway->paypal_environment,
            ],
            'offline' => [
                'instructions' => $gateway->instructions,
            ],
        ]);
    }

    /**
     * Start Stripe Connect onboarding and mark Connect as the chosen mode.
     */
    public function connect(StripeConnect $connect): HttpResponse
    {
        if (! $connect->enabled()) {
            throw ValidationException::withMessages([
                'connect' => 'Stripe Connect is not available on this platform. Use your own API keys instead.',
            ]);
        }

        $tenant = tenant();

        $url = $connect->createOnboardingLink(
            $tenant,
            $tenant->url('/payment-gateway/return'),
            $tenant->url('/payment-gateway'),
        );

        $this->setGateway(['mode' => PaymentGateway::MODE_CONNECT, 'is_active' => true]);

        return Inertia::location($url);
    }

    /**
     * Return trip from Stripe Connect onboarding — refresh the account status.
     */
    public function return(StripeConnect $connect): RedirectResponse
    {
        if ($connect->enabled()) {
            $connect->refreshStatus(tenant());
        }

        $status = tenant()->connectReady()
            ? 'Your Stripe account is connected — donations will be paid out to you.'
            : 'Stripe onboarding is not finished yet. You can resume it any time.';

        return redirect()->route('tenant.payment-gateway.show')->with('status', $status);
    }

    /**
     * Save the tenant's own Stripe API keys and switch to "keys" mode.
     */
    public function saveKeys(UpdatePaymentGatewayKeysRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->setGateway([
            'mode' => PaymentGateway::MODE_KEYS,
            'publishable_key' => $data['publishable_key'],
            'secret_key' => $data['secret_key'],
            'is_active' => true,
        ]);

        return redirect()->route('tenant.payment-gateway.show')
            ->with('status', 'Your Stripe keys were saved — donations are now live.');
    }

    /**
     * Save the tenant's PayPal REST credentials and switch to PayPal mode.
     */
    public function savePayPal(UpdatePayPalCredentialsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->setGateway([
            'mode' => PaymentGateway::MODE_PAYPAL,
            'paypal_client_id' => $data['paypal_client_id'],
            'paypal_secret' => $data['paypal_secret'],
            'paypal_environment' => $data['paypal_environment'],
            'is_active' => true,
        ]);

        return redirect()->route('tenant.payment-gateway.show')
            ->with('status', 'PayPal is connected — donations are now live via PayPal.');
    }

    /**
     * Switch to offline mode: donors pledge and pay by bank transfer / cheque /
     * cash, and an admin confirms each gift manually. No API keys required.
     */
    public function saveOffline(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'instructions' => ['required', 'string', 'max:2000'],
        ]);

        $this->setGateway([
            'mode' => PaymentGateway::MODE_OFFLINE,
            'instructions' => $data['instructions'],
            'is_active' => true,
        ]);

        return redirect()->route('tenant.payment-gateway.show')
            ->with('status', 'Offline donations enabled — donors will see your payment instructions.');
    }

    /**
     * Turn off the gateway (donations revert to demo/offline recording).
     */
    public function disconnect(): RedirectResponse
    {
        $this->setGateway(['is_active' => false]);

        return redirect()->route('tenant.payment-gateway.show')
            ->with('status', 'Payment gateway disabled.');
    }

    /**
     * Upsert the tenant's single gateway row.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function setGateway(array $attributes): void
    {
        $gateway = PaymentGateway::current();
        $gateway->fill($attributes)->save();
    }
}
