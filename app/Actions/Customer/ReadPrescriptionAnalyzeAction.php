<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Services\PrescriptionAiVisionService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * تحليل صورة الوصفة الطبية بالذكاء الاصطناعي (Read Prescription Analyze Action).
 *
 * 🟩 من وثيقة SRA: القسم الثالث (البنود 9، 10، 11) و FR-017 / FR-018:
 * - استخراج بيانات الأدوية بنسب ثقة منفصلة لكل حقل (اسم، تركيز، شكل، كمية، تعليمات).
 * - مقارنة العدد المتوقع بالمكتشف وإظهار تنبيه ذكي دون اختلاق أدوية وهمية.
 * - الاستعانة بمحرك الرؤية الحاسوبية الحقيقي (PrescriptionAiVisionService).
 */
class ReadPrescriptionAnalyzeAction
{
    public function __construct(
        protected PrescriptionAiVisionService $visionService
    ) {}

    /**
     * Execute the action.
     *
     * @return array<string, mixed> The analysis results.
     */
    public function execute(string $filePath, ?int $expectedCount = null): array
    {
        // 1. التحقق من وجود الملف على القرص
        if (! Storage::disk('public')->exists($filePath)) {
            throw ValidationException::withMessages([
                'file_path' => ['ملف الوصفة الطبية غير موجود أو تعذر الوصول إليه.'],
            ]);
        }

        $fullPath = Storage::disk('public')->path($filePath);

        // 2. التحليل البصري الذكي الحقيقي من ملف الصورة الفعلي
        $analysis = $this->visionService->analyzePrescription($fullPath);
        if (! ($analysis['success'] ?? false)) {
            throw ValidationException::withMessages([
                'prescription' => [$analysis['note'] ?? 'تعذر تحليل الوصفة الطبية حالياً عبر الذكاء الاصطناعي، يرجى المحاولة لاحقاً.'],
            ]);
        }

        $medications = $analysis['medications'] ?? [];
        $detectedCount = count($medications);

        // 3. مقارنة العدد المتوقع بالمكتشف (البند 11 و FR-020)
        $mismatchWarning = null;
        if ($expectedCount !== null && $expectedCount !== $detectedCount) {
            if ($detectedCount === 0) {
                $mismatchWarning = "أشرت إلى أن الوصفة قد تحتوي على {$expectedCount} أدوية، ولكن لم نتمكن من تمييز أي دواء بوضوح في الصورة. يرجى التأكد من الإضاءة ووضوح خط الطبيب.";
            } else {
                $mismatchWarning = "تم التعرف على {$detectedCount} أدوية بينما أشرت إلى أن الوصفة قد تحتوي على {$expectedCount} أدوية، قد يكون هناك دواء لم يتم التعرف عليه.";
            }
        }

        return [
            'medications' => $medications,
            'detected_count' => $detectedCount,
            'expected_count' => $expectedCount,
            'mismatch_warning' => $mismatchWarning,
            'clinical_notes' => $analysis['clinical_notes'] ?? null,
            'note' => $analysis['note'] ?? ($detectedCount > 0 ? 'تم استخراج نتائج التحليل البصري الحقيقي بنجاح.' : 'لم يتم العثور على أدوية مؤكدة بالصورة.'),
        ];
    }
}
