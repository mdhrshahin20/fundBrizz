<?php

namespace App\Support\Sso;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * A minimal OpenID Connect (authorization code flow) client over Laravel's HTTP
 * client — no SDK. Handles discovery, the authorization URL, and the back-channel
 * code→token exchange. The id_token is decoded (not signature-verified) because
 * it arrives directly from the token endpoint over TLS, which the OIDC spec
 * treats as trustworthy for confidential clients (§3.1.3.7).
 */
class OidcClient
{
    public function __construct(
        private string $issuer,
        private string $clientId,
        private string $clientSecret,
    ) {}

    /**
     * The IdP's discovery document ({issuer}/.well-known/openid-configuration),
     * cached for an hour. Returns null when it can't be fetched.
     *
     * @return array<string, mixed>|null
     */
    public function discovery(): ?array
    {
        $url = rtrim($this->issuer, '/').'/.well-known/openid-configuration';

        try {
            $cached = Cache::remember(
                'oidc.discovery.'.md5($this->issuer),
                3600,
                function () use ($url): ?array {
                    $response = Http::acceptJson()->timeout(10)->get($url);

                    return $response->successful() ? $response->json() : null;
                },
            );

            return is_array($cached) ? $cached : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Build the authorization-endpoint redirect URL for the code flow.
     */
    public function authorizationUrl(string $redirectUri, string $state, string $nonce): ?string
    {
        $discovery = $this->discovery();
        $endpoint = is_string($discovery['authorization_endpoint'] ?? null)
            ? $discovery['authorization_endpoint']
            : null;

        if ($endpoint === null) {
            return null;
        }

        return $endpoint.'?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
        ]);
    }

    /**
     * Exchange an authorization code for tokens at the token endpoint.
     *
     * @return array<string, mixed>|null
     */
    public function exchangeCode(string $code, string $redirectUri): ?array
    {
        $discovery = $this->discovery();
        $endpoint = is_string($discovery['token_endpoint'] ?? null)
            ? $discovery['token_endpoint']
            : null;

        if ($endpoint === null) {
            return null;
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(10)->post($endpoint, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]);

            return $response->successful() ? $response->json() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Decode a JWT's payload without verifying the signature (safe for the
     * back-channel id_token, see the class note). Returns null if malformed.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJwtPayload(string $jwt): ?array
    {
        $parts = explode('.', $jwt);

        if (count($parts) !== 3) {
            return null;
        }

        $json = base64_decode(strtr($parts[1], '-_', '+/'), true);

        if ($json === false) {
            return null;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * A random URL-safe token for state / nonce values.
     */
    public static function randomToken(): string
    {
        return Str::random(40);
    }
}
