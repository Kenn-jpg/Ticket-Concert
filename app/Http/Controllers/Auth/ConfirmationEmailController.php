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
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        try {
            $response = User::supabaseAuth()
                ->withQueryParameters(['redirect_to' => route('login', ['confirmed' => 1])])
                ->post('resend', ['type' => 'signup', 'email' => $validated['email']]);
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
