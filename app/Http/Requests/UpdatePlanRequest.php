<?php

namespace App\Http\Requests;

/**
 * Updating a plan uses exactly the same rules and normalization as creating one;
 * the plan's id (slug) is immutable because it's a foreign key on tenants.
 */
class UpdatePlanRequest extends StorePlanRequest {}
