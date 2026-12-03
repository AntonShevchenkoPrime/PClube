<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public static function staffRoleFor(string $email): ?string
    {
        $email = strtolower($email);

        return config('pclube.staff')[$email] ?? DB::table('staff_invites')->where('email', $email)->value('role');
    }

    public function staffRole(): ?string
    {
        if (! $this->staff_password_set_at) {
            return null;
        }

        $email = strtolower($this->email);
        $configured = config('pclube.staff')[$email] ?? null;
        if ($configured) {
            return $configured;
        }

        $invitation = DB::table('staff_invites')->where('email', $email)->first();
        $sessionKey = request()->hasSession() ? request()->session()->get('staff_access_key') : null;

        return $invitation && is_string($sessionKey) && hash_equals($invitation->session_key, $sessionKey)
            ? $invitation->role
            : null;
    }

    public static function findByEmail(string $email): ?self
    {
        return self::whereRaw('LOWER(email) = ?', [$email])->first();
    }

    public static function verifiedAccount(string $email): self
    {
        $user = self::findByEmail($email) ?? self::firstOrCreate(
            ['email' => $email],
            ['name' => strstr($email, '@', true), 'password' => Str::random(48)],
        );

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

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
}
