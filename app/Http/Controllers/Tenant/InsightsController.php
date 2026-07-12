<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Analytics\InsightsReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Advanced analytics: conversion funnel, retention cohorts, revenue forecast and
 * traffic sources, plus a shareable read-only public dashboard link.
 */
class InsightsController extends Controller
{
    public function index(Request $request, InsightsReport $report): Response
    {
        $days = max(7, min(365, $request->integer('days') ?: 90));

        return Inertia::render('tenant/insights', [
            'report' => $report->build($days),
            'share' => $this->shareInfo(),
        ]);
    }

    /**
     * Enable, rotate, or disable the public read-only dashboard link.
     */
    public function share(Request $request): RedirectResponse
    {
        $action = $request->string('action')->toString();
        $tenant = tenant();

        $token = $action === 'disable' ? null : 'ins_'.Str::random(40);
        $tenant->setAttribute('insights_share_token', $token);
        $tenant->save();

        return back()->with('status', match ($action) {
            'disable' => 'Public link disabled.',
            'regenerate' => 'A new public link was generated.',
            default => 'Public link enabled.',
        });
    }

    /**
     * @return array{enabled: bool, url: string|null}
     */
    private function shareInfo(): array
    {
        $token = tenant()->getAttribute('insights_share_token');
        $enabled = is_string($token) && $token !== '';

        return [
            'enabled' => $enabled,
            'url' => $enabled ? tenant()->url('/insights/'.$token) : null,
        ];
    }
}
