<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    /** GET /crm/settings */
    public function edit()
    {
        $user = Auth::user();
        abort_unless($user, 403);

        return view('customer.settings', compact('user'));
    }

    /** PUT /crm/settings/profile */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email'     => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey(), $user->getKeyName()),
            ],
            'phone'     => ['nullable', 'string', 'max:50'],
        ]);

        $user->fill($data)->save();

        return back()->with('profile_success', 'Profile updated.');
    }

    /** PUT /crm/settings/password */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $request->validate([
            'current_password'      => ['required', 'current_password'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Your User model already hashes via setPasswordAttribute mutator
        $user->password = $request->password;
        $user->save();

        return back()->with('password_success', 'Password changed successfully.');
    }
}
