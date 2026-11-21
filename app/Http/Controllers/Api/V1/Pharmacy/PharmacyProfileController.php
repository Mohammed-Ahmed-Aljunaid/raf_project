<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePharmacyProfileRequest;
use App\Http\Resources\PharmacyResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyProfileController handles pharmacy profile management.
 */
class PharmacyProfileController extends Controller
{
    /**
     * Get the authenticated pharmacy's profile.
     *
     * GET /api/v1/pharmacy/profile
     */
    public function show(Request $request): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = $request->user() ?? Auth::user();

        if (! $pharmacy) {
            return ApiResponse::error('غير مصرح لك بعرض بيانات الصيدلية.', null, 401);
        }

        if (! ($pharmacy instanceof \App\Models\Pharmacy)) {
            $linked = \App\Models\Pharmacy::where('phone', $pharmacy->phone)->first();
            if ($linked) {
                $pharmacy = $linked;
            }
        }

        return ApiResponse::success(
            new PharmacyResource($pharmacy),
            'تم جلب بيانات الصيدلية بنجاح.'
        );
    }

    /**
     * Update the authenticated pharmacy's profile.
     *
     * PUT /api/v1/pharmacy/profile
     */
    public function update(UpdatePharmacyProfileRequest $request): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = $request->user() ?? Auth::user();

        // Ensure the entity is a pharmacy
        if (! $pharmacy) {
            return ApiResponse::error('غير مصرح لك بتعديل بيانات الصيدلية.', null, 401);
        }

        if (! ($pharmacy instanceof \App\Models\Pharmacy)) {
            $linked = \App\Models\Pharmacy::where('phone', $pharmacy->phone)->first();
            if ($linked) {
                $pharmacy = $linked;
            }
        }

        // Update the pharmacy profile with validated data
        $pharmacy->update($request->validated());

        return ApiResponse::success(
            new PharmacyResource($pharmacy->fresh()),
            'تم تحديث بيانات الصيدلية بنجاح.'
        );
    }
}
