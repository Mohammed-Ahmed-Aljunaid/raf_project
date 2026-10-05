<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyInsuranceNetwork;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PharmacyNetworkController
 *
 * إدارة شركات وشبكات التأمين الطبي المعتمدة لدى الصيدلية (البند 25 و 29 من الوثيقة).
 */
class PharmacyNetworkController extends Controller
{
    /**
     * Get all insurance networks accepted by the authenticated pharmacy.
     *
     * GET /api/v1/pharmacy/insurance-networks
     */
    public function index(Request $request): JsonResponse
    {
        $pharmacy = $request->user();

        $networks = PharmacyInsuranceNetwork::where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)
            ->get();

        return ApiResponse::success(
            $networks,
            'تم جلب شبكات التأمين المعتمدة للصيدلية بنجاح.'
        );
    }

    /**
     * Add an accepted insurance company and network plan.
     *
     * POST /api/v1/pharmacy/insurance-networks
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'insurance_company_name' => ['required', 'string', 'max:255'],
            'network_name' => ['required', 'string', 'max:255'],
        ]);

        $pharmacy = $request->user();

        $network = PharmacyInsuranceNetwork::updateOrCreate([
            'pharmacy_id' => $pharmacy->id,
            'insurance_company_name' => trim($validated['insurance_company_name']),
            'network_name' => trim($validated['network_name']),
        ], [
            'is_active' => true,
        ]);

        // Sync comma-separated cache on pharmacy model
        $allNetworks = PharmacyInsuranceNetwork::where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)
            ->pluck('network_name')
            ->unique()
            ->implode(',');

        $pharmacy->update(['insurance_networks' => $allNetworks]);

        return ApiResponse::success(
            $network,
            'تمت إضافة شبكة التأمين بنجاح.',
            201
        );
    }

    /**
     * Remove an accepted insurance network.
     *
     * DELETE /api/v1/pharmacy/insurance-networks/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $pharmacy = $request->user();

        $network = PharmacyInsuranceNetwork::where('id', $id)
            ->where('pharmacy_id', $pharmacy->id)
            ->firstOrFail();

        $network->delete();

        // Re-sync comma-separated cache on pharmacy model
        $allNetworks = PharmacyInsuranceNetwork::where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)
            ->pluck('network_name')
            ->unique()
            ->implode(',');

        $pharmacy->update(['insurance_networks' => $allNetworks]);

        return ApiResponse::success(
            null,
            'تم حذف شبكة التأمين من قائمة الصيدلية بنجاح.'
        );
    }
}
