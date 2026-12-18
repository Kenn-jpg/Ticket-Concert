<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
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
        } catch (ConnectionException) {
            return back()->withErrors(['email' => 'Layanan pendaftaran sedang tidak bisa dihubungi. Coba lagi sebentar lagi.'])->onlyInput('name', 'email');
        }

        if ($response->failed()) {
            [$field, $message] = match ($response->json('error_code')) {
                'user_already_exists', 'email_exists' => ['email', 'Email ini sudah terdaftar. Silakan masuk.'],
                'email_address_invalid' => ['email', 'Alamat email ini tidak bisa dipakai.'],
                'weak_password' => ['password', 'Password terlalu lemah. Gunakan kombinasi huruf dan angka yang lebih panjang.'],
                'over_email_send_rate_limit' => ['email', 'Terlalu banyak email dikirim. Coba lagi beberapa menit lagi.'],
                default => ['email', 'Pendaftaran gagal. Coba lagi sebentar lagi.'],
            };

            return back()->withErrors([$field => $message])->onlyInput('name', 'email');
        }

        return redirect()->route('register')->with('registered_email', $request->validated('email'));
    }
}
