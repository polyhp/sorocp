<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'nom', 'prenom', 'telephone', 'email', 'password', 'is_active', 'must_change_password', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected function auditLogName(): string
    {
        return 'utilisateurs';
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return ['name', 'nom', 'prenom', 'telephone', 'email', 'password', 'is_active', 'must_change_password'];
    }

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
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Invalidate all active database sessions belonging to this user.
     */
    public function invalidateSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $this->id)
                ->delete();
        }
    }

    /**
     * Determine whether this user is the sole remaining active administrator.
     */
    public function isLastActiveAdmin(): bool
    {
        if (! $this->hasRole('admin') || ! $this->is_active) {
            return false;
        }

        return ! static::role('admin')
            ->where('is_active', true)
            ->whereKeyNot($this->id)
            ->exists();
    }
}
