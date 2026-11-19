<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Operations;

use App\Actions\Operations\ReFulfillOrderItemAction;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Operations Order Controller
 *
 * 🟩 من وثيقة SRA: جدول واجهات API البند 12 - العمليات (/api/v1/operations/orders/{id}/re-fulfill).
 */
class OperationsOrderController extends Controller
{
    /**
     * Re-fulfill an order item when pharmacy reports stockout.
     */
    public function reFulfill(Request $request, Order $order, ReFulfillOrderItemAction $action): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'string', 'in:reassign_alternative_pharmacy,exclude_item_and_continue,propose_alternative_to_customer'],
            'notes' => ['required', 'string', 'max:1000'],
            'alternative_pharmacy_id' => ['nullable', 'integer', 'exists:pharmacies,id'],
            'target_item_id' => ['nullable', 'integer', 'exists:order_items,id'],
        ]);

        $updatedOrder = $action->execute(
            order: $order,
            operationsStaff: $request->user(),
            decision: $data['decision'],
            notes: $data['notes'],
            alternativePharmacyId: ! empty($data['alternative_pharmacy_id']) ? (int) $data['alternative_pharmacy_id'] : null,
            targetItemId: ! empty($data['target_item_id']) ? (int) $data['target_item_id'] : null,
        );

        return response()->json([
            'message' => 'تمت معالجة إعادة التوفير وتحديث مسار الطلب بنجاح.',
            'order_id' => $updatedOrder->id,
            'status' => $updatedOrder->status->value,
            'total_amount' => (float) $updatedOrder->total_amount,
        ], 200);
    }
}

