<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }

    // [], JSON_UNESCAPED_UNICODE هذا السطر بالذات هو الذي يحول ما داخل محتوى الرسالة من رموز إلى اللغة العربية ويظهر الرسالةالمكتوبة بنجاح
    public static function error(
        string $message,
        ?array $errors = null,
        int $status = 400
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }

    public static function validationError(
        array $errors,
        string $message = 'خطأ في التحقق من البيانات.',
        int $status = 422
    ): JsonResponse {
        return self::error($message, $errors, $status);
    }

    public static function notFound(
        string $message = 'العنصر المطلوب غير موجود.',
        ?array $errors = null
    ): JsonResponse {
        return self::error($message, $errors, 404);
    }
}
