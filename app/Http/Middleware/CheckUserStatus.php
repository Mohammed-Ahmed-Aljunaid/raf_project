<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check user status and block access for suspended/inactive users.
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
        // Check if user is authenticated
        if ($request->user() instanceof User) {
            $user = $request->user();

            // Check if user is suspended or inactive (pending)
            if ($user->isSuspended() || $user->status === UserStatus::Pending) {
                // Return 403 Forbidden for suspended/inactive users
                return response()->json([
                    'message' => 'الحساب موقوف أو غير مفعل. يرجى التواصل مع الدعم.',
                ], 403);
            }
        }

        return $next($request);
    }
}
