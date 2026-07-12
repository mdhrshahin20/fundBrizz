<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonorRequest;
use App\Http\Resources\Api\V1\DonorResource;
use App\Models\Donor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Donor endpoints of the tenant REST API (v1): read + create.
 */
class DonorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $donors = Donor::query()
            ->when($request->filled('email'), fn ($q) => $q->where('email', $request->string('email')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->latest()
            ->paginate($request->integer('per_page') ?: 25);

        return DonorResource::collection($donors);
    }

    public function show(Donor $donor): DonorResource
    {
        return new DonorResource($donor);
    }

    public function store(StoreDonorRequest $request): JsonResponse
    {
        $donor = Donor::create($request->validated());

        return (new DonorResource($donor))->response()->setStatusCode(201);
    }
}
