<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateNotificationPreferencesRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Notification Preference Controller.
 */
class CustomerNotificationPreferenceController extends Controller
{
    /**
     * Get the notification preferences for the authenticated user.
     */
    public function index()
    {
        $user = Auth::user();
        $preferences = $user->notification_preferences ?? [];

        return response()->json(['notification_preferences' => $preferences]);
    }

    /**
     * Update the notification preferences for the authenticated user.
     */
    public function update(UpdateNotificationPreferencesRequest $request)
    {
        $user = Auth::user();
        $user->notification_preferences = $request->validated('notification_preferences');
        $user->save();

        return response()->json(['notification_preferences' => $user->notification_preferences]);
    }
}