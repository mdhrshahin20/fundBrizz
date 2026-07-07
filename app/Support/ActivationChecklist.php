<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;

/**
 * The post-onboarding "Workspace Ready" activation checklist. Each item reflects
 * a concrete piece of tenant state and links to where it's completed. Computed
 * within the tenant context (campaigns/users live in the tenant DB). Reused by
 * the Getting Started page and the dashboard progress card.
 */
class ActivationChecklist
{
    /**
     * @return array{
     *     items: list<array{key: string, label: string, description: string, done: bool, href: string|null}>,
     *     completed: int,
     *     total: int,
     *     percent: int,
     *     done: bool
     * }
     */
    public static function for(Tenant $tenant): array
    {
        $items = [
            [
                'key' => 'workspace',
                'label' => 'Workspace created',
                'description' => 'Your fundraising workspace is live.',
                'done' => true,
                'href' => null,
            ],
            [
                'key' => 'branding',
                'label' => 'Branding added',
                'description' => 'Add your logo and brand colours.',
                'done' => self::hasBranding($tenant),
                'href' => '/branding',
            ],
            [
                'key' => 'payment',
                'label' => 'Payment connected',
                'description' => 'Choose how you’ll accept donations.',
                'done' => PaymentGateway::current()->readiness($tenant->connectReady())['ready'],
                'href' => '/payment-gateway',
            ],
            [
                'key' => 'campaign',
                'label' => 'Campaign published',
                'description' => 'Launch your first fundraising campaign.',
                'done' => Campaign::query()
                    ->whereIn('status', [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED])
                    ->exists(),
                'href' => '/campaigns/create',
            ],
            [
                'key' => 'team',
                'label' => 'Team invited',
                'description' => 'Invite a teammate to collaborate.',
                'done' => User::query()->count() > 1,
                'href' => '/members',
            ],
            [
                'key' => 'domain',
                'label' => 'Domain connected',
                'description' => 'Serve your site from your own domain.',
                'done' => $tenant->customDomainVerified(),
                'href' => '/domain',
            ],
            [
                'key' => 'ai',
                'label' => 'AI ready',
                'description' => 'Tell us about your organization so AI can tailor recommendations.',
                'done' => is_string($tenant->org_type) && $tenant->org_type !== '',
                'href' => '/onboarding',
            ],
        ];

        $total = count($items);
        $completed = count(array_filter($items, fn (array $item): bool => $item['done']));

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percent' => (int) round($completed / $total * 100),
            'done' => $completed === $total,
        ];
    }

    private static function hasBranding(Tenant $tenant): bool
    {
        return $tenant->logoUrl() !== null
            || $tenant->primaryColor() !== Tenant::DEFAULT_PRIMARY_COLOR
            || $tenant->secondaryColor() !== null;
    }
}
