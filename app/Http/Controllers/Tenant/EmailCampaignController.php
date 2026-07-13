<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\SendEmailCampaign;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmailCampaignRequest;
use App\Models\Campaign;
use App\Models\DonorSegment;
use App\Models\EmailCampaign;
use App\Models\Message;
use App\Support\Ai\AiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin marketing broadcasts: compose an email, target a donor segment,
 * send now or schedule. Sending is delegated to {@see SendEmailCampaign}.
 */
class EmailCampaignController extends Controller
{
    /**
     * List every broadcast with headline delivery stats.
     */
    public function index(): Response
    {
        $campaigns = EmailCampaign::query()
            ->with('segment:id,name')
            ->latest()
            ->get()
            ->map(fn (EmailCampaign $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'subject' => $c->subject,
                'status' => $c->status,
                'segment' => $c->segment?->name,
                'recipients_count' => $c->recipients_count,
                'sent_count' => $c->sent_count,
                'scheduled_at' => $c->scheduled_at?->toIso8601String(),
                'sent_at' => $c->sent_at?->toIso8601String(),
                'created_at' => $c->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('tenant/broadcasts/index', [
            'campaigns' => $campaigns,
            'stats' => [
                'total' => count($campaigns),
                'sent' => EmailCampaign::where('status', EmailCampaign::STATUS_SENT)->count(),
                'scheduled' => EmailCampaign::where('status', EmailCampaign::STATUS_SCHEDULED)->count(),
                'delivered' => (int) EmailCampaign::sum('sent_count'),
            ],
        ]);
    }

    /**
     * The composer: segment options (with live recipient counts) + merge tags.
     */
    public function create(): Response
    {
        return Inertia::render('tenant/broadcasts/create', [
            'segments' => $this->segmentOptions(),
            'mergeTags' => ['donor_name', 'first_name', 'organization'],
            'aiAvailable' => app(AiClient::class)->available(),
            'campaigns' => Campaign::query()
                ->orderByDesc('created_at')
                ->get(['id', 'title'])
                ->map(fn (Campaign $c): array => ['id' => $c->id, 'title' => $c->title])
                ->all(),
        ]);
    }

    public function store(StoreEmailCampaignRequest $request, SendEmailCampaign $sender): RedirectResponse
    {
        $data = $request->validated();
        $action = $data['action'];

        $campaign = EmailCampaign::create([
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'segment_id' => $data['segment_id'] ?? null,
            'status' => $action === 'schedule'
                ? EmailCampaign::STATUS_SCHEDULED
                : EmailCampaign::STATUS_DRAFT,
            'scheduled_at' => $action === 'schedule'
                ? Carbon::parse($data['scheduled_at'])
                : null,
        ]);

        if ($action === 'send') {
            $sender->handle($campaign);

            return redirect()
                ->route('tenant.broadcasts.show', $campaign)
                ->with('status', 'Your broadcast is on its way to '.$campaign->sent_count.' donors.');
        }

        $message = $action === 'schedule'
            ? 'Broadcast scheduled.'
            : 'Draft saved.';

        return redirect()
            ->route('tenant.broadcasts.show', $campaign)
            ->with('status', $message);
    }

    /**
     * A single broadcast: delivery summary + a recent per-message log.
     */
    public function show(EmailCampaign $emailCampaign): Response
    {
        $emailCampaign->load('segment:id,name');

        $messages = $emailCampaign->messages()
            ->with('donor:id,name')
            ->latest('id')
            ->take(100)
            ->get()
            ->map(fn (Message $m): array => [
                'name' => $m->donor?->name,
                'to_address' => $m->to_address,
                'status' => $m->status,
                'sent_at' => $m->sent_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('tenant/broadcasts/show', [
            'campaign' => [
                'id' => $emailCampaign->id,
                'name' => $emailCampaign->name,
                'subject' => $emailCampaign->subject,
                'body' => $emailCampaign->body,
                'status' => $emailCampaign->status,
                'segment' => $emailCampaign->segment?->name,
                'recipients_count' => $emailCampaign->recipients_count,
                'sent_count' => $emailCampaign->sent_count,
                'estimated_recipients' => $emailCampaign->isSendable()
                    ? $emailCampaign->recipientDonors()->count()
                    : $emailCampaign->recipients_count,
                'scheduled_at' => $emailCampaign->scheduled_at?->toIso8601String(),
                'sent_at' => $emailCampaign->sent_at?->toIso8601String(),
                'is_sendable' => $emailCampaign->isSendable(),
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Send a draft or scheduled broadcast right now.
     */
    public function send(EmailCampaign $emailCampaign, SendEmailCampaign $sender): RedirectResponse
    {
        abort_unless($emailCampaign->isSendable(), 404);

        $sender->handle($emailCampaign);

        return redirect()
            ->route('tenant.broadcasts.show', $emailCampaign)
            ->with('status', 'Sent to '.$emailCampaign->sent_count.' donors.');
    }

    public function destroy(EmailCampaign $emailCampaign): RedirectResponse
    {
        abort_if($emailCampaign->status === EmailCampaign::STATUS_SENDING, 404);

        $emailCampaign->delete();

        return redirect()
            ->route('tenant.broadcasts.index')
            ->with('status', 'Broadcast deleted.');
    }

    /**
     * Segment picker options, each with its contactable-donor count. The first
     * entry is the implicit "all donors" audience (no segment).
     *
     * @return list<array{id: int|null, name: string, count: int}>
     */
    private function segmentOptions(): array
    {
        $all = [[
            'id' => null,
            'name' => 'All donors',
            'count' => (new EmailCampaign)->recipientDonors()->count(),
        ]];

        $segments = DonorSegment::orderBy('name')->get()
            ->map(function (DonorSegment $segment): array {
                $campaign = new EmailCampaign(['segment_id' => $segment->id]);
                $campaign->setRelation('segment', $segment);

                return [
                    'id' => $segment->id,
                    'name' => $segment->name,
                    'count' => $campaign->recipientDonors()->count(),
                ];
            })
            ->all();

        return array_merge($all, $segments);
    }
}
