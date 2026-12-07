<?php

declare(strict_types=1);

namespace App\Actions\Driver;

use App\Enums\DeliveryTaskStatus;
use App\Models\DeliveryTaskMedicine;
use App\Models\DeliveryTaskPickup;
use App\Models\OrderAudit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * ReportPickupIssueAction
 *
 * تسجيل مشكلة استلام أثناء فحص السائق للأدوية بالصيدلية (البند 53 و 54 من الوثيقة).
 * السائق لا يغير الدواء بل يرفع البلاغ للنظام والعمليات فوراً.
 */
class ReportPickupIssueAction
{
    /**
     * Execute issue reporting.
     *
     * @param array{
     *     reason: string,
     *     notes?: string|null,
     *     image?: UploadedFile|null,
     *     is_critical?: bool
     * } $data
     */
    public function execute(DeliveryTaskMedicine $taskMedicine, array $data): DeliveryTaskMedicine
    {
        return DB::transaction(function () use ($taskMedicine, $data) {
            $imagePath = null;
            if (isset($data['image'])) {
                if ($data['image'] instanceof UploadedFile) {
                    $imagePath = $data['image']->store('delivery-issues', 'public');
                } elseif (is_string($data['image'])) {
                    $imagePath = $data['image'];
                }
            }

            $reason = $data['reason'];
            $notes = $data['notes'] ?? null;
            $combinedNotes = "مشكلة فحص استلام: [{$reason}] ".($notes ? "- {$notes}" : '');

            // Update medicine item verification details
            $taskMedicine->update([
                'is_verified' => false,
                'verification_notes' => $combinedNotes,
                'problem_reason' => $reason,
                'problem_image' => $imagePath ?? $taskMedicine->problem_image,
                'driver_notes' => $notes ?? $taskMedicine->driver_notes,
            ]);

            $task = $taskMedicine->deliveryTask;

            // Update task status to ProblemReported
            if ($task) {
                $task->update([
                    'status' => DeliveryTaskStatus::ProblemReported,
                ]);

                // Append to pickup stop problem notes if linked
                $orderItem = $taskMedicine->orderItem;
                if ($orderItem && $orderItem->pharmacy_id) {
                    $pickup = DeliveryTaskPickup::where('delivery_task_id', $task->id)
                        ->where('pharmacy_id', $orderItem->pharmacy_id)
                        ->first();

                    if ($pickup) {
                        $existingNotes = $pickup->problem_notes ? $pickup->problem_notes."\n" : '';
                        $pickup->update([
                            'problem_notes' => $existingNotes.$combinedNotes,
                        ]);
                    }
                }

                // Create Order Audit log
                if ($task->order) {
                    OrderAudit::create([
                        'order_id' => $task->order->id,
                        'user_id' => $task->deliveryEmployee?->user_id,
                        'actor_role' => 'driver',
                        'action' => 'driver_pickup_issue_reported',
                        'from_status' => $task->order->status?->value,
                        'to_status' => $task->order->status?->value,
                        'description' => "أبلغ السائق عن مشكلة أثناء فحص الدواء ({$orderItem?->medicine_name}): {$reason}",
                        'changes' => [
                            'task_id' => $task->id,
                            'medicine_item_id' => $taskMedicine->id,
                            'reason' => $reason,
                            'notes' => $notes,
                            'image_path' => $imagePath,
                        ],
                    ]);
                }
            }

            return $taskMedicine->fresh(['orderItem', 'deliveryTask']);
        });
    }
}
