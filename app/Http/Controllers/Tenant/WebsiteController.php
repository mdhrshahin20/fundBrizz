<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWebsiteRequest;
use App\Models\Campaign;
use App\Support\RolesAndPermissions;
use App\Support\TenantSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant customization of the public website: home-page content, advanced SEO,
 * and AEO (FAQ structured data + social profiles). All stored in the tenant
 * `data` JSON (no migration).
 */
class WebsiteController extends Controller
{
    public function edit(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/website', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'content' => TenantSite::content($tenant),
            'seo' => [
                'title' => is_string($tenant->getAttribute('seo_title')) ? $tenant->getAttribute('seo_title') : '',
                'description' => is_string($tenant->getAttribute('seo_description')) ? $tenant->getAttribute('seo_description') : '',
                'keywords' => is_string($tenant->getAttribute('seo_keywords')) ? $tenant->getAttribute('seo_keywords') : '',
                'indexable' => (bool) ($tenant->getAttribute('seo_indexable') ?? true),
                'image' => $tenant->socialPreviewUrl() ?? $tenant->logoUrl(),
            ],
            'faqs' => TenantSite::faqs($tenant),
            'socialLinks' => TenantSite::socialLinks($tenant),
            'platforms' => TenantSite::SOCIAL_PLATFORMS,
            'campaignOptions' => Campaign::query()
                ->where('status', Campaign::STATUS_ACTIVE)
                ->orderBy('title')
                ->get(['title', 'slug'])
                ->map(fn (Campaign $c): array => ['slug' => $c->slug, 'title' => $c->title])
                ->all(),
            'homeUrl' => $tenant->url(),
        ]);
    }

    public function update(UpdateWebsiteRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'home_headline' => $data['home_headline'] ?? null,
            'home_subheadline' => $data['home_subheadline'] ?? null,
            'home_cta_label' => $data['home_cta_label'] ?? null,
            'home_about_title' => $data['home_about_title'] ?? null,
            'home_about_body' => $data['home_about_body'] ?? null,
            'home_show_stats' => (bool) ($data['home_show_stats'] ?? true),
            'home_show_featured' => (bool) ($data['home_show_featured'] ?? true),
            'home_show_faq' => (bool) ($data['home_show_faq'] ?? true),
            'home_featured_slug' => $data['home_featured_slug'] ?? null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'seo_keywords' => $data['seo_keywords'] ?? null,
            'seo_indexable' => (bool) ($data['seo_indexable'] ?? true),
            'faqs' => array_values($data['faqs'] ?? []),
            'social_links' => array_values($data['social_links'] ?? []),
        ])->save();

        return back()->with('status', 'Website settings saved.');
    }
}
