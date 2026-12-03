<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamesLibrary extends Model
{
    use HasFactory;

    protected $table = 'games__libraries';

    protected $attributes = ['is_visible' => true];

    protected $casts = ['is_visible' => 'boolean'];

    protected $fillable = [
        'category',
        'tag',
        'name',
        'description',
        'rating',
        'state',
        'image',
        'is_visible',
    ];

    public function bookingPlatforms(): array
    {
        $platforms = array_map(fn ($value) => strtoupper(trim($value)), explode(',', $this->category));

        return array_intersect_key(config('booking.platforms'), array_flip($platforms));
    }
}
