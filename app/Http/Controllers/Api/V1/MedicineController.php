<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchMedicinesRequest;
use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use App\Services\MedicineSearchService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Medicine Controller for managing medicine catalog, smart search, and autocomplete suggestions.
 */
class MedicineController extends Controller
{
    public function __construct(
        protected MedicineSearchService $searchService
    ) {}

    /**
     * Display a listing of medicines with optional search and filtering.
     *
     * GET /api/v1/medicines
     */
    public function index(SearchMedicinesRequest $request): AnonymousResourceCollection
    {
        $medicines = $this->searchService->search($request->validated());

        return MedicineResource::collection($medicines);
    }

    /**
     * Instant autocomplete suggestions for customer search bar (Spec Section 7.2 & FR-009, FR-010).
     * Supports both Yemeni and global approved medicines via OpenFDA.
     *
     * GET /api/v1/medicines/suggestions
     */
    public function suggestions(Request $request): JsonResponse
    {
        $query = (string) $request->input('query', '');
        $limit = min((int) $request->input('limit', 25), 100);
        $includeGlobal = filter_var($request->input('include_global', true), FILTER_VALIDATE_BOOLEAN);

        $suggestions = $this->searchService->getSuggestions($query, $limit, $includeGlobal);

        return ApiResponse::success($suggestions, 'تم جلب اقتراحات البحث بنجاح.');
    }

    /**
     * Store a newly created medicine in storage.
     *
     * POST /api/v1/medicines
     */
    public function store(StoreMedicineRequest $request): MedicineResource
    {
        $medicine = Medicine::create($request->validated());

        return new MedicineResource($medicine);
    }

    /**
     * Display the specified medicine along with its real available dosage forms and therapeutic alternatives.
     *
     * GET /api/v1/medicines/{medicine}
     */
    public function show(Medicine $medicine): MedicineResource
    {
        $related = $this->searchService->getRelatedVariantsAndAlternatives($medicine);
        $medicine->setAttribute('available_forms_payload', $related['available_forms']);
        $medicine->setAttribute('alternatives_payload', $related['alternatives']);

        return new MedicineResource($medicine);
    }

    /**
     * Update the specified medicine in storage.
     *
     * PUT/PATCH /api/v1/medicines/{medicine}
     */
    public function update(UpdateMedicineRequest $request, Medicine $medicine): MedicineResource
    {
        $medicine->update($request->validated());

        return new MedicineResource($medicine);
    }

    /**
     * Remove the specified medicine from storage.
     *
     * DELETE /api/v1/medicines/{medicine}
     */
    public function destroy(Medicine $medicine): JsonResponse
    {
        $medicine->delete();

        return response()->json(null, 204);
    }
}
