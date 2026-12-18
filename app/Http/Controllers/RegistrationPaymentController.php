<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationEmail;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Throwable;

class RegistrationPaymentController extends Controller
{
    /**
     * Show the simulated payment page of a registration.
     */
    public function show(Registration $registration): View
    {
        return view('payment', [
            'registration' => $registration,
            'eventDate' => $registration->created_at->timezone('Asia/Jakarta')->locale('id'),
        ]);
    }

    /**
     * Mark the registration as paid and send the e-ticket email.
     *
     * The e-ticket is only sent the first time a registration is paid. When the
     * email service is unavailable the payment still counts: the e-ticket stays
     * available on the payment page and in "Tiket saya".
     */
    public function store(Registration $registration): RedirectResponse
    {
        $wasMarkedAsPaid = Registration::query()
            ->whereKey($registration->getKey())
            ->where('status', Registration::STATUS_PENDING)
            ->update([
                'status' => Registration::STATUS_PAID,
                'paid_at' => now(),
            ]) === 1;

        $redirect = redirect(URL::signedRoute('registrations.payment.show', $registration));

        if (! $wasMarkedAsPaid) {
            return $redirect;
        }

        $registration->recordSaleInSupabase();

        try {
            Mail::send(new RegistrationEmail($registration->refresh()));
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->with('status', 'Pembayaran berhasil, tapi e-ticket belum bisa dikirim ke email karena layanan email sedang gangguan. Tiketmu tetap sah: tunjukkan halaman ini atau buka Tiket saya.');
        }

        return $redirect;
    }
}
