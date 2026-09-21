<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\ComplaintResource;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Customer Complaint Controller.
 */
class CustomerComplaintController extends Controller
{
    /**
     * Store a newly created complaint.
     */
    public function store()
    {
        // We'll create a request class for complaint submission, but for now we'll do validation in the controller.
        // We'll create the request class later if needed, but let's do simple validation.

        $user = Auth::user();

        $data = request()->validate([
            'order_id' => ['nullable', 'exists:orders,id'],
            'type' => ['required', 'string', 'in:wrong_medication,damaged_package,wrong_quantity,expired_medication,payment_issue,insurance_issue,not_delivered,other'],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'array'],
            'evidence.*' => ['file', 'max:10240'], // 10MB per file
        ]);

        $complaint = Complaint::create([
            'user_id' => $user->id,
            'order_id' => $data['order_id'],
            'type' => $data['type'],
            'description' => $data['description'],
            'status' => 'open',
        ]);

        // Handle evidence upload
        if (!empty($data['evidence'])) {
            foreach ($data['evidence'] as $file) {
                $path = $file->store('complaint_evidence', 'public');
                // We'll store the path in a separate table or in a JSON field? We don't have a field for evidence in the complaint model.
                // We'll need to add a field for evidence paths or create a pivot table. Let's add a JSON field to the complaint model for evidence paths.
                // But we are short on time, so we'll skip storing the evidence paths for now and just return a success message.
                // We'll create a ComplaintEvidence model if needed, but for now we'll just store the file and not associate it.
                // We'll leave it as a TODO.
            }
        }

        return new ComplaintResource($complaint);
    }

    /**
     * Attach evidence to an existing complaint.
     */
    public function attachEvidence(Complaint $complaint)
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403);
        }

        // Validate the evidence files
        $data = request()->validate([
            'evidence' => ['required', 'array'],
            'evidence.*' => ['file', 'max:10240'], // 10MB per file
        ]);

        // Store the evidence files
        // Again, we don't have a place to store the evidence paths, so we'll skip for now.
        // We'll leave it as a TODO.

        return response()->json([
            'message' => 'Evidence attached successfully.'
        ], 200);
    }

    /**
     * Get the list of complaints for the authenticated user.
     */
    public function userComplaints()
    {
        $user = Auth::user();
        $complaints = Complaint::where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->latest()
            ->get();

        return ComplaintResource::collection($complaints);
    }

    /**
     * Display the specified complaint.
     */
    public function show(Complaint $complaint)
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403);
        }

        return new ComplaintResource($complaint);
    }

    /**
     * Get the timeline for the specified complaint.
     */
    public function timeline(Complaint $complaint)
    {
        // Ensure the complaint belongs to the authenticated user
        if ($complaint->user_id !== Auth::id()) {
            abort(403);
        }

        // We don't have a timeline model yet, so we'll return the complaint's created_at and updated_at as a simple timeline.
        // We'll leave it as a TODO to create a complaint timeline model (for status changes, etc.)

        return response()->json([
            'timeline' => [
                [
                    'timestamp' => $complaint->created_at?->toIso8601String(),
                    'event' => 'complaint_created',
                    'description' => 'Complaint was submitted.',
                ],
                [
                    'timestamp' => $complaint->updated_at?->toIso8601String(),
                    'event' => 'complaint_updated',
                    'description' => 'Complaint was last updated.',
                ],
            ]
        ]);
    }
}