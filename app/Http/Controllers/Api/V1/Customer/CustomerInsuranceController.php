<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ManageInsuranceRequest;
use App\Http\Resources\Customer\InsuranceResource;
use App\Models\Insurance;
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
    public function setActive(Insurance $insurance): InsuranceResource
    {
        // Ensure the insurance belongs to the authenticated user
        if ($insurance->user_id !== Auth::id()) {
            abort(403);
        }

        $insurance->update(['status' => \App\Enums\InsuranceStatus::Active->value]);

        return new InsuranceResource($insurance);
    }
}
