<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfirmationEmailController extends Controller
{
    /**
     * Send the Supabase sign up confirmation email again.
     *
     * When the email cannot be sent, the account is confirmed directly so the user can sign in.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        try {
            $response = User::supabaseAuth()
                ->withQueryParameters(['redirect_to' => route('login', ['confirmed' => 1])])
                ->post('resend', ['type' => 'signup', 'email' => $validated['email']]);

            if (User::supabaseCouldNotSendEmail($response) && User::confirmInSupabase($validated['email'])) {
                return redirect()->route('login')
                    ->with('status', 'Layanan email sedang gangguan, jadi akunmu langsung kami aktifkan. Silakan masuk.')
                    ->withInput(['email' => $validated['email']]);
            }
        } catch (ConnectionException) {
            $response = null;
        }

        if (! $response?->successful()) {
            return back()
                ->withErrors(['email' => 'Email konfirmasi belum bisa dikirim ulang. Tunggu beberapa menit lalu coba lagi.'])
                ->with('unconfirmed_email', $validated['email'])
                ->with('registered_email', $validated['email']);
        }

        return back()
            ->with('status', "Email konfirmasi sudah dikirim ulang ke {$validated['email']}.")
            ->with('registered_email', $validated['email']);
    }
}
