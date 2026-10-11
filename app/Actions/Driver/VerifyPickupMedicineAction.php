<?php

declare(strict_types=1);

namespace App\Actions\Driver;

use App\Models\DeliveryTaskMedicine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * VerifyPickupMedicineAction
 *
 * Implements the sequential Driver Inspection Wizard (معالج فحص الأدوية المتسلسل)
 * at the pharmacy stop:
 * - Verifies medicine name, concentration, form, and quantity.
 * - Scans/inputs actual expiration date and evaluates against near-expiration policy.
 * - Flags discrepancy or problem with photographic evidence and reason.
 * (Spec Section 13, Points 50-54).
 */
class VerifyPickupMedicineAction
{
    /**
     * Threshold in months below which a medicine is flagged as near-expiry requiring review.
     */
    public const NEAR_EXPIRY_THRESHOLD_MONTHS = 6;

    /**
     * Execute the medicine inspection step.
     *
     * @param array{
     *     quantity_actual: int,
     *     expiration_date: string,
     *     barcode_scanned?: string|null,
     *     problem_reason?: string|null,
     *     problem_image?: UploadedFile|string|null,
     *     driver_notes?: string|null
     * } $data
     */
    public function execute(DeliveryTaskMedicine $taskMedicine, array $data): DeliveryTaskMedicine
    {
        return DB::transaction(function () use ($taskMedicine, $data) {
            $expiryDate = Carbon::parse($data['expiration_date']);
            $today = Carbon::today('Asia/Aden');

            // Evaluate Near-Expiration Policy using dynamic settings (Spec Section 13, Points 51-52)
            $thresholdDays = (int) \App\Models\SystemSetting::get('near_expiry_threshold_days', 180);
            $diffDays = (int) $today->diffInDays($expiryDate, false);

            $expiryStatus = 'valid';
            if ($diffDays < 0 || $expiryDate->isPast()) {
                $expiryStatus = 'expired_rejected';
            } elseif ($diffDays < $thresholdDays) {
                $expiryStatus = 'near_expiry_review';
            }

            // Handle problem image upload if provided
            $problemImagePath = null;
            if (! empty($data['problem_image'])) {
                if ($data['problem_image'] instanceof UploadedFile) {
                    $problemImagePath = $data['problem_image']->store('inspection_problems', 'public');
                } elseif (is_string($data['problem_image'])) {
                    $problemImagePath = $data['problem_image'];
                }
            }

            $problemReason = $data['problem_reason'] ?? null;
            if ($expiryStatus === 'expired_rejected' && empty($problemReason)) {
                $problemReason = 'expired';
            }

            $isVerified = ($expiryStatus === 'valid' && empty($problemReason) && (int) $data['quantity_actual'] >= (int) $taskMedicine->quantity_expected);

            $taskMedicine->update([
                'quantity_actual' => (int) $data['quantity_actual'],
                'expiration_date' => $expiryDate->toDateString(),
                'expiry_status' => $expiryStatus,
                'barcode_scanned' => $data['barcode_scanned'] ?? null,
                'problem_reason' => $problemReason,
                'problem_image' => $problemImagePath ?? $taskMedicine->problem_image,
                'driver_notes' => $data['driver_notes'] ?? null,
                'is_verified' => $isVerified,
                'verified_at' => now(),
            ]);

            return $taskMedicine->fresh();
        });
    }
}
