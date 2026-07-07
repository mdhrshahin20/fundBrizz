<?php

namespace App\Support;

/**
 * Lightweight spam heuristics for public comment submissions. Paired with a
 * hidden honeypot field and the route's rate limiter. Deliberately conservative
 * so real comments are held for moderation, not silently lost.
 */
class SpamGuard
{
    /**
     * A bot filled the hidden honeypot field (a real user never sees it).
     */
    public static function honeypotTripped(?string $value): bool
    {
        return filled($value);
    }

    /**
     * Heuristic score: obvious link-flooding or spam keywords route the comment
     * straight to the Spam queue instead of Pending.
     */
    public static function looksLikeSpam(string $body): bool
    {
        $links = preg_match_all('#https?://#i', $body);

        if ($links >= 3) {
            return true;
        }

        return preg_match(
            '/\b(viagra|cialis|casino|payday\s*loan|crypto\s*(giveaway|airdrop)|xxx|porn|escort|seo\s*service)\b/i',
            $body,
        ) === 1;
    }
}
