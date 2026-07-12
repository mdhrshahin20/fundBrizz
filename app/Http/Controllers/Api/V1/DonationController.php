<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonationRequest;
use App\Http\Resources\Api\V1\DonationResource;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Donation endpoints of the tenant REST API (v1): read + create (records a gift
 * made elsewhere). Amounts are in minor units (cents).
 */
class DonationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $donations = Donation::query()
            ->when($request->filled('campaign_id'), fn ($q) => $q->where('campaign_id', $request->integer('campaign_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate($request->integer('per_page') ?: 25);

        return DonationResource::collection($donations);
    }

    public function show(Donation $donation): DonationResource
    {
        return new DonationResource($donation);
    }

    public function store(StoreDonationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $campaign = Campaign::query()->findOrFail((int) $data['campaign_id']);

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $this->resolveDonorId($data),
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency'] ?? $campaign->currency),
            'frequency' => $data['frequency'] ?? Donation::FREQUENCY_ONE_TIME,
            'status' => Donation::STATUS_COMPLETED,
            'is_anonymous' => $data['is_anonymous'] ?? false,
            'payment_method' => 'api',
            'donated_at' => now(),
        ]);

        return (new DonationResource($donation))->response()->setStatusCode(201);
    }

    /**
     * Resolve the gift's donor: an explicit id, a find-or-create by email, or a
     * bare name — null when none supplied (an anonymous/unattributed gift).
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveDonorId(array $data): ?int
    {
        if (! empty($data['donor_id'])) {
            return (int) $data['donor_id'];
        }

        $donor = $data['donor'] ?? null;

        if (! is_array($donor) || empty($donor['name'])) {
            return null;
        }

        $model = ! empty($donor['email'])
            ? Donor::firstOrCreate(['email' => $donor['email']], ['name' => $donor['name']])
            : Donor::create(['name' => $donor['name']]);

        return $model->id;
    }
}
