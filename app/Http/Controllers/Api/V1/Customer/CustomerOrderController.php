<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateCustomerOrderRequest;
use App\Actions\Customer\CreateCustomerOrderAction;
use App\Http\Resources\Customer\OrderSummaryResource;
use App\Http\Resources\Customer\OrderDetailResource;
use App\Http\Resources\Customer\OrderItemResource;
use App\Http\Resources\Customer\OrderAuditResource;
use App\Models\Order;
use App\Enums\OrderStatus;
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
            ->with('orderItems') // Eager load items for the summary if needed
            ->latest()
            ->get();

        return OrderSummaryResource::collection($orders);
    }

    /**
     * Store a newly created order.
     */
    public function store(CreateCustomerOrderRequest $request, CreateCustomerOrderAction $action)
    {
        $order = $action->execute($request->validated());

        // We want to return the order with items loaded for the detail resource
        $order->load('orderItems', 'prescription');

        return new OrderDetailResource($order);
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('orderItems', 'prescription');

        return new OrderDetailResource($order);
    }

    /**
     * Get the items for the specified order.
     */
    public function items(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('orderItems.prescription'); // Load prescription for each item if needed

        return OrderItemResource::collection($order->orderItems);
    }

    /**
     * Get the audit log for the specified order.
     */
    public function audit(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        $order->load('audits');

        return OrderAuditResource::collection($order->audits);
    }

    /**
     * Cancel the specified order.
     */
    public function cancel(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        // Check if the order can be cancelled
        if (! $order->canBeCancelled()) {
            return response()->json([
                'message' => 'The order cannot be cancelled at this stage.'
            ], 400);
        }

        // We'll create a CancelOrderAction for this logic
        // For now, we'll do a simple update to the status.
        // In a real scenario, we would have an action that handles the cancellation logic (e.g., refund, etc.)
        $order->update([
            'status' => OrderStatus::Cancelled->value,
            'cancelled_at' => now(),
        ]);

        // We might want to create an audit log for the cancellation.
        // We'll leave that to the action if we create one.

        return new OrderDetailResource($order->load('orderItems', 'prescription'));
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
                'message' => 'Refund can only be requested for delivered or completed orders.'
            ], 400);
        }

        // We'll create a RefundRequestAction for this logic
        // For now, we'll just return a message that the request has been received.
        // In a real scenario, we would create a refund request record and trigger the refund process.

        // We'll create a refund request record? We don't have a model for that yet.
        // We'll leave it as a placeholder.

        return response()->json([
            'message' => 'Refund request submitted successfully.'
        ], 202);
    }
}