<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberNotification extends Model
{
    protected $fillable = ['user_id', 'booking_id', 'kind', 'message'];

    public function canBeDeletedBy(User $user): bool
    {
        return $user->staffRole() === 'admin'
            || ((int) $this->user_id === (int) $user->id && $this->created_at->lt(now()->subHours(5)));
    }
}
