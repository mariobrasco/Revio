<?php

namespace App\Services;

use App\Models\User;

/**
 * Component: Reputation Management (IReputation - UC-15, FR-12)
 */
class ReputationService
{
    public function updateReputation(User $expert, int $points = 10): void
    {
        $expert->updateReputation($points);
    }
}
