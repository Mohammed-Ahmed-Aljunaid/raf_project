<?php

namespace App\Services;

use App\Models\Medicine;
use Illuminate\Support\Collection;

class MedicineSearchService
{
    /**
     * Search medicines with filters and full-text search.
     */
    public function search(array $filters): Collection
    {
        $query = Medicine::query();

        // Apply text search
        if (! empty($filters['query'])) {
            $searchTerm = '%'.$filters['query'].'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('active_ingredient', 'like', $searchTerm)
                    ->orWhere('manufacturer', 'like', $searchTerm);
            });
        }

        // Apply dosage form filter
        if (! empty($filters['dosage_form'])) {
            $query->where('dosage_form', $filters['dosage_form']);
        }

        // Apply manufacturer filter
        if (! empty($filters['manufacturer'])) {
            $query->where('manufacturer', 'like', '%'.$filters['manufacturer'].'%');
        }

        // Apply active ingredient filter
        if (! empty($filters['active_ingredient'])) {
            $query->where('active_ingredient', 'like', '%'.$filters['active_ingredient'].'%');
        }

        // Apply concentration range filters
        if (! empty($filters['min_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS UNSIGNED) >= ?)", [$filters['min_concentration']]);
        }

        if (! empty($filters['max_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS UNSIGNED) <= ?)", [$filters['max_concentration']]);
        }

        // Apply active status filter
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortDirection = $filters['sort_direction'] ?? 'asc';
        $query->orderBy($sortBy, $sortDirection);

        // Apply limit and offset
        $limit = $filters['limit'] ?? 20;
        $offset = $filters['offset'] ?? 0;

        $medicines = $query->offset($offset)->limit($limit)->get();

        return $medicines;
    }

    /**
     * Get search suggestions based on partial input.
     */
    public function getSuggestions(string $query, int $limit = 10): Collection
    {
        if (empty($query)) {
            return collect();
        }

        $searchTerm = $query.'%';

        return Medicine::where('name', 'like', $searchTerm)
            ->orWhere('active_ingredient', 'like', $searchTerm)
            ->limit($limit)
            ->get(['id', 'name', 'active_ingredient', 'concentration', 'dosage_form'])
            ->map(function ($medicine) {
                return [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'active_ingredient' => $medicine->active_ingredient,
                    'concentration' => $medicine->concentration,
                    'dosage_form' => $medicine->dosage_form->value,
                    'display' => $medicine->name.' - '.$medicine->concentration.' '.$medicine->dosage_form->value,
                ];
            });
    }

    /**
     * Get unique dosage forms for filter dropdowns.
     */
    public function getDosageForms(): array
    {
        return Medicine::distinct()->pluck('dosage_form')->map(fn ($form) => $form->value)->toArray();
    }

    /**
     * Get unique manufacturers for filter dropdowns.
     */
    public function getManufacturers(int $limit = 50): Collection
    {
        return Medicine::whereNotNull('manufacturer')
            ->where('manufacturer', '<>', '')
            ->orderBy('manufacturer')
            ->limit($limit)
            ->pluck('manufacturer');
    }
}
