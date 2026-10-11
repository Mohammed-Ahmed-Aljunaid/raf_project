<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchMedicinesRequest;
use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Medicine Controller for managing medicine catalog.
 *
 * Responsibility:
 * - Handle HTTP requests for medicine CRUD operations
 * - Validate incoming requests via Form Requests
 * - Return formatted responses via API Resources
 *
 * No business logic here (Clean Code principle)
 */
class MedicineController extends Controller
{
    /**
     * Display a listing of medicines with optional search and filtering.
     */
    public function index(SearchMedicinesRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $query = Medicine::query();

        // Apply filters
        if (isset($validated['query'])) {
            $query->where(function ($q) use ($validated) {
                $q->where('name', 'like', '%'.$validated['query'].'%')
                    ->orWhere('active_ingredient', 'like', '%'.$validated['query'].'%')
                    ->orWhere('manufacturer', 'like', '%'.$validated['query'].'%');
            });
        }

        if (isset($validated['dosage_form'])) {
            $query->where('dosage_form', $validated['dosage_form']);
        }

        if (isset($validated['manufacturer'])) {
            $query->where('manufacturer', 'like', '%'.$validated['manufacturer'].'%');
        }

        if (isset($validated['active_ingredient'])) {
            $query->where('active_ingredient', 'like', '%'.$validated['active_ingredient'].'%');
        }

        if (isset($validated['min_concentration']) && isset($validated['max_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS INTEGER) >= ?)", [$validated['min_concentration']])
                ->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS INTEGER) <= ?)", [$validated['max_concentration']]);
        } elseif (isset($validated['min_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS INTEGER) >= ?)", [$validated['min_concentration']]);
        } elseif (isset($validated['max_concentration'])) {
            $query->whereRaw("(CAST(REPLACE(concentration, ' mg', '') AS INTEGER) <= ?)", [$validated['max_concentration']]);
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $validated['is_active']);
        }

        // Apply sorting
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDirection = $validated['sort_direction'] ?? 'asc';
        $query->orderBy($sortBy, $sortDirection);

        // Apply pagination
        $limit = $validated['limit'] ?? 20;
        $offset = $validated['offset'] ?? 0;

        $medicines = $query->offset($offset)->limit($limit)->get();

        return MedicineResource::collection($medicines);
    }

    /**
     * Store a newly created medicine in storage.
     */
    public function store(StoreMedicineRequest $request): MedicineResource
    {
        $medicine = Medicine::create($request->validated());

        return new MedicineResource($medicine);
    }

    /**
     * Display the specified medicine.
     */
    public function show(Medicine $medicine): MedicineResource
    {
        return new MedicineResource($medicine);
    }

    /**
     * Update the specified medicine in storage.
     */
    public function update(UpdateMedicineRequest $request, Medicine $medicine): MedicineResource
    {
        $medicine->update($request->validated());

        return new MedicineResource($medicine);
    }

    /**
     * Remove the specified medicine from storage.
     */
    public function destroy(Medicine $medicine): JsonResponse
    {
        $medicine->delete();

        return response()->json(null, 204);
    }
}
