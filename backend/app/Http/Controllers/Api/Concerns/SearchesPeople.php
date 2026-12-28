<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;

trait SearchesPeople
{
    /** Part of a name, or part of a phone number typed with or without spaces, dots or +84. */
    private function searchPeople(Builder $query, string $term, array $nameColumns, string $phoneColumn): void
    {
        // "!" escapes LIKE wildcards the same way on MySQL and SQLite.
        $contains = fn (string $value) => '%'.strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        foreach ($nameColumns as $column) {
            $query->orWhereRaw("$column like ? escape '!'", [$contains($term)]);
        }
        if (preg_match('/^[\d\s.+()-]+$/D', $term) && ($digits = Customer::normalizePhone($term)) !== '') {
            $query->orWhereRaw("$phoneColumn like ? escape '!'", [$contains($digits)]);
        }
    }
}
