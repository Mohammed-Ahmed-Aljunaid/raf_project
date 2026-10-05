<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Driver\CompletePharmacyPickupAction;
use App\Actions\Driver\ConfirmDeliveryToCustomerAction;
use App\Actions\Driver\ReportPickupIssueAction;
use App\Actions\Driver\VerifyPickupMedicineAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignDeliveryTaskRequest;
use App\Http\Requests\Driver\CompletePickupRequest;
use App\Http\Requests\Driver\ConfirmDeliveryRequest;
use App\Http\Requests\Driver\ReportPickupIssueRequest;
use App\Http\Requests\Driver\VerifyPickupMedicineRequest;
use App\Http\Resources\DeliveryTaskResource;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskMedicine;
use App\Models\DeliveryTaskPickup;
use App\Services\TaskExecutionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * DeliveryTaskController
 *
 * Handles delivery task lifecycles, multi-pharmacy pickup stops, inspection wizard,
 * and OTP-verified final handover (Spec Section 13).
 */
class DeliveryTaskController extends Controller
{
    public function __construct(
        protected TaskExecutionService $taskExecutionService
    ) {}

    /**
     * Get tasks assigned to the authenticated delivery employee.
     *
     * GET /api/v1/delivery-tasks/assigned
     */
    public function assigned(Request $request): JsonResponse
    {
        $user = $request->user();

        $employee = DeliveryEmployee::where('user_id', $user->id)->first();
        if (! $employee) {
            return ApiResponse::error('حساب الموظف غير مسجل كسائق توصيل.', null, 403);
        }

        $tasks = DeliveryTask::with(['order', 'pickups.pharmacy', 'taskMedicines'])
            ->where('delivery_employee_id', $employee->id)
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return ApiResponse::success($tasks, 'تم جلب مهام التوصيل المسندة بنجاح.');
    }

    /**
     * Assign a delivery task to an employee (Dispatcher / Operations).
     *
     * POST /api/v1/delivery-tasks
     */
    public function store(AssignDeliveryTaskRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $deliveryTask = $this->taskExecutionService->assignTask(
            (int) $validated['order_id'],
            (int) $validated['delivery_employee_id']
        );

        $this->taskExecutionService->initializeTaskMedicines($deliveryTask->id);

        return ApiResponse::success(
            new DeliveryTaskResource($deliveryTask->load(['order', 'taskMedicines', 'pickups'])),
            'تم إسناد مهمة التوصيل للسائق بنجاح.',
            201
        );
    }

    /**
     * Display the specified delivery task.
     *
     * GET /api/v1/delivery-tasks/{id}
     */
    public function show(int $id): JsonResponse
    {
        $deliveryTask = DeliveryTask::with([
            'order.customer',
            'deliveryEmployee.user',
            'pickups.pharmacy',
            'taskMedicines',
        ])->findOrFail($id);

        return ApiResponse::success(
            new DeliveryTaskResource($deliveryTask),
            'تم جلب تفاصيل مهمة التوصيل بنجاح.'
        );
    }

    /**
     * Driver Inspection Wizard: Verify individual medicine item at pharmacy.
     *
     * POST /api/v1/delivery-tasks/medicines/{medicineId}/verify
     */
    public function verifyMedicineItem(
        VerifyPickupMedicineRequest $request,
        int $medicineId,
        VerifyPickupMedicineAction $action
    ): JsonResponse {
        $taskMedicine = DeliveryTaskMedicine::findOrFail($medicineId);

        $updated = $action->execute($taskMedicine, $request->validated());

        return ApiResponse::success(
            $updated,
            'تم فحص الدواء وتحديث حالة المطابقة والصلاحية بنجاح.'
        );
    }

    /**
     * Complete a specific pharmacy pickup stop with mutual confirmation.
     *
     * POST /api/v1/delivery-tasks/pickups/{pickupId}/complete
     */
    public function completePickupStop(
        CompletePickupRequest $request,
        int $pickupId,
        CompletePharmacyPickupAction $action
    ): JsonResponse {
        $pickup = DeliveryTaskPickup::findOrFail($pickupId);

        $completedPickup = $action->execute($pickup, $request->input('handover_code'));

        return ApiResponse::success(
            $completedPickup,
            'تم إتمام استلام الأدوية من الصيدلية وانتقالها لعهدة السائق بنجاح.'
        );
    }

    /**
     * Confirm delivery to customer using OTP.
     *
     * POST /api/v1/delivery-tasks/{id}/confirm-delivery
     */
    public function confirmDelivery(
        ConfirmDeliveryRequest $request,
        int $id,
        ConfirmDeliveryToCustomerAction $action
    ): JsonResponse {
        $task = DeliveryTask::findOrFail($id);

        $order = $action->execute($task, $request->input('otp'));

        return ApiResponse::success(
            $order,
            'تم التحقق من الرمز وتسليم الطلب للعميل بنجاح.'
        );
    }

    /**
     * Driver Inspection Exception: Report problem during medicine verification at pharmacy (Spec Section 13, Point 53).
     *
     * POST /api/v1/delivery-tasks/medicines/{medicineId}/report-issue
     */
    public function reportPickupIssue(
        ReportPickupIssueRequest $request,
        int $medicineId,
        ReportPickupIssueAction $action
    ): JsonResponse {
        $taskMedicine = DeliveryTaskMedicine::findOrFail($medicineId);

        $updated = $action->execute($taskMedicine, $request->validated());

        return ApiResponse::success(
            $updated,
            'تم تسجيل بلاغ المشكلة بنجاح وإشعار غرفة العمليات للمتابعة.'
        );
    }
}
