<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProgramSearchService
{
    /**
     * Search programs with weighted relevance
     *
     * @param string|null \$searchQuery
     * @return \Illuminate\Support\Collection
     */
    public function search(?string $searchQuery): Collection
    {
        return Program::query()
            ->when($searchQuery, function (Builder $query) use ($searchQuery) {
                $this->applySearchConditions($query, $searchQuery);
                $this->applyRelevanceOrdering($query, $searchQuery);
            })
            ->orderBy('degree')
            ->orderBy('course')
            ->get();
    }

    /**
     * Apply search conditions to the query
     *
     * @param \Illuminate\Database\Eloquent\Builder \$query
     * @param string \$searchQuery
     * @return void
     */
    protected function applySearchConditions(Builder $query, string $searchQuery): void
    {
        $query->where(function (Builder $searchQueryBuilder) use ($searchQuery) {
            $searchQueryBuilder->where('code', $searchQuery)
                ->orWhere('code', 'like', "%{$searchQuery}%")
                ->orWhere('course', 'like', "%{$searchQuery}%")
                ->orWhere('specialization', 'like', "%{$searchQuery}%")
                ->orWhere('degree', 'like', "%{$searchQuery}%")
                ->orWhere('unit', 'like', "%{$searchQuery}%");
        });
    }

    /**
     * Apply relevance-based ordering to the query
     *
     * @param \Illuminate\Database\Eloquent\Builder \$query
     * @param string \$searchQuery
     * @return void
     */
    protected function applyRelevanceOrdering(Builder $query, string $searchQuery): void
    {
        $query->orderByRaw("
            CASE 
                WHEN code = ? THEN 1
                WHEN code LIKE ? THEN 2
                WHEN course LIKE ? THEN 3
                WHEN specialization LIKE ? THEN 4
                WHEN degree LIKE ? THEN 5
                WHEN unit LIKE ? THEN 6
                ELSE 7
            END
        ", [
            $searchQuery,
            "%{$searchQuery}%",
            "%{$searchQuery}%",
            "%{$searchQuery}%",
            "%{$searchQuery}%",
            "%{$searchQuery}%"
        ]);
    }
}