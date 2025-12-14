<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(){
        return view('login');
    }
    
    public function store(Request $request)
    {
        // Validate the email and password
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Attempt login
        if (Auth::attempt($request->only('email', 'password'), $request->filled('remember'))) {
            // Regenerate session on successful login
            $request->session()->regenerate();

            // Check if the logged-in user is a customer
            if (Auth::user()->role_id === 2) { // Assuming `2` is the customer role ID
                // Redirect to the customer dashboard
                return redirect()->route('customer.dashboard');
            }

            // If the user is not a customer, log them out and show an error
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Throw an error saying the user is not authorized
            throw ValidationException::withMessages([
                'email' => ['You are not authorized to access the customer area.'],
            ]);
        }

        // If login failed
        throw ValidationException::withMessages([
            'email' => ['The provided credentials do not match our records.'],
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
