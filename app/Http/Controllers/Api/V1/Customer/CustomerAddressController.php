<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateCustomerAddressRequest;
use App\Actions\Customer\CreateCustomerAddressAction;
use App\Http\Resources\Customer\AddressResource;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Address Controller.
 */
class CustomerAddressController extends Controller
{
    /**
     * Display a listing of the customer's addresses.
     */
    public function index()
    {
        $user = Auth::user();
        $addresses = CustomerAddress::where('user_id', $user->id)->get();

        return AddressResource::collection($addresses);
    }

    /**
     * Store a newly created address.
     */
    public function store(CreateCustomerAddressRequest $request, CreateCustomerAddressAction $action)
    {
        $address = $action->execute($request->validated());

        return new AddressResource($address);
    }

    /**
     * Display the specified address.
     */
    public function show(CustomerAddress $address)
    {
        // Ensure the address belongs to the authenticated user
        if ($address->user_id !== Auth::id()) {
            abort(403);
        }

        return new AddressResource($address);
    }

    /**
     * Update the specified address.
     * We'll leave this for now or implement later.
     */
    public function update(CreateCustomerAddressRequest $request, CustomerAddress $address)
    {
        // We don't have an update action yet, so we'll do a simple update for now.
        // In a real scenario, we would create an UpdateCustomerAddressAction.
        $address->update($request->validated());

        return new AddressResource($address);
    }

    /**
     * Remove the specified address.
     */
    public function destroy(CustomerAddress $address)
    {
        // We don't have a delete action yet, so we'll do a simple delete for now.
        // In a real scenario, we would create a DeleteCustomerAddressAction.
        if ($address->user_id !== Auth::id()) {
            abort(403);
        }

        $address->delete();

        return response()->json(null, 204);
    }

    /**
     * Set the specified address as default.
     */
    public function setDefault(CustomerAddress $address)
    {
        // Ensure the address belongs to the authenticated user
        if ($address->user_id !== Auth::id()) {
            abort(403);
        }

        // Unset any existing default address for this user
        CustomerAddress::where('user_id', $address->user_id)
            ->where('is_default', true)
            ->update(['is_default' => false]);

        // Set this address as default
        $address->update(['is_default' => true]);

        return new AddressResource($address);
    }
}