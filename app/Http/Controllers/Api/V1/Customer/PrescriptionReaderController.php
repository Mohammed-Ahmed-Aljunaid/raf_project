<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReadPrescriptionUploadRequest;
use App\Http\Requests\Customer\ReadPrescriptionAnalyzeRequest;
use App\Http\Requests\Customer\ReadPrescriptionConvertToOrderRequest;
use App\Actions\Customer\ReadPrescriptionUploadAction;
use App\Actions\Customer\ReadPrescriptionAnalyzeAction;
use App\Actions\Customer\CreateOrderFromReaderPrescriptionAction;
use App\Http\Resources\Customer\PrescriptionReadResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Prescription Reader Controller (standalone service).
 */
class PrescriptionReaderController extends Controller
{
    /**
     * Upload a prescription for reading (without creating an order).
     */
    public function upload(ReadPrescriptionUploadRequest $request, ReadPrescriptionUploadAction $action)
    {
        $filePath = $action->execute($request->file('file'));

        return response()->json(['file_path' => $filePath]);
    }

    /**
     * Analyze a prescription for the reader service.
     */
    public function analyze(ReadPrescriptionAnalyzeRequest $request, ReadPrescriptionAnalyzeAction $action)
    {
        $filePath = 'temporary/prescriptions/' . basename($request->input('file_path'));
        $analysisResults = $action->execute($filePath);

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
    public function results(ReadPrescriptionAnalyzeRequest $request)
    {
        $filePath = 'temporary/prescriptions/' . basename($request->input('file_path'));
        $analysisResults = Cache::get($filePath);

        if (!$analysisResults) {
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
    public function convertToOrder(ReadPrescriptionConvertToOrderRequest $request, CreateOrderFromReaderPrescriptionAction $action)
    {
        $filePath = 'temporary/prescriptions/' . basename($request->input('file_path'));
        $order = $action->execute($filePath);

        return response()->json([
            'message' => 'Prescription converted to order successfully.',
            'order_id' => $order->id,
        ], 201);
    }
}