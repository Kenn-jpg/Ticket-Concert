<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Sign the user in with their Supabase Auth email and password.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $response = User::supabaseAuth()->post('token?grant_type=password', [
                'email' => $request->validated('email'),
                'password' => $request->validated('password'),
            ]);
        } catch (ConnectionException) {
            return back()->withErrors(['email' => 'Layanan login sedang tidak bisa dihubungi. Coba lagi sebentar lagi.'])->onlyInput('email');
        }

        if ($response->json('error_code') === 'email_not_confirmed') {
            return back()
                ->withErrors(['email' => 'Email ini belum dikonfirmasi. Klik link di email konfirmasi, atau kirim ulang emailnya.'])
                ->with('unconfirmed_email', $request->validated('email'))
                ->onlyInput('email');
        }

        if ($response->failed() || ! is_array($response->json('user'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $user = User::fromSupabase($response->json('user'));

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', "Halo, {$user->name}! Kamu sudah masuk.");
    }

    /**
     * Sign the user out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu sudah keluar.');
    }
}
