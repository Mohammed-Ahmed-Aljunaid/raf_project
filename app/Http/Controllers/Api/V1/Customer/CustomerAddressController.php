<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\CreateCustomerAddressAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateCustomerAddressRequest;
use App\Http\Resources\Customer\AddressResource;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Customer Address Controller.
 */
class CustomerAddressController extends Controller
{
    /**
     * Display a listing of the customer's addresses.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection(
            $request->user()->customerAddresses()->latest()->get()
        );
    }

    /**
     * Store a newly created address.
     */
    public function store(CreateCustomerAddressRequest $request, CreateCustomerAddressAction $action): AddressResource
    {
        $address = $action->execute($request->validated(), $request->user());

        return new AddressResource($address);
    }

    /**
     * Display the specified address.
     */
    public function show(Request $request, CustomerAddress $address): AddressResource
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        return new AddressResource($address);
    }

    /**
     * Update the specified address.
     */
    public function update(CreateCustomerAddressRequest $request, CustomerAddress $address): AddressResource
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $data = $request->validated();

        if (! empty($data['is_default'])) {
            $request->user()->customerAddresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
        }

        $address->update($data);

        return new AddressResource($address);
    }

    /**
     * Remove the specified address.
     */
    public function destroy(Request $request, CustomerAddress $address): JsonResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $address->delete();

        return response()->json(null, 204);
    }

    /**
     * Set the specified address as default.
     */
    public function setDefault(Request $request, CustomerAddress $address): AddressResource
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $request->user()->customerAddresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return new AddressResource($address);
    }
}
