<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\CreateOrderFromReaderPrescriptionAction;
use App\Actions\Customer\ReadPrescriptionAnalyzeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReadPrescriptionAnalyzeRequest;
use App\Http\Requests\Customer\ReadPrescriptionConvertToOrderRequest;
use App\Http\Requests\Customer\ReadPrescriptionUploadRequest;
use App\Http\Resources\Customer\PrescriptionReadResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Prescription Reader Controller (standalone service).
 *
 * 🟩 من الوثيقة: القسم الرابع — خدمة "اقرأ لي وصفتي" (البند ١٨).
 * تتيح فحص الوصفة واستخراج الأدوية كخدمة مستقلة مع خيار تحويلها إلى طلب شراء لاحقاً.
 */
class PrescriptionReaderController extends Controller
{
    /**
     * Upload a prescription for reading (without creating an order).
     * Scopes temporary filename by owner user ID to prevent cross-user IDOR.
     */
    public function upload(ReadPrescriptionUploadRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $filename = sprintf('u%d_%s.%s', $request->user()->id, Str::random(32), $ext);
        $filePath = $file->storeAs('temporary/prescriptions', $filename, 'public');

        return response()->json(['file_path' => $filePath]);
    }

    /**
     * Analyze a prescription for the reader service.
     */
    public function analyze(ReadPrescriptionAnalyzeRequest $request, ReadPrescriptionAnalyzeAction $action): PrescriptionReadResource
    {
        $filePath = 'temporary/prescriptions/'.basename($request->input('file_path'));
        $expectedCount = $request->input('expected_count') !== null ? (int) $request->input('expected_count') : null;

        $analysisResults = $action->execute($filePath, $expectedCount);

        // Cache the analysis results for 1 hour (or until conversion)
        Cache::put($filePath, $analysisResults, now()->addHour());

        return new PrescriptionReadResource([
            'file_path' => $filePath,
            'analysis_results' => $analysisResults,
            'status' => 'analyzed',
        ]);
    }

    /**
     * Get the analysis results for a prescription.
     */
    public function results(ReadPrescriptionAnalyzeRequest $request, ?string $id = null): PrescriptionReadResource
    {
        $inputPath = $request->input('file_path') ?: $id;
        $filePath = 'temporary/prescriptions/'.basename((string) $inputPath);
        $analysisResults = Cache::get($filePath);

        if (! $analysisResults) {
            abort(404, 'Analysis results not found.');
        }

        return new PrescriptionReadResource([
            'file_path' => $filePath,
            'analysis_results' => $analysisResults,
            'status' => 'analyzed',
        ]);
    }

    /**
     * Convert prescription reader results to an order.
     */
    public function convertToOrder(
        ReadPrescriptionConvertToOrderRequest $request,
        CreateOrderFromReaderPrescriptionAction $action,
        ?string $id = null
    ): JsonResponse {
        $inputPath = $request->input('file_path') ?: $id;
        $filePath = 'temporary/prescriptions/'.basename((string) $inputPath);
        $order = $action->execute(
            $filePath,
            $request->user(),
            $request->input('address_id') !== null ? (int) $request->input('address_id') : null
        );

        return response()->json([
            'message' => 'Prescription converted to order successfully.',
            'order_id' => $order->id,
        ], 201);
    }
}
