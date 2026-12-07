<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerComplaintRequest;
use App\Http\Resources\Customer\ComplaintResource;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Complaint Controller.
 *
 * 🟩 من وثيقة SRA: القسم الرابع عشر — الشكاوى والنزاعات (البنود ٦٢ إلى ٦٧).
 */
class CustomerComplaintController extends Controller
{
    /**
     * Store a newly created complaint with strict validation and IDOR protection.
     */
    public function store(StoreCustomerComplaintRequest $request): ComplaintResource
    {
        $user = $request->user() ?? Auth::user();
        $data = $request->validated();

        $evidencePaths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $evidencePaths[] = $file->store('complaint_evidence', 'public');
            }
        }

        $typeValue = $data['type'] instanceof ComplaintType ? $data['type'] : ComplaintType::from($data['type']);

        $complaint = Complaint::create([
            'user_id' => $user->id,
            'order_id' => $data['order_id'] ?? null,
            'type' => $typeValue,
            'description' => $data['description'],
            'evidence_files' => ! empty($evidencePaths) ? $evidencePaths : null,
            'status' => ComplaintStatus::Open,
        ]);

        return new ComplaintResource($complaint);
    }

    /**
     * Attach evidence to an existing complaint.
     */
    public function attachEvidence(Request $request, Complaint $complaint): JsonResponse
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403, 'غير مصرح لك بإرفاق أدلة لهذه الشكوى.');
        }

        // Validate the evidence files
        $data = $request->validate([
            'evidence' => ['required', 'array', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:10240'], // 10MB per file
        ]);

        $evidencePaths = $complaint->evidence_files ?? [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $evidencePaths[] = $file->store('complaint_evidence', 'public');
            }
        }

        $complaint->update(['evidence_files' => $evidencePaths]);

        return response()->json([
            'message' => 'تم إرفاق الأدلة الإضافية بنجاح.',
            'evidence_files' => $evidencePaths,
        ], 200);
    }

    /**
     * Get the list of complaints for the authenticated user.
     */
    public function userComplaints(Request $request): AnonymousResourceCollection
    {
        $user = $request->user() ?? Auth::user();
        $complaints = Complaint::query()
            ->with(['order:id,order_number', 'resolver:id,name'])
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->latest()
            ->get();

        return ComplaintResource::collection($complaints);
    }

    /**
     * Display the specified complaint.
     */
    public function show(Complaint $complaint): ComplaintResource
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403, 'غير مصرح لك بالاطلاع على هذه الشكوى.');
        }

        $complaint->loadMissing(['order:id,order_number', 'resolver:id,name']);

        return new ComplaintResource($complaint);
    }

    /**
     * Get the timeline for the specified complaint.
     */
    public function timeline(Complaint $complaint): JsonResponse
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403, 'غير مصرح لك بالاطلاع على مسار هذه الشكوى.');
        }

        $timeline = [
            [
                'timestamp' => $complaint->created_at?->toIso8601String(),
                'event' => 'complaint_created',
                'description' => 'تم استلام تذكرة الشكوى وفتح البلاغ في النظام.',
            ],
        ];

        if ($complaint->status === ComplaintStatus::InProgress) {
            $timeline[] = [
                'timestamp' => $complaint->updated_at?->toIso8601String(),
                'event' => 'investigation_in_progress',
                'description' => 'الشكوى قيد التحقيق والمراجعة الفنية للأدلة من فريق الدعم.',
            ];
        }

        if ($complaint->status === ComplaintStatus::Resolved) {
            $refundText = $complaint->refund_amount ? " مع اعتماد تعويض بمبلغ {$complaint->refund_amount} ر.ي بالمحفظة." : '';
            $timeline[] = [
                'timestamp' => ($complaint->resolved_at ?? $complaint->updated_at)?->toIso8601String(),
                'event' => 'complaint_resolved',
                'description' => "تم اتخاذ قرار فض النزاع: {$complaint->resolution}.".$refundText,
            ];
        }

        if ($complaint->status === ComplaintStatus::Closed) {
            if ($complaint->resolved_at) {
                $timeline[] = [
                    'timestamp' => $complaint->resolved_at->toIso8601String(),
                    'event' => 'complaint_resolved',
                    'description' => "تم حل الشكوى بقرار: {$complaint->resolution}.",
                ];
            }
            $timeline[] = [
                'timestamp' => $complaint->updated_at?->toIso8601String(),
                'event' => 'complaint_closed',
                'description' => 'تم إغلاق التذكرة وأرشفتها بنجاح.',
            ];
        }

        return response()->json([
            'timeline' => $timeline,
        ]);
    }
}
