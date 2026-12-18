<?php

namespace Tests\Feature;

use App\Mail\RegistrationEmail;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Http::preventStrayRequests();
    }

    /**
     * Point the application at a fake Supabase project.
     */
    private function configureSupabase(): void
    {
        config([
            'services.supabase.url' => 'https://example.supabase.co',
            'services.supabase.key' => 'public-key',
            'services.supabase.secret_key' => 'secret-key',
        ]);
    }

    /**
     * Get a valid registration payload from the landing page form.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'penyusup@example.com',
            'phone' => '081234567890',
            'ticket' => 'premium',
            'quantity' => 2,
            'payment' => 'qris',
            'agreement' => '1',
        ], $overrides);
    }

    public function test_registration_requires_a_signed_in_user(): void
    {
        $this->post(route('registrations.store'), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_is_stored_as_pending_and_redirects_to_payment_page(): void
    {
        $user = User::factory()->create(['email' => 'budi@example.com']);

        $response = $this->actingAs($user)->post(route('registrations.store'), $this->validPayload([
            'total_price' => 1,
        ]));

        $registration = Registration::sole();

        $response->assertRedirect(URL::signedRoute('registrations.payment.show', $registration));
        $this->assertDatabaseHas('registrations', [
            'user_id' => $user->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'ticket_type' => 'premium',
            'quantity' => 2,
            'payment_method' => 'qris',
            'total_price' => 1500000,
            'status' => Registration::STATUS_PENDING,
            'paid_at' => null,
        ]);
        Mail::assertNothingSent();
    }

    public function test_registration_requires_valid_input(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('registrations.store'), $this->validPayload([
            'phone' => '12345',
            'ticket' => 'backstage',
            'quantity' => Registration::MAX_QUANTITY + 1,
            'payment' => 'cash',
            'agreement' => null,
        ]));

        $response->assertSessionHasErrors(['phone', 'ticket', 'quantity', 'payment', 'agreement']);
        $this->assertDatabaseCount('registrations', 0);
        Mail::assertNothingSent();
    }

    public function test_landing_page_shows_today_date_in_jakarta_time(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2027, 1, 1)->setTime(0, 30));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Jumat, 1 Januari 2027');
    }

    public function test_payment_page_shows_payment_instructions_for_pending_registration(): void
    {
        $registration = Registration::factory()->create([
            'payment_method' => 'bank',
            'total_price' => 750000,
        ]);

        $this->get(URL::signedRoute('registrations.payment.show', $registration))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Nomor Virtual Account')
            ->assertSee($registration->payment_code)
            ->assertSee('Rp750.000')
            ->assertSee('Saya sudah bayar');
    }

    public function test_payment_page_requires_a_valid_signature(): void
    {
        $registration = Registration::factory()->create();

        $this->get(route('registrations.payment.show', $registration))->assertForbidden();
        $this->post(route('registrations.payment.store', $registration))->assertForbidden();

        $this->assertFalse($registration->refresh()->isPaid());
    }

    public function test_paying_marks_registration_as_paid_and_sends_e_ticket(): void
    {
        $registration = Registration::factory()->create(['email' => 'budi@example.com']);

        $this->post(URL::signedRoute('registrations.payment.store', $registration))
            ->assertRedirect(URL::signedRoute('registrations.payment.show', $registration));

        $registration->refresh();

        $this->assertTrue($registration->isPaid());
        $this->assertNotNull($registration->paid_at);
        $this->assertNotNull($registration->ticket_emailed_at);
        Mail::assertSent(RegistrationEmail::class, function (RegistrationEmail $mail) use ($registration): bool {
            return $mail->hasTo('budi@example.com')
                && $mail->registration->is($registration);
        });
    }

    public function test_payment_still_succeeds_when_the_e_ticket_email_cannot_be_sent(): void
    {
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('Purelymail is unavailable'));
        $registration = Registration::factory()->create();

        $this->followingRedirects()
            ->post(URL::signedRoute('registrations.payment.store', $registration))
            ->assertOk()
            ->assertSee('E-ticket belum terkirim ke email');

        $this->assertTrue($registration->refresh()->isPaid());
        $this->assertNull($registration->ticket_emailed_at);
        $this->get(URL::signedRoute('registrations.payment.show', $registration))->assertSee('Halaman ini adalah e-ticket kamu');
    }

    public function test_paying_twice_only_sends_one_e_ticket(): void
    {
        $registration = Registration::factory()->create();
        $paymentUrl = URL::signedRoute('registrations.payment.store', $registration);

        $this->post($paymentUrl);
        $this->post($paymentUrl);

        Mail::assertSentCount(1);
    }

    public function test_payment_page_shows_success_state_after_paying(): void
    {
        $registration = Registration::factory()->create(['name' => 'Budi Santoso']);

        $this->followingRedirects()
            ->post(URL::signedRoute('registrations.payment.store', $registration))
            ->assertOk()
            ->assertSee('Pembayaran diterima')
            ->assertSee('Lunas')
            ->assertSee($registration->code)
            ->assertDontSee('Saya sudah bayar');
    }

    public function test_payment_method_can_be_changed_before_paying(): void
    {
        $registration = Registration::factory()->create(['payment_method' => 'qris']);

        $this->put(URL::signedRoute('registrations.payment-method.update', $registration), ['payment' => 'bank'])
            ->assertRedirect(URL::signedRoute('registrations.payment.show', $registration));

        $this->assertSame('bank', $registration->refresh()->payment_method);
    }

    public function test_payment_method_must_be_valid(): void
    {
        $registration = Registration::factory()->create(['payment_method' => 'qris']);

        $this->put(URL::signedRoute('registrations.payment-method.update', $registration), ['payment' => 'cash'])
            ->assertSessionHasErrors('payment');

        $this->assertSame('qris', $registration->refresh()->payment_method);
    }

    public function test_payment_method_cannot_be_changed_after_paying(): void
    {
        $registration = Registration::factory()->paid()->create(['payment_method' => 'qris']);

        $this->put(URL::signedRoute('registrations.payment-method.update', $registration), ['payment' => 'bank']);

        $this->assertSame('qris', $registration->refresh()->payment_method);
    }

    public function test_changing_payment_method_requires_a_valid_signature(): void
    {
        $registration = Registration::factory()->create(['payment_method' => 'qris']);

        $this->put(route('registrations.payment-method.update', $registration), ['payment' => 'bank'])
            ->assertForbidden();

        $this->assertSame('qris', $registration->refresh()->payment_method);
    }

    public function test_e_ticket_email_shows_order_details(): void
    {
        $registration = Registration::factory()->paid()->create([
            'name' => 'Budi Santoso',
            'ticket_type' => 'vip',
            'quantity' => 2,
            'payment_method' => 'bank',
            'total_price' => 3000000,
        ]);

        $mail = new RegistrationEmail($registration);

        $mail->assertHasSubject("E-ticket Midnight Echoes ({$registration->code})");
        $mail->assertSeeInHtml('Budi Santoso');
        $mail->assertSeeInHtml($registration->code);
        $mail->assertSeeInHtml('VIP');
        $mail->assertSeeInHtml('2 tiket');
        $mail->assertSeeInHtml('Transfer bank');
        $mail->assertSeeInHtml('Rp3.000.000');
        $mail->assertSeeInHtml('Lunas');
        $mail->assertSeeInHtml(URL::signedRoute('registrations.payment.show', $registration));
    }

    public function test_registration_is_rejected_when_not_enough_tickets_are_left_today(): void
    {
        $this->configureSupabase();
        Http::fake([
            'example.supabase.co/rest/v1/ticket_sales*' => Http::response([
                ['quantity' => Registration::DAILY_TICKET_QUOTAS['vip'] - 1],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('registrations.store'), $this->validPayload(['ticket' => 'vip', 'quantity' => 2]))
            ->assertSessionHasErrors(['quantity' => 'Sisa tiket VIP hari ini tinggal 1.']);

        $this->assertDatabaseCount('registrations', 0);
        Http::assertSent(fn (Request $request): bool => $request['ticket_type'] === 'eq.vip'
            && $request['sold_on'] === 'eq.'.now('Asia/Jakarta')->toDateString());
    }

    public function test_paying_records_the_sale_in_supabase_once(): void
    {
        $this->configureSupabase();
        Http::fake(['example.supabase.co/rest/v1/ticket_sales' => Http::response(status: 201)]);
        $registration = Registration::factory()->create(['ticket_type' => 'vip', 'quantity' => 2]);
        $paymentUrl = URL::signedRoute('registrations.payment.store', $registration);

        $this->post($paymentUrl);
        $this->post($paymentUrl);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('apikey', 'secret-key')
            && $request->data() === [
                'ticket_type' => 'vip',
                'quantity' => 2,
                'sold_on' => now('Asia/Jakarta')->toDateString(),
            ]);
    }

    public function test_payment_still_succeeds_when_supabase_is_unreachable(): void
    {
        $this->configureSupabase();
        Http::fake(['*' => Http::response(status: 500)]);
        $registration = Registration::factory()->create();

        $this->post(URL::signedRoute('registrations.payment.store', $registration))
            ->assertRedirect(URL::signedRoute('registrations.payment.show', $registration));

        $this->assertTrue($registration->refresh()->isPaid());
    }

    public function test_landing_page_shows_realtime_ticket_stock_only_when_supabase_is_configured(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Sisa tiket hari ini');

        $this->configureSupabase();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sisa tiket hari ini')
            ->assertSee('public-key')
            ->assertDontSee('secret-key');
    }

    public function test_live_monitor_shows_realtime_ticket_stock_and_event_log(): void
    {
        $this->configureSupabase();

        $this->get(route('live'))
            ->assertOk()
            ->assertSee('Sisa tiket hari ini')
            ->assertSee('Log event Supabase Realtime')
            ->assertSee('public-key')
            ->assertDontSee('secret-key');
    }

    public function test_live_monitor_explains_when_supabase_is_not_configured(): void
    {
        $this->get(route('live'))
            ->assertOk()
            ->assertSee('Supabase belum dikonfigurasi di server ini.')
            ->assertDontSee('Sisa tiket hari ini');
    }

    public function test_payment_page_shows_realtime_ticket_stock_when_supabase_is_configured(): void
    {
        $this->configureSupabase();
        $registration = Registration::factory()->create();

        $this->get(URL::signedRoute('registrations.payment.show', $registration))
            ->assertOk()
            ->assertSee('Sisa tiket hari ini');
    }
}
