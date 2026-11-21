<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DosageForm;
use App\Models\Medicine;
use Illuminate\Support\Collection;

class MedicineSearchService
{
    public function __construct(
        protected DrugCatalogEnrichmentService $enrichmentService
    ) {}

    /**
     * Search medicines with filters and full-text search.
     */
    public function search(array $filters): Collection
    {
        $query = Medicine::query();

        // Apply text search
        if (! empty($filters['query'])) {
            $rawQuery = trim($filters['query']);
            $searchTerm = '%'.$rawQuery.'%';

            // إذا كان البحث عن دواء عالمي أو عدد النتائج قليل، يتم استدعاء الكتالوج العالمي وحفظه تلقائياً
            if (mb_strlen($rawQuery) >= 2) {
                $existingCount = Medicine::where('name', 'like', $searchTerm)
                    ->orWhere('active_ingredient', 'like', $searchTerm)
                    ->count();

                if ($existingCount < 3) {
                    $this->enrichmentService->searchGlobalMedicines($rawQuery, 5);
                }
            }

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

        // Apply concentration range filters (robust numeric extraction)
        if (! empty($filters['min_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(REPLACE(concentration, ' mg', ''), 'mg', '') AS INTEGER) >= ?)", [$filters['min_concentration']]);
        }

        if (! empty($filters['max_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(REPLACE(concentration, ' mg', ''), 'mg', '') AS INTEGER) <= ?)", [$filters['max_concentration']]);
        }

        // Apply prescription requirement filter
        if (isset($filters['requires_prescription'])) {
            $query->where('requires_prescription', (bool) $filters['requires_prescription']);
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

        return $query->offset($offset)->limit($limit)->get();
    }

    /**
     * Get search suggestions based on partial input with autocomplete and external enrichment.
     *
     * @param string $query مصطلح البحث
     * @param int $limit الحد الأقصى للاقتراحات
     * @param bool $includeGlobal تضمين الأدوية العالمية من OpenFDA عند الحاجة
     * @return Collection
     */
    public function getSuggestions(string $query, int $limit = 25, bool $includeGlobal = true): Collection
    {
        $cleanQuery = trim($query);

        // عند فتح الكتالوج بدون استعلام، نعيد قائمة الأدوية المعتمدة لتمكين التصفح المباشر
        if (empty($cleanQuery)) {
            return Medicine::query()
                ->where('is_active', true)
                ->orderBy('name', 'asc')
                ->limit($limit)
                ->get()
                ->map(function (Medicine $medicine) {
                    $dosageFormVal = $medicine->dosage_form instanceof DosageForm
                        ? $medicine->dosage_form->value
                        : ($medicine->dosage_form?->value ?? (string) $medicine->dosage_form);

                    $dosageFormLabel = $medicine->dosage_form instanceof DosageForm
                        ? $medicine->dosage_form->label()
                        : $dosageFormVal;

                    return [
                        'id' => $medicine->id,
                        'name' => $medicine->name,
                        'active_ingredient' => $medicine->active_ingredient,
                        'concentration' => $medicine->concentration,
                        'dosage_form' => $dosageFormVal,
                        'dosage_form_label' => $dosageFormLabel,
                        'manufacturer' => $medicine->manufacturer,
                        'requires_prescription' => (bool) $medicine->requires_prescription,
                        'max_price' => $medicine->max_price !== null ? (float) $medicine->max_price : null,
                        'image_url' => $medicine->image_url,
                        'thumb_url' => $medicine->thumb_url,
                        'origin' => 'yemeni_catalog',
                        'display' => sprintf('%s (%s) - %s', $medicine->name, $medicine->concentration, $dosageFormLabel),
                    ];
                });
        }

        $searchTerm = '%' . $cleanQuery . '%';

        // 1. البحث في دليل الأدوية اليمني المركزي المعتمد
        $localMedicines = Medicine::query()
            ->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('active_ingredient', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm)
                    ->orWhere('manufacturer', 'like', $searchTerm);
            })
            ->where('is_active', true)
            ->limit($limit)
            ->get()
            ->map(function (Medicine $medicine) {
                $dosageFormVal = $medicine->dosage_form instanceof DosageForm
                    ? $medicine->dosage_form->value
                    : ($medicine->dosage_form?->value ?? (string) $medicine->dosage_form);

                $dosageFormLabel = $medicine->dosage_form instanceof DosageForm
                    ? $medicine->dosage_form->label()
                    : $dosageFormVal;

                return [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'active_ingredient' => $medicine->active_ingredient,
                    'concentration' => $medicine->concentration,
                    'dosage_form' => $dosageFormVal,
                    'dosage_form_label' => $dosageFormLabel,
                    'manufacturer' => $medicine->manufacturer,
                    'requires_prescription' => (bool) $medicine->requires_prescription,
                    'max_price' => $medicine->max_price !== null ? (float) $medicine->max_price : null,
                    'image_url' => $medicine->image_url,
                    'thumb_url' => $medicine->thumb_url,
                    'origin' => 'yemeni_catalog',
                    'display' => sprintf('%s (%s) - %s', $medicine->name, $medicine->concentration, $dosageFormLabel),
                ];
            });

        // 2. إذا كانت النتائج المحلية قليلة والعميل يبحث عن علاج محتمل (حرفين فأكثر)، نستعلم الكتالوج العالمي
        if ($includeGlobal && $localMedicines->count() < $limit && mb_strlen($cleanQuery) >= 2) {
            $remainingCount = $limit - $localMedicines->count();
            $globalMedicines = $this->enrichmentService->searchGlobalMedicines($cleanQuery, $remainingCount);

            return $localMedicines->concat($globalMedicines)->values();
        }

        return $localMedicines;
    }

    /**
     * Get unique dosage forms for filter dropdowns.
     */
    public function getDosageForms(): array
    {
        return Medicine::whereNotNull('dosage_form')
            ->distinct()
            ->pluck('dosage_form')
            ->map(fn ($form) => $form instanceof DosageForm ? $form->value : ($form?->value ?? (string) $form))
            ->filter()
            ->values()
            ->toArray();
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
