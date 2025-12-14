<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login form.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('login');
    }

    /**
     * Handle an incoming email-based authentication request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Validate the email
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Attempt to find the user by email
        $user = \App\Models\User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['The provided email does not match our records.'],
            ]);
        }

        // Log the user in
        Auth::login($user);

        // Redirect to the customer dashboard
        if ($user->role_id === 1) { // Assuming `1` is the customer role ID
            return redirect()->route('customer.dashboard');
        }

        // If the user is not a customer, log them out and show an error
        Auth::logout();

        throw ValidationException::withMessages([
            'email' => ['You are not authorized to access the customer area.'],
        ]);
    }

    /**
     * Destroy the authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        // Logout and invalidate session
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect to home or login page
        return redirect('/');
    }
}
