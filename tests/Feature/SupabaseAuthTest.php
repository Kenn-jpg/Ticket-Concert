<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SupabaseAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'services.supabase.url' => 'https://example.supabase.co',
            'services.supabase.key' => 'public-key',
            'services.supabase.secret_key' => 'secret-key',
        ]);
    }

    public function test_guest_sees_sign_in_prompt_instead_of_purchase_form(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Masuk untuk membeli')
            ->assertDontSee('Lanjut ke pembayaran');
    }

    public function test_signed_in_user_sees_purchase_form_with_account_email(): void
    {
        $user = User::factory()->create(['name' => 'Keane Juan Suryanto', 'email' => 'budi@example.com']);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Keane JS')
            ->assertSee('Lanjut ke pembayaran')
            ->assertSee('budi@example.com')
            ->assertSee('Keluar');
    }

    public function test_user_signs_in_with_supabase_credentials(): void
    {
        Http::fake(['example.supabase.co/auth/v1/token*' => Http::response([
            'access_token' => 'token',
            'user' => [
                'id' => '11111111-1111-1111-1111-111111111111',
                'email' => 'budi@example.com',
                'email_confirmed_at' => '2026-12-18T01:00:00Z',
                'user_metadata' => ['full_name' => 'Budi Santoso'],
            ],
        ])]);

        $this->post(route('login.store'), ['email' => 'budi@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('home'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('11111111-1111-1111-1111-111111111111', $user->supabase_id);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertNull($user->password);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://example.supabase.co/auth/v1/token?grant_type=password'
            && $request->hasHeader('apikey', 'public-key')
            && $request['email'] === 'budi@example.com'
            && $request['password'] === 'rahasia123');
    }

    public function test_signing_in_links_an_existing_local_user_with_the_same_email(): void
    {
        $existing = User::factory()->create(['email' => 'budi@example.com']);
        Http::fake(['example.supabase.co/auth/v1/token*' => Http::response([
            'user' => ['id' => '11111111-1111-1111-1111-111111111111', 'email' => 'budi@example.com'],
        ])]);

        $this->post(route('login.store'), ['email' => 'budi@example.com', 'password' => 'rahasia123']);

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('11111111-1111-1111-1111-111111111111', $existing->refresh()->supabase_id);
    }

    public function test_sign_in_fails_with_wrong_credentials(): void
    {
        Http::fake(['example.supabase.co/auth/v1/token*' => Http::response(['error_code' => 'invalid_credentials'], 400)]);

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => 'budi@example.com', 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_unconfirmed_user_is_offered_a_new_confirmation_email(): void
    {
        Http::fake(['example.supabase.co/auth/v1/token*' => Http::response(['error_code' => 'email_not_confirmed'], 400)]);

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), ['email' => 'budi@example.com', 'password' => 'rahasia123'])
            ->assertSee('Email ini belum dikonfirmasi')
            ->assertSee('Kirim ulang email konfirmasi');

        $this->assertGuest();
    }

    public function test_user_signs_up_and_is_asked_to_confirm_their_email(): void
    {
        Http::fake(['example.supabase.co/auth/v1/signup*' => Http::response(['id' => 'abc', 'email' => 'budi@example.com'])]);

        $this->followingRedirects()
            ->post(route('register.store'), [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertOk()
            ->assertSee('Cek email kamu')
            ->assertSee('budi@example.com');

        $this->assertGuest();
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://example.supabase.co/auth/v1/signup?redirect_to=')
            && str_contains(urldecode($request->url()), route('login', ['confirmed' => 1]))
            && $request['email'] === 'budi@example.com'
            && $request['data'] === ['full_name' => 'Budi Santoso']);
    }

    public function test_user_is_signed_in_without_confirmation_when_the_email_cannot_be_sent(): void
    {
        Http::fake([
            'example.supabase.co/auth/v1/signup*' => Http::response(['error_code' => 'unexpected_failure', 'msg' => 'Error sending confirmation email'], 500),
            'example.supabase.co/auth/v1/admin/users' => Http::response([
                'id' => '11111111-1111-1111-1111-111111111111',
                'email' => 'budi@example.com',
                'email_confirmed_at' => '2026-12-18T01:00:00Z',
                'user_metadata' => ['full_name' => 'Budi Santoso'],
            ]),
        ]);

        $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs(User::sole());
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://example.supabase.co/auth/v1/admin/users'
            && $request->hasHeader('apikey', 'secret-key')
            && $request['email_confirm'] === true
            && $request['password'] === 'rahasia123'
            && $request['user_metadata'] === ['full_name' => 'Budi Santoso']);
    }

    public function test_sign_up_fails_when_neither_email_nor_fallback_works(): void
    {
        Http::fake([
            'example.supabase.co/auth/v1/signup*' => Http::response(['error_code' => 'over_email_send_rate_limit'], 429),
            'example.supabase.co/auth/v1/admin/users' => Http::response(['error_code' => 'email_exists'], 422),
        ]);

        $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sign_up_validates_password_before_calling_supabase(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
        ])->assertSessionHasErrors('password');

        Http::assertNothingSent();
    }

    public function test_sign_up_reports_an_already_registered_email(): void
    {
        Http::fake(['example.supabase.co/auth/v1/signup*' => Http::response(['error_code' => 'user_already_exists'], 422)]);

        $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
    }

    public function test_confirmation_email_can_be_sent_again(): void
    {
        Http::fake(['example.supabase.co/auth/v1/resend*' => Http::response([])]);

        $this->from(route('login'))
            ->post(route('confirmation.resend'), ['email' => 'budi@example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Email konfirmasi sudah dikirim ulang ke budi@example.com.');

        Http::assertSent(fn (Request $request): bool => $request['type'] === 'signup' && $request['email'] === 'budi@example.com');
    }

    public function test_account_is_confirmed_directly_when_the_confirmation_email_cannot_be_resent(): void
    {
        Http::fake([
            'example.supabase.co/auth/v1/resend*' => Http::response(['error_code' => 'unexpected_failure'], 500),
            'example.supabase.co/auth/v1/admin/generate_link' => Http::response(['id' => 'abc-123', 'email' => 'budi@example.com']),
            'example.supabase.co/auth/v1/admin/users/abc-123' => Http::response(['id' => 'abc-123']),
        ]);

        $this->from(route('login'))
            ->post(route('confirmation.resend'), ['email' => 'budi@example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Layanan email sedang gangguan, jadi akunmu langsung kami aktifkan. Silakan masuk.');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request['email_confirm'] === true);
    }

    public function test_user_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionMissing('status');

        $this->assertGuest();
    }

    public function test_my_tickets_lists_only_the_users_own_registrations(): void
    {
        $user = User::factory()->create();
        $own = Registration::factory()->for($user)->paid()->create();
        $other = Registration::factory()->for(User::factory())->create();

        $this->actingAs($user)->get(route('my-tickets'))
            ->assertOk()
            ->assertSee($own->code)
            ->assertSee(URL::signedRoute('registrations.payment.show', $own), false)
            ->assertDontSee($other->code);
    }

    public function test_my_tickets_requires_sign_in(): void
    {
        $this->get(route('my-tickets'))->assertRedirect(route('login'));
    }
}
