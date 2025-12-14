<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login'); // uses the Blade below
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])
            ->where('is_active', 1)
            ->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'Email not found or inactive.',
            ])->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Check if user is a customer (role_id = 1) and redirect accordingly
        if ($user->role_id == 1) {
            return redirect()->route('customer.dashboard');
        }

        // Default redirect for other users (e.g., admin)
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Signed out.');
    }
}
