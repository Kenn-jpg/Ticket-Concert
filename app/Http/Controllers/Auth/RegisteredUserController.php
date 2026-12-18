<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Show the sign up page.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Create the account in Supabase Auth, which emails a confirmation link.
     *
     * When the confirmation email cannot be sent, the account is created already
     * confirmed and the user is signed in straight away.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        try {
            $response = User::supabaseAuth()
                ->withQueryParameters(['redirect_to' => route('login', ['confirmed' => 1])])
                ->post('signup', [
                    'email' => $request->validated('email'),
                    'password' => $request->validated('password'),
                    'data' => ['full_name' => $request->validated('name')],
                ]);

            if (User::supabaseCouldNotSendEmail($response)) {
                return $this->registerWithoutConfirmationEmail($request);
            }
        } catch (ConnectionException) {
            return back()->withErrors(['email' => 'Layanan pendaftaran sedang tidak bisa dihubungi. Coba lagi sebentar lagi.'])->onlyInput('name', 'email');
        }

        if ($response->failed()) {
            [$field, $message] = match ($response->json('error_code')) {
                'user_already_exists', 'email_exists' => ['email', 'Email ini sudah terdaftar. Silakan masuk.'],
                'email_address_invalid' => ['email', 'Alamat email ini tidak bisa dipakai.'],
                'weak_password' => ['password', 'Password terlalu lemah. Gunakan kombinasi huruf dan angka yang lebih panjang.'],
                default => ['email', 'Pendaftaran gagal. Coba lagi sebentar lagi.'],
            };

            return back()->withErrors([$field => $message])->onlyInput('name', 'email');
        }

        return redirect()->route('register')->with('registered_email', $request->validated('email'));
    }

    /**
     * Create a confirmed account and sign in, used while the email service is unavailable.
     */
    private function registerWithoutConfirmationEmail(RegisterRequest $request): RedirectResponse
    {
        $supabaseUser = User::createConfirmedInSupabase(
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('password'),
        );

        if ($supabaseUser === null) {
            return back()->withErrors(['email' => 'Pendaftaran gagal. Email ini mungkin sudah terdaftar, coba masuk.'])->onlyInput('name', 'email');
        }

        $user = User::fromSupabase($supabaseUser);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', "Halo, {$user->name}! Layanan email sedang gangguan, jadi akunmu langsung aktif tanpa konfirmasi email.");
    }
}
