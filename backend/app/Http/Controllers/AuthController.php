<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showSignin()
    {
        return view('pages.auth.signin', ['title' => 'Sign In']);
    }

    public function showSignup()
    {
        return view('pages.auth.signup', ['title' => 'Sign Up']);
    }

    // REGISTER (customers only, never admin)
    public function signup(Request $request)
    {
        $validated = $request->validate([
            'fname' => ['required', 'string', 'max:50'],
            'lname' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please accept the Terms and Conditions.',
        ]);

        $user = User::create([
            'name' => $validated['fname'] . ' ' . $validated['lname'],
            'email' => $validated['email'],
            'password' => $validated['password'], // hashed by the model cast
            'is_admin' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('store.home');
    }

    // CUSTOMER LOGIN (admin accounts are not allowed here)
    public function signin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // block admin accounts on the customer login (same message as a wrong password)
        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->isAdmin()) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('store.home'));
    }

    // LOGOUT (admin and customer)
    public function logout(Request $request)
    {
        $wasAdmin = Auth::user()?->isAdmin();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $wasAdmin
            ? redirect()->route('admin.login')
            : redirect()->route('store.home');
    }
}