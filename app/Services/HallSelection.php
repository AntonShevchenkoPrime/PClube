<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Throwable;

class HallSelection
{
    public function data(Request $request): array
    {
        $platforms = config('halls.platforms');
        $platform = $request->query('platform');
        $platform = is_string($platform) && isset($platforms[$platform]) ? $platform : 'PC';
        $type = $request->query('type') === 'vip' ? 'vip' : 'standard';
        $seats = HallLayout::seats($platform, $type);
        $now = Booking::clubNow()->toImmutable();
        $nextSlot = $now->startOfHour()->addMinutes($now->minute < 30 ? 30 : 60);
        $startsAt = $this->parseStart($request->query('starts_at'), $now) ?? $nextSlot;
        $minutes = $request->integer('duration', 60);
        $minutes = isset(config('booking.durations')[$minutes]) ? $minutes : 60;
        $start = $startsAt->utc();
        $busy = HallLayout::busy($platform, $start, $start->addMinutes($minutes));
        $disabled = HallLayout::disabled($platform);
        $states = [];
        foreach ($seats as $seat) {
            $states[$seat] = isset($disabled[$seat]) ? 'disabled' : (in_array($seat, $busy, true) ? 'busy' : 'free');
        }

        $selected = $request->integer('seat', 0);
        $selected = isset($states[$selected]) ? $selected : null;
        $query = ['platform' => $platform, 'type' => $type, 'starts_at' => $startsAt->format('Y-m-d\TH:i'), 'duration' => $minutes];

        return [
            'platforms' => $platforms,
            'types' => HallLayout::TYPES,
            'platform' => $platform,
            'type' => $type,
            'room' => $platforms[$platform],
            'name' => HallLayout::name($platform, $type),
            'hourly' => config("booking.platforms.{$platform}.hourly"),
            'states' => $states,
            'freeCount' => count(array_keys($states, 'free', true)),
            'selected' => $selected,
            'station' => $selected === null ? null : HallLayout::stationDetails($platform, $type, $selected),
            'disabled' => $disabled,
            'query' => $query,
            'earliestDay' => $now->format('Y-m-d').'T00:00',
        ];
    }

    private function parseStart(mixed $value, CarbonImmutable $now): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:(00|30)$/D', $value)) {
            return null;
        }

        try {
            $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, $now->timezone);
        } catch (Throwable) {
            return null;
        }

        return $start && $start->format('Y-m-d\TH:i') === $value && $start->greaterThanOrEqualTo($now) ? $start : null;
    }
}
