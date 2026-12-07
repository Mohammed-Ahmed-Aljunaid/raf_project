<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensure the authenticated pharmacy is officially approved by platform admins or pharmacy approvers.
 */
class EnsurePharmacyIsApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pharmacy = $request->user();

        if (! $pharmacy instanceof Pharmacy) {
            return ApiResponse::error(
                'هذا المسار مخصص لحسابات الصيدليات فقط.',
                [],
                403
            );
        }

        if ($pharmacy->status !== PharmacyStatus::Approved) {
            return ApiResponse::error(
                'حساب الصيدلية قيد المراجعة والتدقيق الإداري. لا يمكنك استقبال الطلبات أو تقديم عروض الأسعار حتى يتم اعتماد وترخيص صيدليتك من قبل الإدارة.',
                [
                    'verification_status' => $pharmacy->status instanceof PharmacyStatus ? $pharmacy->status->value : (string) $pharmacy->status,
                ],
                403
            );
        }

        return $next($request);
    }
}

