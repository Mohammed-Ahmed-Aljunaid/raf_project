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
     * Relations loaded to expose pharmacy replies and linked order progress cleanly without N+1 queries.
     *
     * @return array<string, \Closure>
     */
    private function prescriptionRelations(): array
    {
        $orderLoader = fn ($q) => $q->with([
            'pharmacyOffers' => fn ($oq) => $oq->with(['pharmacy', 'items.medicine'])->latest(),
            'orderItems',
        ])->latest();

        return [
            'orders' => $orderLoader,
            'directOrders' => $orderLoader,
        ];
    }

    /**
     * Display a listing of the customer's prescriptions.
     */
    public function index(Request $request)
    {
        $prescriptions = $request->user()->prescriptions()
            ->with($this->prescriptionRelations())
            ->latest()
            ->get();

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

        // 1. Resolve customer address strictly from existing owned addresses (no fake coordinates/columns)
        $addressId = $request->validated('address_id');
        $address = $addressId
            ? $user->customerAddresses()->find($addressId)
            : ($user->customerAddresses()->where('is_default', true)->first()
                ?? $user->customerAddresses()->latest()->first());

        // 2. Create pending order to broadcast prescription to nearby pharmacies when address exists
        $order = null;
        if ($address) {
            $notes = $request->input('notes') ?? 'طلب استعلام وقراءة روشتة طبية وتحديد أدويتها من الصيدليات المجاورة';
            $insuranceId = $request->boolean('is_insurance') ? $request->input('insurance_id') : null;

            $order = $orderAction->execute([
                'address_id' => $address->id,
                'prescription_id' => $prescription->id,
                'customer_notes' => $notes,
                'insurance_id' => $insuranceId,
                'items' => [],
            ], $user);

            $order->prescriptions()->syncWithoutDetaching([$prescription->id]);
        }

        $resource = new PrescriptionResource($prescription->fresh());

        return $resource->additional([
            'order_id' => $order?->id,
            'order_number' => $order?->order_number,
            'message' => $order
                ? 'تم إرسال الروشتة إلى الصيدليات المعتمدة في منطقتك بنجاح، وبانتظار عروض الأسعار والتسعير.'
                : 'تم رفع وحفظ الوصفة الطبية بنجاح. يرجى إضافة عنوان توصيل لإرسالها إلى الصيدليات.',
        ])->response()->setStatusCode(201);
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

        $prescription->loadMissing($this->prescriptionRelations());

        return new PrescriptionResource($prescription);
    }
}
