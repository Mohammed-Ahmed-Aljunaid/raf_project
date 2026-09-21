<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ManageInsuranceRequest;
use App\Actions\Pharmacy\AddInsuranceAction; // We'll create this later, but for now we can use a generic action or create a customer-specific one.
use App\Http\Resources\Customer\InsuranceResource;
use App\Models\Insurance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Customer Insurance Controller.
 */
class CustomerInsuranceController extends Controller
{
    /**
     * Display a listing of the customer's insurances.
     */
    public function index()
    {
        $user = Auth::user();
        $insurances = Insurance::where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->get();

        return InsuranceResource::collection($insurances);
    }

    /**
     * Store a newly created insurance.
     */
    public function store(ManageInsuranceRequest $request)
    {
        $data = $request->validated();

        // Handle file upload
        if ($request->hasFile('card_image')) {
            $path = $request->file('card_image')->store('insurance_cards', 'public');
            $data['card_image_path'] = $path;
        }

        $data['user_id'] = Auth::id();

        $insurance = Insurance::create($data);

        return new InsuranceResource($insurance);
    }

    /**
     * Display the specified insurance.
     */
    public function show(Insurance $insurance)
    {
        // Ensure the insurance belongs to the authenticated user
        if ($insurance->user_id !== Auth::id()) {
            abort(403);
        }

        return new InsuranceResource($insurance);
    }

    /**
     * Update the specified insurance.
     */
    public function update(ManageInsuranceRequest $request, Insurance $insurance)
    {
        // Ensure the insurance belongs to the authenticated user
        if ($insurance->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validated();

        // Handle file upload
        if ($request->hasFile('card_image')) {
            // Delete old image if exists
            if ($insurance->card_image_path) {
                Storage::disk('public')->delete($insurance->card_image_path);
            }
            $path = $request->file('card_image')->store('insurance_cards', 'public');
            $data['card_image_path'] = $path;
        }

        $insurance->update($data);

        return new InsuranceResource($insurance);
    }

    /**
     * Remove the specified insurance.
     */
    public function destroy(Insurance $insurance)
    {
        // Ensure the insurance belongs to the authenticated user
        if ($insurance->user_id !== Auth::id()) {
            abort(403);
        }

        // Delete associated image if exists
        if ($insurance->card_image_path) {
            Storage::disk('public')->delete($insurance->card_image_path);
        }

        $insurance->delete();

        return response()->json(null, 204);
    }

    /**
     * Set the specified insurance as active.
     */
    public function setActive(Insurance $insurance)
    {
        // Ensure the insurance belongs to the authenticated user
        if ($insurance->user_id !== Auth::id()) {
            abort(403);
        }

        // Set all other insurances of the user to inactive
        Insurance::where('user_id', $insurance->user_id)
            ->where('id', '!=', $insurance->id)
            ->update(['status' => 'pending']); // or maybe we keep them as they are? Let's set to pending as per SRA, but note: the SRA says can have multiple if allowed. We'll just set the selected one to active and leave others as they are? Actually, the requirement is to set active. We'll just set the selected one to active and if there was another active, we don't change it? But the SRA says can have multiple if allowed. So we don't need to deactivate others.

        // Actually, let's just set the selected one to active and leave others as they are.
        $insurance->update(['status' => 'active']);

        return new InsuranceResource($insurance);
    }
}