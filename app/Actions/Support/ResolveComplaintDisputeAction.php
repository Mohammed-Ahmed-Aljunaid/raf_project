<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Actions\Customer\ProcessWalletTransactionAction;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\OrderAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ResolveComplaintDisputeAction
 *
 * معالجة قرار فض النزاع، وتوثيق التدقيق، وتنفيذ الأثر المالي بالمحفظة فورياً وبشكل ذري.
 */
class ResolveComplaintDisputeAction
{
    public function __construct(
        protected ProcessWalletTransactionAction $walletAction
    ) {}

    public function execute(
        Complaint $complaint,
        User $staffUser,
        string $resolution,
        ?float $refundAmount,
        string $notes
    ): Complaint {
        return DB::transaction(function () use ($complaint, $staffUser, $resolution, $refundAmount, $notes) {
            /** @var Complaint $lockedComplaint */
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            $previousStatus = $lockedComplaint->status instanceof ComplaintStatus
                ? $lockedComplaint->status->value
                : (string) $lockedComplaint->status;

            if (! in_array($lockedComplaint->status, [ComplaintStatus::Open, ComplaintStatus::InProgress], true)) {
                throw ValidationException::withMessages([
                    'status' => [
                        $lockedComplaint->status === ComplaintStatus::Closed
                            ? 'لا يمكن تعديل قرار تذكرة نزاع مغلقة ومؤرشفة.'
                            : 'تم فض هذا النزاع وصرف قراره مسبقاً ولا يمكن إعادة تنفيذه.',
                    ],
                ]);
            }

            // تحديث بيانات الشكوى
            $lockedComplaint->update([
                'status' => ComplaintStatus::Resolved,
                'resolution' => $resolution,
                'refund_amount' => ($refundAmount && $refundAmount > 0) ? $refundAmount : null,
                'resolution_notes' => $notes,
                'resolved_by' => $staffUser->id,
                'resolved_at' => now(),
            ]);

            // التنفيذ المالي الفوري إذا تضمن القرار استرداداً أو تعويضاً مالياً
            if ($refundAmount && $refundAmount > 0) {
                $targetUser = $lockedComplaint->user;
                if ($targetUser) {
                    $wallet = $targetUser->wallets()->first() ?? $targetUser->wallets()->create([
                        'provider' => \App\Enums\WalletProvider::Kuraimi,
                        'account_number' => 'WAL-'.$targetUser->id,
                        'balance' => 0.00,
                    ]);

                    $this->walletAction->execute($wallet, [
                        'type' => 'refund',
                        'amount' => $refundAmount,
                        'description' => "تعويض مالي من فض النزاع (شكوى رقم {$lockedComplaint->id}) للطلب: ".($lockedComplaint->order?->order_number ?? 'شكوى عامة'),
                    ]);
                }
            }

            // توثيق القرار في سجل تدقيق الطلب (Audit Trail)
            if ($lockedComplaint->order_id) {
                OrderAudit::query()->create([
                    'order_id' => $lockedComplaint->order_id,
                    'user_id' => $staffUser->id,
                    'actor_role' => 'support',
                    'action' => 'complaint_resolved',
                    'from_status' => $previousStatus,
                    'to_status' => ComplaintStatus::Resolved->value,
                    'description' => "تم فض نزاع الشكوى (رقم {$lockedComplaint->id}) بقرار: {$resolution}".($refundAmount ? " ومبلغ تعويض: {$refundAmount} ر.ي" : ''),
                    'changes' => [
                        'complaint_id' => $lockedComplaint->id,
                        'resolution' => $resolution,
                        'refund_amount' => $refundAmount,
                        'notes' => $notes,
                        'resolved_by' => $staffUser->name,
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            }

            return $lockedComplaint;
        });
    }
}
