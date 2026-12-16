<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restreint une requête aux centres accessibles par l'utilisateur.
 */
trait BelongsToCentre
{
    public function scopeAccessibleBy(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $ids = $user->accessibleCentreIds();

        return $ids === null ? $query : $query->whereIn($this->qualifyColumn($this->centreColumn()), $ids);
    }

    protected function centreColumn(): string
    {
        return 'centre_id';
    }
}
