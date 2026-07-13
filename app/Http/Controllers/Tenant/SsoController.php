<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use App\Support\Sso\OidcClient;
use App\Support\TenantAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Per-tenant OpenID Connect single sign-on: an admin settings page plus the
 * guest-facing authorization-code flow (redirect → callback → JIT provision).
 * The whole feature is plan-gated ({@see PlanFeatures::SSO}).
 */
class SsoController extends Controller
{
    /**
     * Admin settings page.
     */
    public function edit(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/sso', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'planAllows' => $tenant->planAllows(PlanFeatures::SSO),
            'loginUrl' => route('tenant.sso.redirect'),
            'callbackUrl' => route('tenant.sso.callback'),
            'settings' => [
                'enabled' => (bool) $tenant->sso_enabled,
                'issuer' => is_string($tenant->sso_issuer) ? $tenant->sso_issuer : null,
                'client_id' => is_string($tenant->sso_client_id) ? $tenant->sso_client_id : null,
                'allowed_domain' => is_string($tenant->sso_allowed_domain) ? $tenant->sso_allowed_domain : null,
                'default_role' => is_string($tenant->sso_default_role) ? $tenant->sso_default_role : RolesAndPermissions::MEMBER,
                'has_secret' => is_string($tenant->sso_client_secret) && $tenant->sso_client_secret !== '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can(RolesAndPermissions::SETTINGS_MANAGE), 403);

        $data = $request->validate([
            'enabled' => ['boolean'],
            'issuer' => ['nullable', 'url', 'max:255'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:1000'],
            'clear_secret' => ['boolean'],
            'allowed_domain' => ['nullable', 'string', 'max:255'],
            'default_role' => ['required', Rule::in([RolesAndPermissions::ADMIN, RolesAndPermissions::MEMBER])],
        ]);

        $tenant = tenant();
        $values = [
            'sso_enabled' => (bool) ($data['enabled'] ?? false),
            'sso_issuer' => $data['issuer'] ?? null,
            'sso_client_id' => $data['client_id'] ?? null,
            'sso_allowed_domain' => $data['allowed_domain'] ?? null,
            'sso_default_role' => $data['default_role'],
        ];

        if (! empty($data['client_secret'])) {
            $values['sso_client_secret'] = Crypt::encryptString($data['client_secret']);
        } elseif (! empty($data['clear_secret'])) {
            $values['sso_client_secret'] = null;
        }

        $tenant->forceFill($values)->save();

        TenantAudit::record('settings.sso_updated', TenantAudit::MODULE_SETTINGS, null, [
            'enabled' => $values['sso_enabled'],
            'issuer' => $values['sso_issuer'],
        ]);

        return back()->with('status', 'Single sign-on settings saved.');
    }

    /**
     * Begin the OIDC flow: redirect the visitor to the identity provider.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $tenant = tenant();
        abort_unless($tenant->ssoActive(), 404);

        $client = $this->client();
        $state = OidcClient::randomToken();
        $nonce = OidcClient::randomToken();

        $request->session()->put('sso_state', $state);
        $request->session()->put('sso_nonce', $nonce);

        $url = $client->authorizationUrl(route('tenant.sso.callback'), $state, $nonce);

        if ($url === null) {
            return redirect()->route('login')->with('error', 'Single sign-on is temporarily unavailable.');
        }

        return redirect()->away($url);
    }

    /**
     * Handle the IdP callback: validate, exchange the code, and sign the member
     * in (provisioning their account on first login).
     */
    public function callback(Request $request): RedirectResponse
    {
        $tenant = tenant();
        abort_unless($tenant->ssoActive(), 404);

        $expectedState = $request->session()->pull('sso_state');
        $nonce = $request->session()->pull('sso_nonce');
        $code = $request->string('code')->toString();
        $state = $request->string('state')->toString();

        if ($code === '' || $state === '' || ! is_string($expectedState) || ! hash_equals($expectedState, $state)) {
            return $this->fail('We could not verify the sign-in request. Please try again.');
        }

        $tokens = $this->client()->exchangeCode($code, route('tenant.sso.callback'));
        $idToken = is_array($tokens) && is_string($tokens['id_token'] ?? null) ? $tokens['id_token'] : null;

        if ($idToken === null) {
            return $this->fail('Sign-in failed at the identity provider.');
        }

        $claims = OidcClient::decodeJwtPayload($idToken);

        if (! $this->claimsAreValid($claims, is_string($nonce) ? $nonce : null)) {
            return $this->fail('The sign-in response was invalid. Please try again.');
        }

        /** @var array<string, mixed> $claims */
        $email = is_string($claims['email'] ?? null) ? strtolower($claims['email']) : null;

        if ($email === null || ! $this->domainAllowed($tenant->sso_allowed_domain, $email)) {
            return $this->fail('Your account is not permitted to sign in to this workspace.');
        }

        $user = $this->findOrProvision(
            $email,
            is_string($claims['name'] ?? null) ? $claims['name'] : $email,
            is_string($tenant->sso_default_role) ? $tenant->sso_default_role : RolesAndPermissions::MEMBER,
        );

        Auth::login($user, true);
        $request->session()->regenerate();

        TenantAudit::record('member.sso_login', TenantAudit::MODULE_MEMBERS, $email);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Validate the id_token claims we can check without the signature: audience,
     * expiry, and the nonce we issued.
     *
     * @param  array<string, mixed>|null  $claims
     */
    private function claimsAreValid(?array $claims, ?string $nonce): bool
    {
        if ($claims === null) {
            return false;
        }

        $aud = $claims['aud'] ?? null;
        $audiences = is_array($aud) ? $aud : [$aud];
        if (! in_array(tenant()->sso_client_id, $audiences, true)) {
            return false;
        }

        $exp = $claims['exp'] ?? null;
        if (! is_int($exp) && ! (is_string($exp) && ctype_digit($exp))) {
            return false;
        }
        if ((int) $exp < now()->getTimestamp()) {
            return false;
        }

        if ($nonce !== null && ($claims['nonce'] ?? null) !== $nonce) {
            return false;
        }

        return true;
    }

    private function domainAllowed(mixed $allowedDomain, string $email): bool
    {
        if (! is_string($allowedDomain) || $allowedDomain === '') {
            return true;
        }

        return str_ends_with($email, '@'.strtolower(ltrim($allowedDomain, '@')));
    }

    /**
     * Find the member by email, or provision a new one with the default role.
     */
    private function findOrProvision(string $email, string $name, string $role): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);
        }

        return $user;
    }

    private function client(): OidcClient
    {
        $tenant = tenant();

        return new OidcClient(
            (string) $tenant->sso_issuer,
            (string) $tenant->sso_client_id,
            (string) $tenant->ssoClientSecret(),
        );
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
