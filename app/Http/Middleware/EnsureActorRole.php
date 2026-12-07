<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use App\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce strict model and RBAC role isolation across Sanctum API groups.
 *
 * Prevents primary-key ID collisions between independent Authenticatable models
 * (e.g., Pharmacy#5 accessing User#5 routes) and restricts sensitive operational groups.
 */
class EnsureActorRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $actor = $request->user();

        if (! $actor) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 401);
        }

        if ($actor instanceof Pharmacy) {
            if (in_array('pharmacy', $allowedRoles, true)) {
                return $next($request);
            }

            return ApiResponse::error('هذا المسار غير متاح لحسابات الصيدليات.', null, 403);
        }

        if ($actor instanceof User) {
            if (in_array('user', $allowedRoles, true)) {
                return $next($request);
            }

            $userRoles = array_values(array_filter(
                $allowedRoles,
                static fn (string $role): bool => $role !== 'pharmacy'
            ));

            if (! empty($userRoles) && $actor->hasAnyRole($userRoles)) {
                return $next($request);
            }

            return ApiResponse::error('ليس لديك الصلاحية اللازمة لتنفيذ هذا الإجراء.', null, 403);
        }

        return ApiResponse::error('نوع الحساب غير مدعوم لهذا المسار.', null, 403);
    }
}

