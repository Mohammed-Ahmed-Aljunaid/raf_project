<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\UploadPrescriptionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UploadPrescriptionRequest;
use App\Http\Resources\Customer\PrescriptionResource;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Prescription Controller.
 */
class CustomerPrescriptionController extends Controller
{
    /**
     * Display a listing of the customer's prescriptions.
     */
    public function index(Request $request)
    {
        $prescriptions = $request->user()->prescriptions()->latest()->get();

        return PrescriptionResource::collection($prescriptions);
    }

    /**
     * Store a newly created prescription with its uploaded image.
     */
    public function store(UploadPrescriptionRequest $request, UploadPrescriptionAction $action)
    {
        $prescription = $action->execute($request->all(), $request->user());

        return new PrescriptionResource($prescription);
    }

    /**
     * Display the specified prescription.
     */
    public function show(Request $request, Prescription $prescription)
    {
        abort_if(
            $prescription->user_id !== $request->user()->id,
            403,
            'غير مصرح لك بالوصول إلى هذه الوصفة الطبية.'
        );

        return new PrescriptionResource($prescription);
    }
}
