<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AiJob;
use App\Models\Campaign;
use App\Models\CampaignVisit;
use App\Models\Donation;
use App\Support\Ai\AiClient;
use App\Support\Analytics\DonorInsights;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tenant-facing AI Assistant endpoints. Each call grounds the model in the org's
 * own data, records an {@see AiJob}, and returns an editable draft. Degrades
 * cleanly when AI is disabled/unconfigured.
 */
class AiController extends Controller
{
    public function __construct(private AiClient $ai) {}

    /**
     * Draft campaign copy (title, summary, story, suggested amounts) from a short
     * brief. Sends only the brief + org name — no donor data.
     */
    public function campaignDraft(Request $request): JsonResponse
    {
        if (! $this->ai->available()) {
            return response()->json(['available' => false]);
        }

        $data = $request->validate([
            'brief' => ['required', 'string', 'max:1000'],
            'title' => ['nullable', 'string', 'max:150'],
        ]);

        $org = (string) tenant()->name;
        $system = "You are an expert fundraising copywriter for the nonprofit \"{$org}\". "
            .'Write warm, trustworthy, concrete copy that inspires giving. Never invent '
            .'statistics, names, or facts you were not given. Respond with ONLY a JSON object '
            .'(no markdown) of the shape: {"title": string, "summary": string (max 160 chars), '
            .'"story": string (2-4 short paragraphs, plain text), "suggested_amounts": number[] '
            .'(3-4 whole numbers, ascending)}.';

        $prompt = "Brief from the fundraiser:\n{$data['brief']}";
        if (! empty($data['title'])) {
            $prompt .= "\n\nWorking title: {$data['title']}";
        }

        $text = $this->ai->complete($system, $prompt);

        AiJob::create([
            'type' => AiJob::TYPE_CAMPAIGN_DRAFT,
            'input' => $data,
            'output' => $text,
            'status' => $text !== null ? AiJob::STATUS_COMPLETED : AiJob::STATUS_FAILED,
            'model' => $this->ai->model(),
            'created_by' => $request->user()?->getKey(),
        ]);

        if ($text === null) {
            return response()->json(['available' => true, 'ok' => false]);
        }

        return response()->json([
            'available' => true,
            'ok' => true,
            'draft' => $this->extractJson($text),
        ]);
    }

    /**
     * Generate on-brand copy: a fundraising email (subject + body), a donation
     * thank-you note (template, merge tags), or social posts. Grounded in the org
     * name + an optional campaign; no donor PII is sent.
     */
    public function copy(Request $request): JsonResponse
    {
        if (! $this->ai->available()) {
            return response()->json(['available' => false]);
        }

        $data = $request->validate([
            'kind' => ['required', Rule::in(['email', 'thank_you', 'social'])],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'tone' => ['nullable', 'string', 'max:40'],
            'campaign_id' => ['nullable', 'integer'],
        ]);

        $org = (string) tenant()->name;
        $tone = ! empty($data['tone']) ? $data['tone'] : 'warm';
        $instructions = $data['instructions'] ?? '';

        $context = "Organization: {$org}";
        if (! empty($data['campaign_id'])) {
            $campaign = Campaign::find((int) $data['campaign_id']);
            if ($campaign !== null) {
                $context .= "\nCampaign: {$campaign->title}"
                    .($campaign->summary !== null ? " — {$campaign->summary}" : '');
            }
        }

        [$system, $prompt] = match ($data['kind']) {
            'email' => [
                "You are a nonprofit email copywriter for \"{$org}\". Write a {$tone}, concise fundraising email that inspires giving. Never invent facts, names, or statistics. Respond with ONLY a JSON object: {\"subject\": string, \"body\": string (plain text; you may use the merge tag {{ first_name }})}.",
                "{$context}\n\nWrite the email. {$instructions}",
            ],
            'thank_you' => [
                "You are a nonprofit copywriter for \"{$org}\". Write a heartfelt, {$tone} donation thank-you note. Use the merge tag {{ first_name }} for the donor's name (and {{ amount }} for the gift if it helps). Never invent facts. Respond with ONLY a JSON object: {\"body\": string}.",
                "{$context}\n\nWrite the thank-you note. {$instructions}",
            ],
            default => [
                "You are a nonprofit social-media copywriter for \"{$org}\". Write short, punchy, {$tone} social posts with 1-2 relevant hashtags. Never invent statistics. Respond with ONLY a JSON object: {\"posts\": string[] (2-3 variants)}.",
                "{$context}\n\nWrite the social posts. {$instructions}",
            ],
        };

        $text = $this->ai->complete($system, $prompt);

        AiJob::create([
            'type' => AiJob::TYPE_COPY,
            'input' => $data,
            'output' => $text,
            'status' => $text !== null ? AiJob::STATUS_COMPLETED : AiJob::STATUS_FAILED,
            'model' => $this->ai->model(),
            'created_by' => $request->user()?->getKey(),
        ]);

        if ($text === null) {
            return response()->json(['available' => true, 'ok' => false]);
        }

        return response()->json([
            'available' => true,
            'ok' => true,
            'kind' => $data['kind'],
            'copy' => $this->extractJson($text),
        ]);
    }

    /**
     * Draft a structured grant proposal from a short brief (funder, project,
     * amount, focus) grounded in the org + an optional campaign's real numbers.
     * No donor PII is sent. Returns titled sections ready to edit and copy.
     */
    public function grantProposal(Request $request): JsonResponse
    {
        if (! $this->ai->available()) {
            return response()->json(['available' => false]);
        }

        $data = $request->validate([
            'project' => ['required', 'string', 'max:150'],
            'funder' => ['nullable', 'string', 'max:150'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'focus' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'campaign_id' => ['nullable', 'integer'],
        ]);

        $org = (string) tenant()->name;

        $context = "Organization: {$org}\nProject: {$data['project']}";
        if (! empty($data['funder'])) {
            $context .= "\nFunder / grantmaker: {$data['funder']}";
        }
        if (isset($data['amount'])) {
            $context .= "\nAmount requested: ".number_format((float) $data['amount']);
        }
        if (! empty($data['focus'])) {
            $context .= "\nProject focus & background:\n{$data['focus']}";
        }
        if (! empty($data['campaign_id'])) {
            $campaign = Campaign::find((int) $data['campaign_id']);
            if ($campaign !== null) {
                $context .= "\n\nRelated campaign metrics (real figures — you may reference these):\n"
                    .json_encode($this->campaignMetrics($campaign), JSON_PRETTY_PRINT);
            }
        }

        $system = "You are an expert nonprofit grant writer for \"{$org}\". "
            .'Write a compelling, fundable grant proposal from the brief provided. Use ONLY '
            .'the facts, figures, and context you are given — never invent statistics, dates, '
            .'partners, or outcomes. Where the writer must supply a specific figure or fact, '
            .'insert a clearly marked [placeholder]. Respond with ONLY a JSON object (no markdown): '
            .'{"title": string, "sections": [{"heading": string, "body": string (1-3 paragraphs, '
            .'plain text)}]}. Include these sections in order: Executive Summary, Statement of Need, '
            .'Project Description, Goals & Objectives, Budget Narrative, Organization Background, '
            .'Evaluation & Impact, Sustainability.';

        $prompt = "Grant brief:\n{$context}";
        if (! empty($data['instructions'])) {
            $prompt .= "\n\nAdditional guidance: {$data['instructions']}";
        }

        $text = $this->ai->complete($system, $prompt);

        AiJob::create([
            'type' => AiJob::TYPE_GRANT,
            'input' => $data,
            'output' => $text,
            'status' => $text !== null ? AiJob::STATUS_COMPLETED : AiJob::STATUS_FAILED,
            'model' => $this->ai->model(),
            'created_by' => $request->user()?->getKey(),
        ]);

        if ($text === null) {
            return response()->json(['available' => true, 'ok' => false]);
        }

        return response()->json([
            'available' => true,
            'ok' => true,
            'proposal' => $this->extractJson($text),
        ]);
    }

    /**
     * Score a campaign's health (0-100) and return ranked, concrete fixes,
     * grounded strictly in the campaign's real metrics. No donor PII is sent.
     */
    public function campaignCoach(Request $request, Campaign $campaign): JsonResponse
    {
        if (! $this->ai->available()) {
            return response()->json(['available' => false]);
        }

        $metrics = $this->campaignMetrics($campaign);
        $org = (string) tenant()->name;

        $system = "You are an expert nonprofit fundraising coach for \"{$org}\". "
            .'Given a campaign\'s REAL metrics, score its health from 0 to 100 and give '
            .'concrete, prioritized improvements. Base every statement ONLY on the metrics '
            .'provided — never invent numbers or facts. Respond with ONLY a JSON object '
            .'(no markdown): {"score": integer 0-100, "summary": string (1-2 sentences), '
            .'"fixes": [{"title": string, "detail": string (1 sentence), "impact": '
            .'"high"|"medium"|"low"}] (3-5 items, most impactful first)}.';

        $prompt = "Campaign metrics (JSON):\n".json_encode($metrics, JSON_PRETTY_PRINT);

        $text = $this->ai->complete($system, $prompt);

        AiJob::create([
            'type' => AiJob::TYPE_COACH,
            'input' => ['campaign_id' => $campaign->id, 'metrics' => $metrics],
            'output' => $text,
            'status' => $text !== null ? AiJob::STATUS_COMPLETED : AiJob::STATUS_FAILED,
            'model' => $this->ai->model(),
            'created_by' => $request->user()?->getKey(),
        ]);

        if ($text === null) {
            return response()->json(['available' => true, 'ok' => false]);
        }

        return response()->json([
            'available' => true,
            'ok' => true,
            'coach' => $this->extractJson($text),
        ]);
    }

    /**
     * Turn the aggregate donor lapse/upgrade figures into a short strategy: how
     * to win back lapsing donors and grow the upgrade candidates. Grounded only
     * in the PII-free aggregates computed server-side — no donor lists are sent.
     */
    public function donorStrategy(Request $request, DonorInsights $insights): JsonResponse
    {
        if (! $this->ai->available()) {
            return response()->json(['available' => false]);
        }

        $summary = $insights->build()['summary'];
        $org = (string) tenant()->name;

        $system = "You are a nonprofit donor-retention strategist for \"{$org}\". "
            .'Given AGGREGATE donor figures (no individual data), write a brief, practical '
            .'plan to re-engage lapsing donors and upgrade loyal ones. Base every point ONLY '
            .'on the numbers provided — never invent figures or donor details. Respond with '
            .'ONLY a JSON object (no markdown): {"summary": string (1-2 sentences), '
            .'"lapsed_actions": string[] (2-4 concrete steps), "upgrade_actions": string[] '
            .'(2-4 concrete steps)}.';

        $prompt = "Donor aggregates (JSON, amounts in the org's currency):\n"
            .json_encode($summary, JSON_PRETTY_PRINT);

        $text = $this->ai->complete($system, $prompt);

        AiJob::create([
            'type' => AiJob::TYPE_INSIGHTS,
            'input' => ['summary' => $summary],
            'output' => $text,
            'status' => $text !== null ? AiJob::STATUS_COMPLETED : AiJob::STATUS_FAILED,
            'model' => $this->ai->model(),
            'created_by' => $request->user()?->getKey(),
        ]);

        if ($text === null) {
            return response()->json(['available' => true, 'ok' => false]);
        }

        return response()->json([
            'available' => true,
            'ok' => true,
            'strategy' => $this->extractJson($text),
        ]);
    }

    /**
     * The real, groundable metrics for a campaign (no donor PII).
     *
     * @return array<string, mixed>
     */
    private function campaignMetrics(Campaign $campaign): array
    {
        $goal = $campaign->goal_amount;
        $raised = $campaign->raisedAmount();
        $donations = (int) $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)->count();
        $visits = (int) CampaignVisit::query()->where('campaign_id', $campaign->id)->count();

        $lastGift = $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->latest('donated_at')
            ->value('donated_at');

        return [
            'title' => $campaign->title,
            'status' => $campaign->status,
            'currency' => $campaign->currency,
            'goal_amount' => round($goal / 100, 2),
            'raised_amount' => round($raised / 100, 2),
            'percent_to_goal' => $goal > 0 ? (int) round($raised / $goal * 100) : null,
            'donations_count' => $donations,
            'average_gift' => $donations > 0 ? round($raised / $donations / 100, 2) : 0,
            'page_visits' => $visits,
            'conversion_rate_percent' => $visits > 0 ? round($donations / $visits * 100, 1) : null,
            'updates_posted' => (int) $campaign->updates()->count(),
            'has_story' => filled($campaign->story),
            'has_summary' => filled($campaign->summary),
            'has_cover_image' => $campaign->image_path !== null,
            'faq_count' => count($campaign->faq ?? []),
            'days_until_deadline' => $campaign->deadline !== null
                ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline, false))
                : null,
            'days_since_last_gift' => $lastGift !== null
                ? (int) $lastGift->diffInDays(now())
                : null,
        ];
    }

    /**
     * Pull the first JSON object out of a model response; fall back to raw text.
     *
     * @return array<string, mixed>
     */
    private function extractJson(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return ['story' => Str::of($text)->trim()->value()];
    }
}
