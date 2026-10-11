<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

/**
 * Customer Profile Controller.
 */
class CustomerProfileController extends Controller
{
    /**
     * Display the authenticated user's profile.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update the authenticated user's profile.
     */
    public function update(ProfileRequest $request): UserResource
    {
        $user = $request->user();
        $data = $request->validated();

        // If password is not provided or empty, do not overwrite existing password
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return new UserResource($user);
    }
}
