<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BookingReports
{
    public function bookings(Request $request): array
    {
        $search = trim($request->string('q')->substr(0, 100)->toString());
        $status = $request->string('status')->toString();
        $list = Booking::query()->orderByDesc('starts_at')->orderByDesc('id');
        if (isset(Booking::STATUSES[$status])) {
            $list->where('status', $status);
        }
        if ($search !== '') {
            $list->where(function ($list) use ($search): void {
                foreach (['client_name', 'phone', 'hall', 'game_name'] as $field) {
                    $list->orWhere($field, 'like', '%'.$search.'%');
                }
                if (preg_match('/^(?:BK-)?(\d{1,12})$/i', $search, $number)) {
                    $list->orWhere('id', (int) $number[1]);
                }
            });
        }

        $today = $this->today();
        $waiting = $today->where('status', 'pending')->filter(fn (Booking $booking) => $booking->paid_amount < $booking->amount);
        $paid = $today->where('paid_amount', '>', 0);

        return [
            'bookings' => $list->paginate(20)->withQueryString(),
            'bookingMetrics' => [
                'Брони сегодня' => (string) $today->count(),
                'Ожидают оплаты' => (string) $waiting->count(),
                'Средний чек за сеансы дня' => $this->rubles($paid->avg('paid_amount') ?? 0),
                'Отмены сегодня' => (string) $today->where('status', 'cancelled')->count(),
            ],
            'search' => $search,
            'status' => $status,
        ];
    }

    public function overview(): array
    {
        $now = Booking::clubNow();
        $today = $this->today();
        $slot = $now->copy()->minute($now->minute >= 30 ? 30 : 0)->second(0)->microsecond(0)->utc();
        $occupied = collect(config('booking.platforms'))->map(fn ($hall, $platform) => DB::table('booking_slots')
            ->where('starts_at', $slot)->where('platform', $platform)
            ->whereIn('seat', HallLayout::seats($platform))->count());
        $halls = collect(config('booking.platforms'))->map(fn ($hall, $platform) => $hall + ['occupied' => (int) ($occupied[$platform] ?? 0)]);
        $countsByHour = $today->where('status', '!=', 'cancelled')
            ->countBy(fn (Booking $booking) => $booking->starts_at->setTimezone(config('booking.timezone'))->format('H:00'));
        $starts = collect(range(0, 23))->mapWithKeys(function (int $hour) use ($countsByHour): array {
            $label = sprintf('%02d:00', $hour);

            return [$label => $countsByHour->get($label, 0)];
        });
        $revenue = $this->inPeriod('paid_at', $now->copy()->startOfDay(), $now->copy()->addDay()->startOfDay())->sum('paid_amount');

        return [
            'overviewMetrics' => [
                'Выручка сегодня' => $this->rubles($revenue),
                'Активные брони на сегодня' => (string) $today->where('status', '!=', 'cancelled')->count(),
                'Загрузка сейчас' => round(100 * $occupied->sum() / $halls->sum('places')).'%',
                'Активировано сотрудников' => (string) User::whereNotNull('staff_password_set_at')
                    ->where(function ($query): void {
                        $query->whereIn(DB::raw('LOWER(email)'), array_keys(config('pclube.staff')))
                            ->orWhereIn(DB::raw('LOWER(email)'), DB::table('staff_invites')->select('email'));
                    })->count(),
            ],
            'waitingCount' => $today->where('status', 'pending')->count(),
            'overviewHalls' => $halls,
            'overviewSeries' => $starts,
            'recentBookings' => Booking::orderByDesc('id')->limit(5)->get(),
        ];
    }

    public function statistics(Request $request): array
    {
        $periods = [1 => 'Сегодня', 7 => '7 дней', 14 => '14 дней', 30 => '30 дней', 183 => '6 месяцев', 365 => 'Год'];
        $directions = ['platform' => 'Платформы', 'hall' => 'Залы', 'game' => 'Игры', 'services' => 'Доп. услуги', 'seat' => 'Оборудование'];
        $period = $request->integer('period', 30);
        $period = isset($periods[$period]) ? $period : 30;
        $direction = $request->string('direction', 'platform')->toString();
        $direction = isset($directions[$direction]) ? $direction : 'platform';
        $until = Booking::clubNow()->addDay()->startOfDay();
        $from = $until->copy()->subDays($period);
        $receipts = $this->inPeriod('paid_at', $from, $until)->where('paid_amount', '>', 0)->get();
        $sessions = $this->inPeriod('starts_at', $from, $until)->get();
        $series = collect();
        $bucket = max(1, (int) ceil($period / 14));
        $groups = $receipts->groupBy(fn (Booking $item) => (int) floor($from->diffInDays($item->paid_at->setTimezone(config('booking.timezone'))->startOfDay()) / $bucket));
        for ($offset = 0; $offset < $period; $offset += $bucket) {
            $series[$from->copy()->addDays($offset)->format('d.m')] = $groups->get(intdiv($offset, $bucket), collect())->sum('paid_amount');
        }

        $metrics = [
            'Учтённая выручка' => $this->rubles($receipts->sum('paid_amount')),
            'Бронирования' => (string) $sessions->count(),
            'Средний чек' => $this->rubles($receipts->avg('paid_amount') ?? 0),
            'Оплаченные брони' => (string) $receipts->count(),
        ];

        $keyFor = fn (Booking $booking) => match ($direction) {
            'platform' => $booking->platform,
            'hall' => $booking->hall,
            'game' => $booking->game_name ?? 'Без указания игры',
            'seat' => $booking->seatCode(),
            default => '',
        };
        $byRevenue = $receipts->groupBy($keyFor);
        $bySession = $sessions->where('status', '!=', 'cancelled')->groupBy($keyFor);
        $rows = $direction === 'services' ? collect() : $byRevenue->keys()->merge($bySession->keys())->unique()
            ->map(function ($key) use ($byRevenue, $bySession): array {
                $active = $bySession->get($key, collect());

                return ['label' => $key, 'revenue' => $byRevenue->get($key, collect())->sum('paid_amount'),
                    'count' => $active->count(), 'hours' => $active->sum('duration') / 60];
            })->sortByDesc('revenue')->values();

        return compact('periods', 'period', 'directions', 'direction', 'metrics', 'rows', 'series');
    }

    private function today(): Collection
    {
        $start = Booking::clubNow()->startOfDay();

        return $this->inPeriod('starts_at', $start, $start->copy()->addDay())->get();
    }

    private function inPeriod(string $column, CarbonInterface $from, CarbonInterface $until): Builder
    {
        return Booking::where($column, '>=', $from->copy()->utc())->where($column, '<', $until->copy()->utc());
    }

    private function rubles(float $amount): string
    {
        return number_format($amount, 0, ',', ' ').' ₽';
    }
}
