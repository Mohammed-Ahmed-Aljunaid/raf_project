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
        $rawQuery = trim((string) ($filters['query'] ?? ''));
        $resolvedTerm = $rawQuery !== '' ? $this->enrichmentService->resolveSearchTerm($rawQuery) : '';
        $clinicalAlias = $rawQuery !== ''
            ? $this->enrichmentService->resolveClinicalIngredient($resolvedTerm !== '' ? $resolvedTerm : $rawQuery)
            : null;
        $dosageFormFilter = ! empty($filters['dosage_form']) ? (string) $filters['dosage_form'] : null;
        $dosageFormGroup = $dosageFormFilter !== null ? DosageForm::matchGroup($dosageFormFilter) : [];
        $enrichedIds = [];

        if ($rawQuery !== '') {
            $searchTerm = '%'.$rawQuery.'%';
            $resolvedLike = '%'.$resolvedTerm.'%';
            $clinicalLike = $clinicalAlias !== null ? '%'.$clinicalAlias.'%' : null;

            // إذا كان البحث عن دواء عالمي أو ينقصه الشكل الدوائي المطلوب أو يتوفر محلياً بشكل دوائي واحد فقط، نستجلب كافة الأشكال من الكتالوج العالمي
            if (mb_strlen($rawQuery) >= 2) {
                $prefixLike = $rawQuery.'%';
                $resolvedPrefix = ($resolvedTerm !== '' ? $resolvedTerm : $rawQuery).'%';
                $localMatchQuery = Medicine::query()->where(function ($q) use ($prefixLike, $resolvedPrefix, $clinicalAlias) {
                    $q->where('name', 'like', $prefixLike)
                        ->orWhere('active_ingredient', 'like', $prefixLike)
                        ->orWhere('name', 'like', $resolvedPrefix)
                        ->orWhere('active_ingredient', 'like', $resolvedPrefix);

                    if ($clinicalAlias !== null) {
                        $q->orWhere('name', 'like', $clinicalAlias.'%')
                            ->orWhere('active_ingredient', 'like', $clinicalAlias.'%');
                    }
                });

                if (! empty($dosageFormGroup)) {
                    $localMatchQuery->whereIn('dosage_form', $dosageFormGroup);
                }

                $existingPrefixCount = (clone $localMatchQuery)->count();
                $distinctLocalForms = empty($dosageFormGroup)
                    ? (clone $localMatchQuery)->distinct()->count('dosage_form')
                    : $existingPrefixCount;

                if ($existingPrefixCount < 3 || (empty($dosageFormGroup) && mb_strlen($rawQuery) >= 3 && $distinctLocalForms < 2)) {
                    $globalItems = $this->enrichmentService->searchGlobalMedicines($rawQuery, 10, $dosageFormFilter);
                    $enrichedIds = $globalItems->pluck('id')->filter()->map(fn ($id) => (int) $id)->values()->toArray();
                }
            }

            $query->where(function ($q) use ($searchTerm, $resolvedLike, $clinicalLike, $enrichedIds) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('active_ingredient', 'like', $searchTerm)
                    ->orWhere('manufacturer', 'like', $searchTerm);

                if ($resolvedLike !== $searchTerm && $resolvedLike !== '%%') {
                    $q->orWhere('name', 'like', $resolvedLike)
                        ->orWhere('active_ingredient', 'like', $resolvedLike);
                }

                if ($clinicalLike !== null && $clinicalLike !== $resolvedLike && $clinicalLike !== '%%') {
                    $q->orWhere('name', 'like', $clinicalLike)
                        ->orWhere('active_ingredient', 'like', $clinicalLike);
                }

                if (! empty($enrichedIds)) {
                    $q->orWhereIn('id', $enrichedIds);
                }
            });
        }

        // Apply category filter from mobile search pills
        if (! empty($filters['category']) && $filters['category'] !== 'الكل') {
            $this->applyCategoryFilter($query, (string) $filters['category']);
        }

        // Apply grouped dosage form filter (e.g. syrup -> syrup/suspension, cream -> cream/ointment/gel)
        if (! empty($dosageFormGroup)) {
            $query->whereIn('dosage_form', $dosageFormGroup);
        } elseif ($dosageFormFilter !== null) {
            $query->where('dosage_form', $dosageFormFilter);
        }

        // Apply manufacturer filter
        if (! empty($filters['manufacturer'])) {
            $query->where('manufacturer', 'like', '%'.$filters['manufacturer'].'%');
        }

        // Apply active ingredient filter
        if (! empty($filters['active_ingredient'])) {
            $query->where('active_ingredient', 'like', '%'.$filters['active_ingredient'].'%');
        }

        // Apply concentration range filters (MySQL & SQLite compatible DECIMAL cast)
        if (! empty($filters['min_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(REPLACE(LOWER(concentration), ' mg', ''), 'mg', '') AS DECIMAL(10, 2)) >= ?)", [(float) $filters['min_concentration']]);
        }

        if (! empty($filters['max_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(REPLACE(LOWER(concentration), ' mg', ''), 'mg', '') AS DECIMAL(10, 2)) <= ?)", [(float) $filters['max_concentration']]);
        }

        // Apply prescription requirement filter
        if (isset($filters['requires_prescription'])) {
            $query->where('requires_prescription', (bool) $filters['requires_prescription']);
        }

        // Apply active status filter
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        // Apply sorting (prioritize direct brand/ingredient hits before clinical alias expansion)
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortDirection = $filters['sort_direction'] ?? 'asc';
        if ($rawQuery !== '' && ! isset($filters['sort_by'])) {
            $needlePrefix = mb_strtolower($resolvedTerm !== '' ? $resolvedTerm : $rawQuery).'%';
            $query->orderByRaw(
                'CASE WHEN LOWER(name) LIKE ? THEN 0 WHEN LOWER(active_ingredient) LIKE ? THEN 1 ELSE 2 END',
                [$needlePrefix, $needlePrefix]
            );
        }
        $query->orderBy($sortBy, $sortDirection);

        // Apply limit and offset
        $limit = $filters['limit'] ?? 20;
        $offset = $filters['offset'] ?? 0;

        $results = $query->offset($offset)->limit($limit)->get();
        if ($results->isNotEmpty()) {
            $this->enrichmentService->hydrateMedicinesWithRealImages(
                $results,
                $resolvedTerm !== '' ? $resolvedTerm : $rawQuery
            );
        }

        // إذا لم يطابق البحث الحرفي نتائج بسبب خطأ إملائي بسيط (مثل cAfa -> Cataflam/Cafanol)، نبحث بالتشابه النصي المرن على الكتالوج الفعلي
        if ($results->isEmpty() && $rawQuery !== '' && mb_strlen($rawQuery) >= 2 && (int) $offset === 0) {
            $fuzzyQuery = Medicine::query();

            if (! empty($filters['category']) && $filters['category'] !== 'الكل') {
                $this->applyCategoryFilter($fuzzyQuery, (string) $filters['category']);
            }
            if (! empty($dosageFormGroup)) {
                $fuzzyQuery->whereIn('dosage_form', $dosageFormGroup);
            } elseif ($dosageFormFilter !== null) {
                $fuzzyQuery->where('dosage_form', $dosageFormFilter);
            }
            if (isset($filters['is_active'])) {
                $fuzzyQuery->where('is_active', $filters['is_active']);
            } else {
                $fuzzyQuery->where('is_active', true);
            }

            $needle = mb_strtolower($resolvedTerm !== '' ? $resolvedTerm : $rawQuery);

            if (mb_strlen($needle) >= 4) {
                return $this->findStrictTypoMatches(
                    $fuzzyQuery,
                    $needle,
                    [],
                    (int) $limit,
                    $rawQuery
                );
            }

            return collect();
        }

        return $results;
    }

    /**
     * Get search suggestions based on partial input with strict medical precision:
     * exact/prefix matches, real FDA/RxNav enrichment, and strict typo correction only (no false matches).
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
                ->map(fn (Medicine $medicine) => $this->formatMedicineSuggestion($medicine, 'yemeni_catalog'));
        }

        $resolvedTerm = $this->enrichmentService->resolveSearchTerm($cleanQuery);
        $clinicalAlias = $this->enrichmentService->resolveClinicalIngredient($resolvedTerm !== '' ? $resolvedTerm : $cleanQuery);
        $needle = mb_strtolower($resolvedTerm !== '' ? $resolvedTerm : $cleanQuery);
        $searchTerm = '%'.$cleanQuery.'%';
        $resolvedLike = '%'.$resolvedTerm.'%';
        $clinicalLike = $clinicalAlias !== null ? '%'.$clinicalAlias.'%' : null;

        // 1. البحث الدقيق في دليل الأدوية المحلي بأولوية الترتيب التدرّجي (البادئة ثم الكلمات ثم الاحتواء ثم الشركة المصنعة)
        $localModels = Medicine::query()
            ->where(function ($q) use ($searchTerm, $resolvedLike, $clinicalLike) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('active_ingredient', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm)
                    ->orWhere('manufacturer', 'like', $searchTerm);

                if ($resolvedLike !== $searchTerm && $resolvedLike !== '%%') {
                    $q->orWhere('name', 'like', $resolvedLike)
                        ->orWhere('active_ingredient', 'like', $resolvedLike)
                        ->orWhere('manufacturer', 'like', $resolvedLike);
                }

                if ($clinicalLike !== null && $clinicalLike !== $resolvedLike && $clinicalLike !== '%%') {
                    $q->orWhere('name', 'like', $clinicalLike)
                        ->orWhere('active_ingredient', 'like', $clinicalLike);
                }
            })
            ->where('is_active', true)
            ->orderByRaw(
                'CASE WHEN LOWER(name) LIKE ? THEN 0 WHEN LOWER(name) LIKE ? THEN 1 WHEN LOWER(active_ingredient) LIKE ? THEN 2 WHEN LOWER(manufacturer) LIKE ? THEN 3 ELSE 4 END',
                [$needle.'%', '% '.$needle.'%', $needle.'%', $needle.'%']
            )
            ->orderBy('name', 'asc')
            ->limit(max($limit * 3, 30))
            ->get();

        if ($localModels->isNotEmpty() && mb_strlen($cleanQuery) >= 3) {
            // إذا كان الإثراء العالمي سيعمل بعد خطوة محلية، نكتفي أولاً بالمحلي ثم نكمل من النتيجة الموحدة دون إبطاء مزدوج
            $this->enrichmentService->hydrateMedicinesWithRealImages(
                $localModels,
                $resolvedTerm !== '' ? $resolvedTerm : $cleanQuery,
                ! $includeGlobal
            );
        }

        $localMedicines = $localModels->map(fn (Medicine $medicine) => $this->formatMedicineSuggestion($medicine, 'yemeni_catalog'));

        $combined = $localMedicines;

        // 2. الإكمال التلقائي والإثراء العالمي من NIH RxTerms و OpenFDA NDC و RxNav (بما فيها تعدد الأشكال الدوائية وتصحيح الإملاء)
        if ($includeGlobal && mb_strlen($cleanQuery) >= 2) {
            $globalMedicines = $this->enrichmentService->searchGlobalMedicines($cleanQuery, $limit);
            if ($localModels->isNotEmpty() && $globalMedicines->isNotEmpty()) {
                $this->enrichmentService->hydrateMedicinesWithRealImages(
                    $localModels,
                    $resolvedTerm !== '' ? $resolvedTerm : $cleanQuery,
                    false
                );
                $localMedicines = $localModels->map(fn (Medicine $medicine) => $this->formatMedicineSuggestion($medicine, 'yemeni_catalog'));
                $combined = $localMedicines;
            }
            $combined = $combined->concat($globalMedicines);
        }

        $deduped = $this->deduplicateSuggestions($combined);

        // 3. عند عدم وجود أي نتيجة دقيقة محلية أو عالمية وبحد أدنى 4 أحرف: التصحيح الإملائي الصارم فقط دون إقحام أدوية خاطئة
        if ($deduped->isEmpty() && mb_strlen($needle) >= 4) {
            $typoMeds = $this->findStrictTypoMatches(
                Medicine::query()->where('is_active', true),
                $needle,
                [],
                min($limit, 6),
                $cleanQuery
            )->map(fn (Medicine $medicine) => $this->formatMedicineSuggestion($medicine, 'yemeni_catalog'));

            $deduped = $this->deduplicateSuggestions($typoMeds);
        }

        // 4. إضافة مقترحات الإكمال التلقائي العالمية مع أشكالها الدوائية السريرية الصحيحة
        if ($includeGlobal && mb_strlen($cleanQuery) >= 2 && $deduped->count() < $limit) {
            $entries = $this->enrichmentService->getAutocompleteEntries($cleanQuery, 12);
            $existingKeys = $deduped->map(fn ($item) => mb_strtolower((string) ($item['name'] ?? '')).'|'.($item['dosage_form'] ?? ''))->all();

            $termItems = collect();
            foreach ($entries as $entry) {
                $termName = trim((string) ($entry['name'] ?? ''));
                if ($termName === '') {
                    continue;
                }
                $norm = mb_strtolower($termName);
                $matchesQuery = str_contains($norm, $needle)
                    || ($clinicalAlias !== null && str_contains($norm, $clinicalAlias));

                $formVal = (string) ($entry['dosage_form'] ?? DosageForm::TABLET->value);
                $formLbl = (string) ($entry['dosage_form_label'] ?? (DosageForm::tryFrom($formVal)?->label() ?? 'أقراص / حبوب'));
                $entryKey = $norm.'|'.$formVal;

                if ($matchesQuery && ! in_array($entryKey, $existingKeys, true)) {
                    $termItems->push([
                        'id' => 0,
                        'name' => $termName,
                        'active_ingredient' => (string) ($entry['active_ingredient'] ?? ''),
                        'concentration' => (string) ($entry['concentration'] ?? ''),
                        'dosage_form' => $formVal,
                        'dosage_form_label' => $formLbl,
                        'manufacturer' => 'NIH RxTerms / FDA',
                        'requires_prescription' => false,
                        'max_price' => null,
                        'image_url' => null,
                        'thumb_url' => null,
                        'origin' => 'global_autocomplete',
                        'display' => sprintf('%s - %s', $termName, $formLbl),
                    ]);
                    $existingKeys[] = $entryKey;
                }
            }

            $deduped = $deduped->concat($termItems);
        }

        return $deduped->take($limit)->values();
    }

    /**
     * Format a Medicine Eloquent model into the unified suggestion/card payload (DRY).
     *
     * @return array<string, mixed>
     */
    private function formatMedicineSuggestion(Medicine $medicine, string $origin = 'yemeni_catalog'): array
    {
        $dosageFormVal = $medicine->dosage_form instanceof DosageForm
            ? $medicine->dosage_form->value
            : ($medicine->dosage_form?->value ?? (string) $medicine->dosage_form);

        $dosageFormLabel = $medicine->dosage_form instanceof DosageForm
            ? $medicine->dosage_form->label()
            : $dosageFormVal;

        $imageUrl = $medicine->image_url;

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
            'image_url' => $imageUrl,
            'thumb_url' => $imageUrl,
            'origin' => $origin,
            'display' => sprintf('%s (%s) - %s', $medicine->name, $medicine->concentration, $dosageFormLabel),
        ];
    }

    /**
     * Remove duplicate suggestions by database ID or (normalized trade name + dosage form) while preserving rank order.
     */
    private function deduplicateSuggestions(Collection $items): Collection
    {
        $seen = [];

        return $items->filter(function ($item) use (&$seen): bool {
            $id = (int) ($item['id'] ?? 0);
            $cleanTitle = preg_replace('/\s*\[[^\]]+\]/', '', (string) ($item['name'] ?? '')) ?? (string) ($item['name'] ?? '');
            $nameKey = mb_strtolower(trim($cleanTitle));
            $formKey = mb_strtolower(trim((string) ($item['dosage_form'] ?? '')));
            $compositeKey = $nameKey !== '' ? 'name:'.$nameKey.'|'.$formKey : '';
            $key = $id > 0 ? 'id:'.$id : $compositeKey;

            if (isset($seen[$key]) || ($compositeKey !== '' && isset($seen[$compositeKey]))) {
                return false;
            }

            $seen[$key] = true;
            if ($compositeKey !== '') {
                $seen[$compositeKey] = true;
            }

            return true;
        })->values();
    }

    /**
     * Strictly match catalog medicines ONLY when an actual medicine/ingredient token is
     * within a tight 1-2 character edit distance (never dragging unrelated drugs by loose overlap).
     */
    private function findStrictTypoMatches(
        $baseQuery,
        string $needle,
        array $excludeIds,
        int $limit,
        string $rawQuery = ''
    ): Collection {
        $cleanNeedle = preg_replace('/[^a-z0-9\p{Arabic}]/u', '', mb_strtolower($needle)) ?? '';
        if ($limit <= 0 || mb_strlen($cleanNeedle) < 4) {
            return collect();
        }

        if (! empty($excludeIds)) {
            $baseQuery->whereNotIn('id', $excludeIds);
        }

        $firstChar = mb_substr($cleanNeedle, 0, 1);
        $rawFirst = $rawQuery !== '' ? mb_substr(mb_strtolower(trim($rawQuery)), 0, 1) : $firstChar;

        $candidates = (clone $baseQuery)
            ->where(function ($q) use ($firstChar, $rawFirst) {
                $q->where('name', 'like', $firstChar.'%')
                    ->orWhere('active_ingredient', 'like', $firstChar.'%')
                    ->orWhere('name', 'like', '% '.$firstChar.'%')
                    ->orWhere('active_ingredient', 'like', '% '.$firstChar.'%');
                if ($rawFirst !== $firstChar && $rawFirst !== '') {
                    $q->orWhere('name', 'like', $rawFirst.'%')
                        ->orWhere('active_ingredient', 'like', $rawFirst.'%');
                }
            })
            ->limit(250)
            ->get();

        return $candidates
            ->map(fn (Medicine $med) => [
                'med' => $med,
                'score' => $this->scoreStrictTypo($med, $cleanNeedle),
            ])
            ->filter(fn (array $row) => $row['score'] >= 74.0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('med')
            ->values();
    }

    /**
     * Compute strict Levenshtein-bounded typo similarity against medicine name & active ingredient tokens ONLY.
     */
    private function scoreStrictTypo(Medicine $medicine, string $needle): float
    {
        $needleLen = mb_strlen($needle);
        if ($needleLen < 4) {
            return 0.0;
        }

        // Strict ceiling: max 1 edit for 4-6 char words, max 2 edits for 7+ char words
        $maxDistance = $needleLen >= 7 ? 2 : 1;
        $firstChar = mb_substr($needle, 0, 1);

        $fields = [
            mb_strtolower((string) $medicine->name),
            mb_strtolower((string) ($medicine->active_ingredient ?? '')),
        ];

        $bestScore = 0.0;
        foreach ($fields as $field) {
            if ($field === '') {
                continue;
            }

            $tokens = preg_split('/[\s\-\(\)\[\],\/]+/u', $field) ?: [];
            foreach ($tokens as $token) {
                $cleanToken = preg_replace('/[^a-z0-9\p{Arabic}]/u', '', $token) ?? '';
                $tokLen = mb_strlen($cleanToken);
                if ($tokLen < max(4, $needleLen - $maxDistance)) {
                    continue;
                }
                if (mb_substr($cleanToken, 0, 1) !== $firstChar) {
                    continue;
                }

                // Compare against full token (if comparable length) and prefix slice matching needle length
                $slices = [];
                if (abs($tokLen - $needleLen) <= $maxDistance) {
                    $slices[] = $cleanToken;
                }
                if ($tokLen >= $needleLen) {
                    $slices[] = mb_substr($cleanToken, 0, $needleLen);
                }

                foreach ($slices as $slice) {
                    $dist = levenshtein($needle, $slice);
                    if ($dist <= $maxDistance) {
                        $maxLen = max(strlen($needle), strlen($slice), 1);
                        $pct = (1.0 - ($dist / $maxLen)) * 100.0;
                        if ($pct >= 74.0) {
                            $bestScore = max($bestScore, $pct);
                        }
                    }
                }
            }
        }

        return $bestScore;
    }

    /**
     * جلب الأشكال الدوائية المتاحة لنفس الدواء / المادة الفعالة والبدائل التجارية المعتمدة لشاشة التفاصيل.
     *
     * @return array{available_forms: array<int, array<string, mixed>>, alternatives: array<int, array<string, mixed>>}
     */
    public function getRelatedVariantsAndAlternatives(Medicine $medicine): array
    {
        $this->enrichmentService->ensureIngredientDosageForms($medicine);

        $rawIngredient = trim((string) $medicine->active_ingredient);
        $cleanIngredient = trim((string) preg_replace('/\([^)]*\)/u', '', $rawIngredient));
        $baseToken = preg_split('/[\s,;+\/]+/u', mb_strtolower($cleanIngredient))[0] ?? '';
        $clinicalAlias = $this->enrichmentService->resolveClinicalIngredient($medicine->name)
            ?? $this->enrichmentService->resolveClinicalIngredient($rawIngredient);
        $brandStem = preg_split('/[\s\d\-\/(\[]+/u', mb_strtolower(trim((string) $medicine->name)))[0] ?? '';

        $isSourceCombo = str_contains($rawIngredient, '/') || str_contains($rawIngredient, '+') || str_contains(mb_strtolower($rawIngredient), ' and ');
        $siblings = Medicine::query()
            ->where('is_active', true)
            ->where(function ($q) use ($baseToken, $clinicalAlias, $brandStem, $medicine) {
                $q->where('id', $medicine->id);
                if (mb_strlen($baseToken) >= 4) {
                    $q->orWhere('active_ingredient', 'like', '%'.$baseToken.'%')
                        ->orWhere('name', 'like', '%'.$baseToken.'%');
                }
                if ($clinicalAlias !== null && mb_strlen($clinicalAlias) >= 4) {
                    $q->orWhere('active_ingredient', 'like', '%'.$clinicalAlias.'%')
                        ->orWhere('name', 'like', '%'.$clinicalAlias.'%');
                }
                if (mb_strlen($brandStem) >= 4) {
                    $q->orWhere('name', 'like', $brandStem.'%');
                }
            })
            ->orderByRaw(
                'CASE WHEN id = ? THEN 0 WHEN LOWER(name) LIKE ? THEN 1 WHEN LOWER(active_ingredient) = ? THEN 2 ELSE 3 END',
                [$medicine->id, ($brandStem !== '' ? $brandStem : '__none__').'%', mb_strtolower($rawIngredient)]
            )
            ->orderBy('name', 'asc')
            ->limit(48)
            ->get();

        // Filter out multi-drug combination packs when inspecting a single-ingredient drug (unless current item)
        $monotherapyOrMatching = $siblings->filter(function (Medicine $s) use ($medicine, $isSourceCombo): bool {
            if ($s->id === $medicine->id || $isSourceCombo) {
                return true;
            }
            $ing = mb_strtolower((string) $s->active_ingredient);

            return ! str_contains($ing, '/') && ! str_contains($ing, '+') && ! str_contains($ing, ' and ');
        })->values();

        if ($monotherapyOrMatching->isNotEmpty()) {
            $this->enrichmentService->hydrateMedicinesWithRealImages(
                $monotherapyOrMatching,
                $brandStem !== '' ? $brandStem : (string) $medicine->name
            );
        }

        // Rank cleanest matches first, then deduplicate strictly by distinct dosage_form (one clean pill per real dosage form)
        $availableForms = [];
        $seenForms = [];
        foreach ($monotherapyOrMatching as $sibling) {
            $formEnum = $sibling->dosage_form instanceof DosageForm
                ? $sibling->dosage_form
                : (DosageForm::normalize($sibling->dosage_form) ?? DosageForm::TABLET);

            if (isset($seenForms[$formEnum->value])) {
                continue;
            }
            $seenForms[$formEnum->value] = true;

            $availableForms[] = [
                'id' => $sibling->id,
                'name' => $sibling->name,
                'active_ingredient' => $sibling->active_ingredient,
                'concentration' => $sibling->concentration,
                'dosage_form' => $formEnum->value,
                'dosage_form_label' => $formEnum->label(),
                'manufacturer' => $sibling->manufacturer,
                'requires_prescription' => (bool) $sibling->requires_prescription,
                'max_price' => $sibling->max_price !== null ? (float) $sibling->max_price : null,
                'image_url' => $sibling->image_url,
                'thumb_url' => $sibling->thumb_url,
                'is_current' => $sibling->id === $medicine->id,
            ];
        }

        $alternatives = $monotherapyOrMatching
            ->filter(fn (Medicine $s) => $s->id !== $medicine->id)
            ->unique(fn (Medicine $s) => mb_strtolower($s->name).'|'.($s->dosage_form instanceof DosageForm ? $s->dosage_form->value : (string) $s->dosage_form))
            ->take(10)
            ->map(fn (Medicine $s) => $this->formatMedicineSuggestion($s, $s->max_price !== null ? 'yemeni_catalog' : 'global_catalog'))
            ->values()
            ->toArray();

        return [
            'available_forms' => array_values($availableForms),
            'alternatives' => $alternatives,
        ];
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

    /**
     * Apply therapeutic or origin category filter matching mobile catalog chips.
     */
    private function applyCategoryFilter($query, string $category): void
    {
        if (str_contains($category, 'محلية') || str_contains($category, 'اليمن')) {
            $query->whereNotNull('max_price');

            return;
        }

        if (str_contains($category, 'مستوردة') || str_contains($category, 'عالمية')) {
            $query->whereNull('max_price');

            return;
        }

        $keywordGroups = [
            'مسكن' => ['paracetamol', 'ibuprofen', 'diclofenac', 'aspirin', 'parecoxib', 'tenoxicam', 'panadol', 'adol', 'brufen', 'voltaren', 'cataflam', 'مسكن', 'ألم', 'حرارة'],
            'مضاد' => ['amoxicillin', 'azithromycin', 'ciprofloxacin', 'cefixime', 'ampicillin', 'augmentin', 'zithromax', 'curam', 'مضاد'],
            'فيتامين' => ['vitamin', 'zinc', 'iron', 'calcium', 'folic', 'b12', 'فيتامين', 'مكمل'],
            'ضغط' => ['bisoprolol', 'amlodipine', 'losartan', 'captopril', 'furosemide', 'atorvastatin', 'concor', 'lipitor', 'lasix', 'ضغط', 'قلب', 'كوليسترول'],
            'سكر' => ['metformin', 'insulin', 'gliclazide', 'glucophage', 'glimepiride', 'سكر', 'إنسولين', 'أنسولين'],
            'هضمي' => ['omeprazole', 'esomeprazole', 'pantoprazole', 'domperidone', 'nexium', 'معدة', 'حموضة', 'هضمي'],
        ];

        foreach ($keywordGroups as $groupKey => $terms) {
            if (str_contains($category, $groupKey)) {
                $query->where(function ($subQuery) use ($terms): void {
                    foreach ($terms as $term) {
                        $like = '%'.$term.'%';
                        $subQuery->orWhere('name', 'like', $like)
                            ->orWhere('active_ingredient', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    }
                });

                return;
            }
        }
    }
}
