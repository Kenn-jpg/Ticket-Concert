<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Fillable(['supabase_id', 'name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the first name, e.g. "Keane" for "Keane Juan Suryanto".
     *
     * @return Attribute<string, never>
     */
    protected function firstName(): Attribute
    {
        return Attribute::get(fn (): string => Str::before(trim($this->name), ' '));
    }

    /**
     * Get the first name followed by the initials of the other names, e.g. "Keane JS" for "Keane Juan Suryanto".
     *
     * @return Attribute<string, never>
     */
    protected function shortName(): Attribute
    {
        return Attribute::get(function (): string {
            $names = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
            $initials = implode('', array_map(fn (string $name): string => Str::upper(Str::substr($name, 0, 1)), array_slice($names, 1)));

            return trim($names[0].' '.$initials);
        });
    }

    /**
     * Get the ticket registrations made by the user.
     *
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Get an HTTP client for the Supabase Auth API, authenticated with the public key.
     */
    public static function supabaseAuth(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.supabase.url'), '/').'/auth/v1')
            ->withHeaders(['apikey' => config('services.supabase.key')])
            ->acceptJson()
            ->timeout(10);
    }

    /**
     * Get an HTTP client for the Supabase Auth admin API, authenticated with the secret key.
     */
    public static function supabaseAdmin(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.supabase.url'), '/').'/auth/v1/admin')
            ->withHeaders(['apikey' => config('services.supabase.secret_key')])
            ->acceptJson()
            ->timeout(10);
    }

    /**
     * Determine whether a Supabase Auth call failed because its email could not be sent,
     * e.g. the SMTP provider (Purelymail) is down or out of quota, or the send rate limit is hit.
     */
    public static function supabaseCouldNotSendEmail(Response $response): bool
    {
        return $response->serverError() || $response->json('error_code') === 'over_email_send_rate_limit';
    }

    /**
     * Create an already confirmed Supabase user, used when the confirmation email cannot be sent.
     *
     * @return array<string, mixed>|null The Supabase user, or null when it could not be created.
     */
    public static function createConfirmedInSupabase(string $name, string $email, string $password): ?array
    {
        $response = self::supabaseAdmin()->post('users', [
            'email' => $email,
            'password' => $password,
            'email_confirm' => true,
            'user_metadata' => ['full_name' => $name],
        ]);

        return $response->successful() && is_string($response->json('id')) ? $response->json() : null;
    }

    /**
     * Confirm the email of an existing Supabase user without sending an email.
     */
    public static function confirmInSupabase(string $email): bool
    {
        // generate_link only looks the user up and returns its id; it does not send an email.
        $supabaseUserId = self::supabaseAdmin()->post('generate_link', ['type' => 'magiclink', 'email' => $email])->json('id');

        return is_string($supabaseUserId)
            && self::supabaseAdmin()->put("users/{$supabaseUserId}", ['email_confirm' => true])->successful();
    }

    /**
     * Create or update the local copy of a user signed in through Supabase Auth.
     *
     * @param  array{id: string, email: string, email_confirmed_at?: string|null, user_metadata?: array<string, mixed>}  $supabaseUser
     */
    public static function fromSupabase(array $supabaseUser): self
    {
        $user = self::query()
            ->where('supabase_id', $supabaseUser['id'])
            ->orWhere('email', $supabaseUser['email'])
            ->first() ?? new self;

        $user->forceFill([
            'supabase_id' => $supabaseUser['id'],
            'email' => $supabaseUser['email'],
            'name' => $supabaseUser['user_metadata']['full_name'] ?? Str::before($supabaseUser['email'], '@'),
            'email_verified_at' => $supabaseUser['email_confirmed_at'] ?? now(),
        ])->save();

        return $user;
    }
}
