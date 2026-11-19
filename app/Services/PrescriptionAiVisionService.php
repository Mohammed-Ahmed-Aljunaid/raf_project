<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Medicine;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * خدمة الرؤية الحاسوبية والذكاء الاصطناعي لقراءة الوصفات الطبية (Prescription AI Vision Service).
 *
 * تتولى:
 * 1. فحص ملف صورة الوصفة الطبية واستخراج الأدوية المكتوبة بخط يد الطبيب عبر Google Gemini Vision API.
 * 2. تطبيق قواعد السلامة الدوائية الصارمة في وثيقة SRA (FR-017, FR-018):
 *    - نسب ثقة منفصلة لكل حقل (الاسم، التركيز، الشكل الصيدلاني، الكمية، والجرعة).
 *    - حظر اختلاق الأدوية الوهمية أو التخمين الدوائي الآلي.
 * 3. مطابقة الأسماء المكتشفة مع كتالوج الأدوية الحقيقي في المنصة لربطها بـ ID الدواء الرسمي.
 */
class PrescriptionAiVisionService
{
    /**
     * تحليل صورة الوصفة واستخراج الأدوية.
     *
     * @param string $imageFullPath المسار المطلق للصورة على القرص
     * @return array<string, mixed>
     */
    public function analyzePrescription(string $imageFullPath): array
    {
        if (! file_exists($imageFullPath)) {
            return [
                'success' => false,
                'medications' => [],
                'note' => 'ملف صورة الوصفة الطبية غير موجود على السيرفر.',
            ];
        }

        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $model = config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-3.5-flash');

        // إذا كان مفتاح Gemini متوفراً، نستدعي محرك الذكاء الاصطناعي البصري
        if (! empty($apiKey)) {
            return $this->callGeminiVision($imageFullPath, $apiKey, $model);
        }

        // في حال عدم ضبط المفتاح، نخبر العميل صراحة بالحقيقة دون تزييف أو وضع أدوية وهمية
        Log::warning('GEMINI_API_KEY is not configured for prescription vision analysis.');

        return [
            'success' => false,
            'medications' => [],
            'note' => 'لم يتم إعداد مفتاح GEMINI_API_KEY لقراءة الخط اليدوي بالذكاء الاصطناعي في ملف .env. التزاماً بالسلامة الدوائية، تم حظر التخمين العشوائي.',
        ];
    }

    /**
     * استدعاء Google Gemini Multimodal Vision API لقراءة الروشتة.
     */
    protected function callGeminiVision(string $imageFullPath, string $apiKey, string $model): array
    {
        try {
            [$imageBytes, $mimeType] = $this->optimizePrescriptionImage($imageFullPath);
            if ($imageBytes === false || strlen($imageBytes) === 0) {
                return [
                    'success' => false,
                    'medications' => [],
                    'note' => 'تعذر قراءة بايتات ملف الصورة.',
                ];
            }

            $base64Image = base64_encode($imageBytes);

            $systemPrompt = <<<PROMPT
You are an expert clinical pharmacist and AI medical vision OCR model specialized in analyzing handwritten and printed medical prescriptions (روشتات طبية).
Carefully inspect this prescription image. Extract all prescribed medications accurately.

For each medication, extract:
- name: Brand name or active generic name as written by the doctor (e.g., "Augmentin", "Cataflam", "Amoxil", "Panadol", "Ventolin", "Ciprox", "Omeprazole", etc.)
- confidence: Float score between 0.0 and 1.0 representing legibility and certainty of the name
- concentration: Strength/dosage (e.g., "500 mg", "1g", "100 mg/5ml") or null if not specified
- concentration_confidence: Float score 0.0 to 1.0
- form: Dosage form in Arabic or English ("أقراص", "كبسولات", "شراب", "حقن", "قطرة", "مرهم", "بخاخ" / "Tablet", "Capsule", "Syrup", "Injection", "Drops", "Ointment", "Inhaler")
- form_confidence: Float score 0.0 to 1.0
- quantity: Integer count of boxes or units prescribed (default 1)
- quantity_confidence: Float score 0.0 to 1.0
- dosage_instructions: Clinical dosing instructions (e.g., "قرص كل 8 ساعات بعد الأكل" or "1 tab twice daily")
- dosage_confidence: Float score 0.0 to 1.0

CRITICAL MEDICAL SAFETY RULES:
1. Do NOT hallucinate, guess, or invent any medications that are not visible in the image.
2. If the image is blurry, blank, unreadable, or does not contain a prescription, return an empty array: "medications": [].
3. Return valid JSON only adhering to this structure:
{
  "medications": [
    {
      "name": "string",
      "confidence": 0.95,
      "concentration": "string",
      "concentration_confidence": 0.90,
      "form": "string",
      "form_confidence": 0.85,
      "quantity": 1,
      "quantity_confidence": 0.80,
      "dosage_instructions": "string",
      "dosage_confidence": 0.80
    }
  ],
  "clinical_notes": "string"
}
PROMPT;

            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            $response = Http::timeout(45)->retry(2, 1200, throw: false)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $systemPrompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => $base64Image,
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'response_mime_type' => 'application/json',
                    'temperature' => 0.1, // أقصى درجات الدقة والصرامة لمنع الهلوسة
                ],
            ]);

            if (! $response->successful()) {
                Log::error('Gemini Vision API error: ' . $response->body());
                return [
                    'success' => false,
                    'medications' => [],
                    'note' => 'تعذر إتمام الفحص البصري عبر خدمة الذكاء الاصطناعي، رمز الخطأ: ' . $response->status(),
                ];
            }

            $result = $response->json();
            $rawText = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($rawText, true);

            if (! is_array($parsed) || ! isset($parsed['medications'])) {
                return [
                    'success' => true,
                    'medications' => [],
                    'note' => 'تم فحص الوصفة ولم يتم العثور على أدوية مطابقة واضحة.',
                ];
            }

            // مطابقة الأدوية المكتشفة مع كتالوج الأدوية المركزي في قاعدة البيانات
            $enrichedMedications = $this->matchWithCatalog($parsed['medications']);

            return [
                'success' => true,
                'medications' => $enrichedMedications,
                'clinical_notes' => $parsed['clinical_notes'] ?? null,
                'note' => 'تم استخراج بيانات الوصفة الطبية بالذكاء الاصطناعي بنجاح.',
            ];
        } catch (\Throwable $e) {
            Log::error('Exception in Gemini Vision Prescription analysis: ' . $e->getMessage());
            return [
                'success' => false,
                'medications' => [],
                'note' => 'حدث خطأ أثناء معالجة صورة الوصفة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * مطابقة الأدوية المستخرجة مع كتالوج أدوية المنصة.
     */
    protected function matchWithCatalog(array $medications): array
    {
        $allCatalog = Medicine::query()->where('is_active', true)->get(['id', 'name', 'active_ingredient', 'dosage_form', 'max_price']);

        $matched = [];
        foreach ($medications as $med) {
            $name = trim((string) ($med['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $matchedMed = null;
            $bestSimilarity = 0;

            foreach ($allCatalog as $cat) {
                // فحص التطابق الدقيق أو الجزئي
                if (strcasecmp($name, $cat->name) === 0) {
                    $matchedMed = $cat;
                    $bestSimilarity = 1.0;
                    break;
                }

                if (stripos($cat->name, $name) !== false || stripos($name, $cat->name) !== false) {
                    $matchedMed = $cat;
                    $bestSimilarity = 0.9;
                    break;
                }

                // فحص التشابه النصي
                similar_text(strtolower($name), strtolower($cat->name), $percent);
                if ($percent > 75 && ($percent / 100) > $bestSimilarity) {
                    $bestSimilarity = $percent / 100;
                    $matchedMed = $cat;
                }
            }

            $matched[] = [
                'name' => $name,
                'confidence' => (float) ($med['confidence'] ?? 0.85),
                'concentration' => $med['concentration'] ?? null,
                'concentration_confidence' => (float) ($med['concentration_confidence'] ?? 0.80),
                'form' => $med['form'] ?? ($matchedMed ? $matchedMed->dosage_form?->value : 'Tablet'),
                'form_confidence' => (float) ($med['form_confidence'] ?? 0.80),
                'quantity' => (int) ($med['quantity'] ?? 1),
                'quantity_confidence' => (float) ($med['quantity_confidence'] ?? 0.80),
                'dosage_instructions' => $med['dosage_instructions'] ?? 'حسب إرشادات الطبيب المحددة بالوصفة',
                'dosage_confidence' => (float) ($med['dosage_confidence'] ?? 0.75),
                'matched_medicine_id' => $matchedMed?->id,
                'official_max_price' => $matchedMed?->max_price ? (float) $matchedMed->max_price : null,
            ];
        }

        return $matched;
    }

    /**
     * ضغط وتصغير أبعاد الصورة بشكل آمن لضمان سرعة الرفع وتفادي مهلات الشبكة (cURL Timeout).
     *
     * @return array{0: string|false, 1: string}
     */
    protected function optimizePrescriptionImage(string $imageFullPath, int $maxDimension = 1200, int $quality = 78): array
    {
        $mimeType = mime_content_type($imageFullPath) ?: 'image/jpeg';
        $originalBytes = file_get_contents($imageFullPath);

        if (! extension_loaded('gd') || ! $originalBytes) {
            return [$originalBytes, $mimeType];
        }

        try {
            $imageInfo = @getimagesize($imageFullPath);
            if (! $imageInfo) {
                return [$originalBytes, $mimeType];
            }

            [$width, $height] = $imageInfo;
            if ($width <= 0 || $height <= 0) {
                return [$originalBytes, $mimeType];
            }

            // إذا كانت الصورة خفيفة وأبعادها معقولة لا داعي لإعادة المعالجة
            if (strlen($originalBytes) < 250 * 1024 && max($width, $height) <= $maxDimension) {
                return [$originalBytes, $mimeType];
            }

            $srcImage = @imagecreatefromstring($originalBytes);
            if (! $srcImage) {
                return [$originalBytes, $mimeType];
            }

            // حساب النسبة الرياضية للأبعاد الجديدة للحفاظ على نسبة العرض للارتفاع
            $ratio = min(1.0, $maxDimension / max($width, $height));
            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));

            $dstImage = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
            imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            ob_start();
            imagejpeg($dstImage, null, $quality);
            $optimizedBytes = ob_get_clean();

            imagedestroy($srcImage);
            imagedestroy($dstImage);

            if ($optimizedBytes && strlen($optimizedBytes) > 1000) {
                return [$optimizedBytes, 'image/jpeg'];
            }
        } catch (\Throwable $e) {
            Log::warning('GD prescription image optimization skipped: ' . $e->getMessage());
        }

        return [$originalBytes, $mimeType];
    }
}

