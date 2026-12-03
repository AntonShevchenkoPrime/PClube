<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class HallLayout
{
    public const TYPES = ['standard' => 'Standard — основной зал', 'vip' => 'VIP — повышенная комфортность'];

    public static function seats(string $platform, ?string $type = null): array
    {
        $total = config("booking.platforms.{$platform}.places", 0);
        $standard = min($total, config("halls.platforms.{$platform}.standard", $total));

        $capacity = min($total, $standard + config("halls.platforms.{$platform}.vip", 0));

        [$first, $last] = match ($type) {
            'standard' => [1, $standard],
            'vip' => [$standard + 1, $capacity],
            default => [1, $capacity],
        };

        return $first <= $last ? range($first, $last) : [];
    }

    public static function name(string $platform, ?string $type = null): string
    {
        return $type === 'vip'
            ? config("halls.platforms.{$platform}.vip_name")
            : config("booking.platforms.{$platform}.hall");
    }

    public static function typeOf(string $platform, int $seat): string
    {
        return in_array($seat, self::seats($platform, 'vip'), true) ? 'vip' : 'standard';
    }

    public static function stationDetails(string $platform, string $type, int $seat): array
    {
        $room = config("halls.platforms.{$platform}");

        return config("halls.stations.{$platform}.{$seat}", []) + [
            'equipment' => null,
            'features' => $room[$type.'_features'],
        ];
    }

    public static function disabled(string $platform): array
    {
        return config("halls.disabled.{$platform}", []);
    }

    public static function busy(string $platform, CarbonInterface $start, CarbonInterface $end): array
    {
        return DB::table('booking_slots')->where('platform', $platform)
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $end)
            ->distinct()->pluck('seat')->map(fn ($seat) => (int) $seat)->all();
    }

    public static function code(string $platform, int $seat): string
    {
        return sprintf('%s-%02d', $platform, $seat);
    }
}
