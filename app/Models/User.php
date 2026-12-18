<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Client\PendingRequest;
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
