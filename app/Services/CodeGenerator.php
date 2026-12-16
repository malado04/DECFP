<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Génère des codes séquentiels uniques (centre, examen, n° d'inscription).
 *
 * Le numéro suivant est calculé à partir des codes existants (y compris supprimés),
 * puis la création est rejouée si une autre requête a pris le même code entre-temps.
 */
class CodeGenerator
{
    /**
     * Crée un modèle avec le prochain code libre « {prefix}{NNN} ».
     *
     * @param  class-string<Model>  $modelClass
     */
    public function createWithCode(string $modelClass, string $column, string $prefix, array $attributes, int $pad = 3): Model
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $attributes[$column] = $prefix.str_pad((string) $this->nextNumber($modelClass, $column, $prefix), $pad, '0', STR_PAD_LEFT);

            try {
                return $modelClass::create($attributes);
            } catch (UniqueConstraintViolationException $e) {
                // Code pris par une requête concurrente : on recommence.
            }
        }

        throw $e;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function nextNumber(string $modelClass, string $column, string $prefix): int
    {
        $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)
            ? $modelClass::withTrashed()
            : $modelClass::query();

        $max = $query->where($column, 'like', $prefix.'%')
            ->pluck($column)
            ->map(fn ($code) => (int) substr($code, strlen($prefix)))
            ->max();

        return ($max ?? 0) + 1;
    }
}
