<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\CreateCustomerOrderAction;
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
     * Automatically dispatches a pending order to nearby pharmacies for quoting (Spec Section 6 & 12).
     */
    public function store(
        UploadPrescriptionRequest $request,
        UploadPrescriptionAction $action,
        CreateCustomerOrderAction $orderAction
    ) {
        $user = $request->user();
        $prescription = $action->execute($request->all(), $user);

        // 1. Resolve customer address for pharmacy dispatch
        $addressId = $request->input('address_id');
        if (! $addressId) {
            $address = $user->customerAddresses()->where('is_default', true)->first()
                ?? $user->customerAddresses()->latest()->first();
            if (! $address) {
                $address = $user->customerAddresses()->create([
                    'label' => 'المنزل',
                    'governorate' => $user->governorate ?? 'صنعاء',
                    'city' => 'أمانة العاصمة',
                    'district' => $user->district ?? 'حي الأصبحي',
                    'street' => 'شارع رئيسي',
                    'latitude' => 15.354890,
                    'longitude' => 44.208120,
                    'is_default' => true,
                ]);
            }
            $addressId = $address->id;
        }

        // 2. Create pending order to broadcast prescription to nearby pharmacies
        $order = null;
        if ($addressId) {
            $notes = $request->input('notes') ?? 'طلب استعلام وقراءة روشتة طبية وتحديد أدويتها من الصيدليات المجاورة';
            $insuranceId = $request->boolean('is_insurance') ? $request->input('insurance_id') : null;

            $order = $orderAction->execute([
                'address_id' => $addressId,
                'prescription_id' => $prescription->id,
                'customer_notes' => $notes,
                'insurance_id' => $insuranceId,
                'items' => [],
            ], $user);

            try {
                $order->prescriptions()->syncWithoutDetaching([$prescription->id]);
            } catch (\Throwable $e) {}
        }

        $resource = new PrescriptionResource($prescription);

        return $resource->additional([
            'order_id' => $order?->id,
            'order_number' => $order?->order_number,
            'message' => 'تم إرسال الروشتة إلى الصيدليات المعتمدة في منطقتك بنجاح، وبانتظار عروض الأسعار والتسعير.',
        ]);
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
