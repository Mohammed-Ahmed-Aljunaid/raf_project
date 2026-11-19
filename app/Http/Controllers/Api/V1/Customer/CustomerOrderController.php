<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\CancelOrderAction;
use App\Actions\Customer\CreateCustomerOrderAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CancelOrderRequest;
use App\Http\Requests\Customer\CreateCustomerOrderRequest;
use App\Http\Resources\Customer\OrderAuditResource;
use App\Http\Resources\Customer\OrderDetailResource;
use App\Http\Resources\Customer\OrderItemResource;
use App\Http\Resources\Customer\OrderSummaryResource;
use App\Models\Order;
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
                400
            );
        }

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => 'refund_requested',
        ], 'تم تقديم طلب الاسترداد بنجاح وسيتم مراجعته من قبل فريق الدعم.', 202);
    }
}
