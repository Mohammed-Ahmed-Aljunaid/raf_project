<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PharmacyStatus;
use App\Enums\UserStatus;
use App\Models\Pharmacy;
use App\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check user/pharmacy/driver status and block access for suspended or deactivated accounts.
 */
class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();

        // 1. فحص المستخدم العام أو الكابتن أو موظف الإدارة
        if ($actor instanceof User) {
            if ($actor->isSuspended()) {
                return ApiResponse::error(
                    'تم تجميد هذا الحساب من قبل إدارة المنصة. يرجى التواصل مع الدعم.',
                    [],
                    403
                );
            }

            // فحص كابتن التوصيل
            if ($actor->deliveryEmployee()->exists()) {
                $employee = $actor->deliveryEmployee;
                if ($employee && ! $employee->is_active) {
                    return ApiResponse::error(
                        'حساب موظف التوصيل غير منشط حالياً من قبل الإدارة.',
                        [],
                        403
                    );
                }
            }
        }

        // 2. فحص الصيدلية
        if ($actor instanceof Pharmacy) {
            if ($actor->status === PharmacyStatus::Suspended) {
                return ApiResponse::error(
                    'تم إيقاف حساب الصيدلية مؤقتاً لمخالفة الشروط. يرجى مراجعة إدارة المنصة.',
                    [],
                    403
                );
            }

            if ($actor->status === PharmacyStatus::Rejected) {
                return ApiResponse::error(
                    'تم رفض اعتماد الصيدلية: ' . ($actor->rejection_reason ?: 'يرجى مراجعة إدارة المنصة.'),
                    [],
                    403
                );
            }
        }

        return $next($request);
    }
}
