<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\CancelOrderAction;
use App\Actions\Customer\CreateCustomerOrderAction;
use App\Actions\Customer\ResendExpiredOrderAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CancelOrderRequest;
use App\Http\Requests\Customer\CreateCustomerOrderRequest;
use App\Http\Resources\Customer\OrderAuditResource;
use App\Http\Resources\Customer\OrderDetailResource;
use App\Http\Resources\Customer\OrderItemResource;
use App\Http\Resources\Customer\OrderSummaryResource;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Order Controller.
 */
class CustomerOrderController extends Controller
{
    /**
     * Display a listing of the customer's orders.
     */
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with(['orderItems', 'pharmacyOffers'])
            ->withCount('pharmacyOffers')
            ->latest()
            ->paginate(15);

        return OrderSummaryResource::collection($orders);
    }

    /**
     * Store a newly created order.
     */
    public function store(CreateCustomerOrderRequest $request, CreateCustomerOrderAction $action): JsonResponse
    {
        $order = $action->execute($request->validated(), $request->user());

        return ApiResponse::success(
            new OrderDetailResource($order->load('orderItems', 'prescription', 'prescriptions')),
            'تم إنشاء طلبك بنجاح وهو الآن بانتظار عروض الأسعار من الصيدليات.',
            201
        );
    }

    /**
     * Display the specified order.
     */
    public function show(Request $request, Order $order)
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بالوصول إلى هذا الطلب.'
        );

        $order->load('orderItems', 'prescription', 'prescriptions');

        return new OrderDetailResource($order);
    }

    /**
     * Get the items for the specified order.
     */
    public function items(Request $request, Order $order)
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بالوصول إلى هذا الطلب.'
        );

        $order->load('orderItems.prescription');

        return OrderItemResource::collection($order->orderItems);
    }

    /**
     * Get the audit log for the specified order.
     */
    public function audit(Request $request, Order $order)
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بالوصول إلى هذا الطلب.'
        );

        $order->load('audits');

        return OrderAuditResource::collection($order->audits);
    }

    /**
     * Cancel the specified order (Spec Section 14).
     */
    public function cancel(CancelOrderRequest $request, Order $order, CancelOrderAction $action): JsonResponse
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بإلغاء هذا الطلب.'
        );

        $result = $action->execute(
            $order,
            $request->user(),
            $request->validated('reason')
        );

        return ApiResponse::success([
            'order' => new OrderDetailResource($result['order']->load('orderItems', 'prescription', 'prescriptions')),
            'operational_fee_deducted' => $result['operational_fee_deducted'],
            'refundable_amount' => $result['refundable_amount'],
        ], $result['message']);
    }

    /**
     * Request a refund for the specified order.
     */
    public function refundRequest(Request $request, Order $order): JsonResponse
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بطلب استرداد لهذا الطلب.'
        );

        $isDeliveredOrCompleted = in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true)
            || in_array($order->status?->value, [OrderStatus::Delivered->value, OrderStatus::Completed->value], true);

        if (! $isDeliveredOrCompleted) {
            return ApiResponse::error(
                'يمكن تقديم طلب الاسترداد فقط للطلبات المستلمة أو المكتملة.',
                null,
                400
            );
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        OrderAudit::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'actor_role' => 'customer',
            'action' => 'refund_requested',
            'from_status' => $order->status?->value,
            'to_status' => $order->status?->value,
            'description' => 'تقدم العميل بطلب استرداد مالي للطلب للمراجعة من فريق الدعم.',
            'changes' => [
                'reason' => $validated['reason'] ?? null,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => 'refund_requested',
        ], 'تم تقديم طلب الاسترداد بنجاح وسيتم مراجعته من قبل فريق الدعم.', 202);
    }

    /**
     * Resend an expired or unconfirmed order as a fresh bidding request.
     */
    public function resendOffers(Request $request, Order $order, ResendExpiredOrderAction $action): JsonResponse
    {
        abort_if(
            $order->customer_id !== $request->user()->id,
            403,
            'غير مصرح لك بإعادة إرسال هذا الطلب.'
        );

        $newOrder = $action->execute($order, $request->user());

        return ApiResponse::success(
            new OrderDetailResource($newOrder),
            'تمت إعادة إرسال الطلب إلى الصيدليات المجاورة بنجاح لاستقبال عروض جديدة.',
            201
        );
    }
}
