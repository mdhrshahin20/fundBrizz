<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Campaign
 */
class CampaignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status,
            'summary' => $this->summary,
            'goal_amount' => $this->goal_amount,
            'raised_amount' => $this->raisedAmount(),
            'currency' => $this->currency,
            'deadline' => $this->deadline?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
