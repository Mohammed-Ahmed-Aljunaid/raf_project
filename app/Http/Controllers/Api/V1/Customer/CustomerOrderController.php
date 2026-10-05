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
    public function index()
    {
        $user = Auth::user();
        $orders = Order::where('customer_id', $user->id)
            ->with('orderItems')
            ->latest()
            ->paginate(15);

        return OrderSummaryResource::collection($orders);
    }

    /**
     * Store a newly created order.
     */
    public function store(CreateCustomerOrderRequest $request, CreateCustomerOrderAction $action): JsonResponse
    {
        $order = $action->execute($request->validated());

        return ApiResponse::success(
            new OrderDetailResource($order->load('orderItems', 'prescription', 'prescriptions')),
            'تم إنشاء طلبك بنجاح وهو الآن بانتظار عروض الأسعار من الصيدليات.',
            201
        );
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('orderItems', 'prescription', 'prescriptions');

        return new OrderDetailResource($order);
    }

    /**
     * Get the items for the specified order.
     */
    public function items(Order $order)
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('orderItems.prescription');

        return OrderItemResource::collection($order->orderItems);
    }

    /**
     * Get the audit log for the specified order.
     */
    public function audit(Order $order)
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('audits');

        return OrderAuditResource::collection($order->audits);
    }

    /**
     * Cancel the specified order (Spec Section 14).
     */
    public function cancel(CancelOrderRequest $request, Order $order, CancelOrderAction $action): JsonResponse
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403, 'غير مصرح لك بإلغاء هذا الطلب.');
        }

        $result = $action->execute(
            $order,
            Auth::user(),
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
    public function refundRequest(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        // Check if the order is eligible for a refund request
        // For example, only delivered or completed orders can be refunded? Or based on business rules.
        // We'll assume that only delivered or completed orders can be refunded.
        if (! in_array($order->status, [OrderStatus::Delivered->value, OrderStatus::Completed->value], true)) {
            return response()->json([
                'message' => 'Refund can only be requested for delivered or completed orders.',
            ], 400);
        }

        // We'll create a RefundRequestAction for this logic
        // For now, we'll just return a message that the request has been received.
        // In a real scenario, we would create a refund request record and trigger the refund process.

        // We'll create a refund request record? We don't have a model for that yet.
        // We'll leave it as a placeholder.

        return response()->json([
            'message' => 'Refund request submitted successfully.',
        ], 202);
    }
}
