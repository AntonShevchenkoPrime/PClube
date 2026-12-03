<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GamesLibrary;
use App\Models\MemberNotification;
use App\Services\ClubActivity;
use App\Services\HallLayout;
use App\Services\HallSelection;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function select(Request $request, HallSelection $selection): View|RedirectResponse
    {
        if ($request->integer('seat') && ! $request->has('type')) {
            return $request->user() ? $this->create($request) : redirect()->guest(route('login'));
        }

        $game = $this->visibleGame($request);
        $available = $game ? $game->bookingPlatforms() : config('booking.platforms');
        $platform = $request->query('platform');
        $platform = is_string($platform) && isset($available[$platform]) ? $platform : null;
        $type = $request->query('type');
        $type = is_string($type) && isset(HallLayout::TYPES[$type]) ? $type : null;
        $context = array_filter(['game_id' => $game?->id, 'duration' => $request->integer('duration')]);
        $previewPlatform = $request->query('preview_platform');
        $previewType = $request->query('preview_type') === 'vip' ? 'vip' : 'standard';

        $plan = $platform && $type ? $selection->data($request) : null;
        $preview = is_string($previewPlatform) && isset($available[$previewPlatform])
            ? $selection->data(Request::create('/booking', 'GET', ['platform' => $previewPlatform, 'type' => $previewType]))
            : null;

        $previews = collect();
        if (! $plan) {
            $rooms = $platform ? [[$platform, 'standard'], [$platform, 'vip']]
                : collect(array_keys($available))->map(fn (string $key) => [$key, $previewType])->all();
            $previews = collect($rooms)->map(fn (array $room) => $selection->data(
                Request::create('/booking', 'GET', ['platform' => $room[0], 'type' => $room[1]])
            ));
        }

        return view('booking-selection', compact('available', 'platform', 'type', 'context', 'plan', 'preview', 'previewType', 'game', 'previews'));
    }

    private function visibleGame(Request $request): ?GamesLibrary
    {
        return $request->integer('game_id')
            ? GamesLibrary::where('is_visible', true)->findOrFail($request->integer('game_id'))
            : null;
    }

    public function create(Request $request): View
    {
        $game = $this->visibleGame($request);

        abort_if($game && ! $game->bookingPlatforms(), 404);

        $selectedSeat = $request->integer('seat', 0);
        $selectedPlatform = $request->query('platform');
        if ($selectedSeat > 0) {
            abort_unless(is_string($selectedPlatform) && isset(config('booking.platforms')[$selectedPlatform]) && in_array($selectedSeat, HallLayout::seats($selectedPlatform), true)
                && (! $game || isset($game->bookingPlatforms()[$selectedPlatform])), 404);
        }

        return view('booking', [
            'selectedSeat' => $selectedSeat > 0 ? $selectedSeat : null,
            'selectedStart' => is_string($request->query('starts_at')) ? $request->query('starts_at') : null,
            'game' => $game,
            'selectedPlatform' => $request->query('platform'),
            'selectedDuration' => $request->integer('duration', 60),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $fromCart = $request->boolean('from_cart');
        $bundleAmount = 0;
        if ($fromCart) {
            $draft = $request->session()->get('booking_cart.seat');
            if (! $draft) {
                return to_route('cart')->withErrors(['booking' => 'Добавьте игровое место в корзину.']);
            }

            $request->replace(['payment_method' => $request->input('payment_method')] + $draft);
            $bundleAmount = $request->session()->get('booking_cart.bundle') ? config('booking.bundle_price') : 0;
        }

        $booking = $this->save($request, null, false, $bundleAmount);
        if ($fromCart) {
            $request->session()->forget('booking_cart');
        }

        $message = "Бронь {$booking->number()} создана и ожидает подтверждения.";
        if ($booking->payment_method === 'card_demo') {
            $message .= ' Оплата картой выбрана в деморежиме.';
        }

        return to_route('cabinet')->with('success', $message);
    }

    public function staffCreate(): View
    {
        return view('management.booking-form', ['booking' => null]);
    }

    public function staffEdit(Booking $booking): View
    {
        return view('management.booking-form', ['booking' => $booking]);
    }

    public function staffStore(Request $request): RedirectResponse
    {
        $this->save($request, null, true);

        return to_route('management', ['tab' => 'bookings'])->with('success', 'Бронь создана.');
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        $confirmed = DB::transaction(function () use ($booking, $request): bool {
            $changed = Booking::whereKey($booking->id)->where('status', 'pending')->update(['status' => 'confirmed']);
            if ($changed) {
                $this->notifyMember($booking->refresh(), 'Бронь подтверждена');
                ClubActivity::record($request->user(), 'Бронирования', $booking->number(), 'Бронь подтверждена');
            }

            return (bool) $changed;
        }, 3);

        if (! $confirmed) {
            return back(fallback: route('management', ['tab' => 'bookings']))
                ->withErrors(['booking' => 'Подтвердить можно только бронь со статусом «Ожидает».']);
        }

        return back(fallback: route('management', ['tab' => 'bookings']))->with('success', "Бронь {$booking->number()} подтверждена.");
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $cancelled = DB::transaction(function () use ($request, $booking): bool {
            $changed = Booking::whereKey($booking->id)->whereIn('status', ['pending', 'confirmed'])
                ->update(['status' => 'cancelled']);
            if ($changed) {
                DB::table('booking_slots')->where('booking_id', $booking->id)->delete();
                $this->notifyMember($booking->refresh(), 'Бронь отменена');
                ClubActivity::record($request->user(), 'Бронирования', $booking->number(), 'Бронь отменена');
            }

            return (bool) $changed;
        }, 3);

        if (! $cancelled) {
            return back(fallback: route('management', ['tab' => 'bookings']))
                ->withErrors(['booking' => 'Эта бронь уже отменена.']);
        }

        return back(fallback: route('management', ['tab' => 'bookings']))->with('success', "Бронь {$booking->number()} отменена.");
    }

    public function staffUpdate(Request $request, Booking $booking): RedirectResponse
    {
        $this->save($request, $booking, true);

        return to_route('management', ['tab' => 'bookings'])->with('success', 'Бронь обновлена.');
    }

    private function save(Request $request, ?Booking $booking, bool $staff, int $bundleAmount = 0): Booking
    {
        $platforms = config('booking.platforms');
        $rules = [
            'platform' => ['required', Rule::in(array_keys($platforms))],
            'payment_method' => ['nullable', Rule::in(array_keys(Booking::PAYMENT_METHODS))],
            'duration' => ['required', 'integer', Rule::in(array_keys(config('booking.durations')))],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ];
        $rules += $staff ? [
            'client_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:32',
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'paid' => 'sometimes|boolean',
            'payment_channel' => ['nullable', Rule::in(array_keys(Booking::PAYMENT_CHANNELS))],
            'payment_bank' => 'nullable|string|max:80',
        ] : ['game_id' => 'nullable|integer', 'seat' => 'nullable|integer|min:1'];
        $data = $request->validate($rules);
        $localStart = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['starts_at'], config('booking.timezone'));
        $start = $localStart->utc();
        if (! in_array($localStart->minute, [0, 30], true) || (! $staff && $start->isPast())) {
            throw ValidationException::withMessages(['starts_at' => 'Выберите время начала на целый час или полчаса. Для новой онлайн-брони время должно быть в будущем.']);
        }

        $platform = $data['platform'];
        if (! $staff && ! empty($data['game_id'])) {
            $game = GamesLibrary::where('is_visible', true)->find($data['game_id']);
            if (! $game) {
                throw ValidationException::withMessages(['game_id' => 'Эта игра больше недоступна. Выберите другую игру.']);
            }
            if (! array_key_exists($platform, $game->bookingPlatforms())) {
                throw ValidationException::withMessages(['platform' => 'Эта игра недоступна на выбранной платформе.']);
            }
            $data['game_name'] = $game->name;
        }

        $requestedSeat = isset($data['seat']) ? (int) $data['seat'] : null;
        unset($data['seat']);
        if ($requestedSeat !== null && (! in_array($requestedSeat, HallLayout::seats($platform), true)
            || isset(HallLayout::disabled($platform)[$requestedSeat]))) {
            throw ValidationException::withMessages(['starts_at' => 'Это место недоступно. Выберите другое место на схеме.']);
        }

        $data['starts_at'] = $start;
        $data['duration'] = (int) $data['duration'];
        $data['hall'] = $platforms[$platform]['hall'];
        $data['bundle_amount'] = $booking?->bundle_amount ?? $bundleAmount;
        $data['amount'] = intdiv($platforms[$platform]['hourly'] * $data['duration'], 60) + $data['bundle_amount'];
        if (! $staff) {
            $data['user_id'] = $request->user()->id;
            $data['client_name'] = $request->user()->name;
            $data['phone'] = $request->user()->phone;
            $data['status'] = 'pending';
            $data['payment_method'] = $data['payment_method'] ?? 'club';
        }
        $paid = $staff && $request->boolean('paid');
        unset($data['paid']);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($request, $booking, $data, $start, $staff, $paid, $requestedSeat): Booking {
                    $current = $booking ? Booking::lockForUpdate()->findOrFail($booking->id) : new Booking;
                    $platform = $data['platform'];
                    $end = $start->addMinutes($data['duration']);
                    if ($current->exists && $current->platform === $platform && $current->duration === $data['duration']) {
                        $data['amount'] = $current->amount;
                    }
                    if ($staff && $current->game_name && $current->platform !== $platform) {
                        throw ValidationException::withMessages(['platform' => 'У брони с игрой платформа фиксирована. Для другой платформы создайте отдельную бронь.']);
                    }
                    $seat = $current->platform === $platform ? ($current->seat ?? 1) : 1;
                    if ($current->exists) {
                        DB::table('booking_slots')->where('booking_id', $current->id)->delete();
                    }
                    if ($data['status'] !== 'cancelled') {
                        $busy = HallLayout::busy($platform, $start, $end);
                        $free = array_diff(HallLayout::seats($platform), $busy, array_keys(HallLayout::disabled($platform)));
                        if ($requestedSeat !== null && ! in_array($requestedSeat, $free, true)) {
                            throw ValidationException::withMessages(['starts_at' => 'Выбранное место занято в это время. Выберите другой сеанс или место.']);
                        }
                        if (! $free) {
                            throw ValidationException::withMessages(['starts_at' => 'На это время свободных мест нет. Выберите другой сеанс.']);
                        }
                        $seat = $requestedSeat ?? (in_array($seat, $free, true) ? $seat : reset($free));
                    }

                    if ($staff) {
                        $data['paid_amount'] = $paid ? ($current->paid_amount ?: $data['amount']) : 0;
                        $data['paid_at'] = $paid ? ($current->paid_at ?? now()) : null;
                        $channel = array_key_exists('payment_channel', $data) ? $data['payment_channel'] : $current->payment_channel;
                        $bank = array_key_exists('payment_bank', $data) ? $data['payment_bank'] : $current->payment_bank;
                        $data['payment_channel'] = $paid ? $channel : null;
                        $data['payment_bank'] = $paid && in_array($data['payment_channel'], ['bank_card', 'terminal', 'sbp'], true)
                            ? $bank : null;
                    }
                    if (! $current->exists || $current->platform !== $platform || $current->seat !== $seat) {
                        $data['hall'] = HallLayout::name($platform, HallLayout::typeOf($platform, $seat));
                    } else {
                        $data['hall'] = $current->hall;
                    }
                    $current->fill($data + ['seat' => $seat]);
                    $new = ! $current->exists;
                    $changed = $current->isDirty(['status', 'starts_at', 'duration', 'seat', 'paid_amount']);
                    $current->saveOrFail();
                    if ($new || $changed || $current->wasChanged(['payment_channel', 'payment_bank'])) {
                        ClubActivity::record($request->user(), 'Бронирования', $current->number(), match (true) {
                            $new => 'Бронь создана',
                            $current->wasChanged('status') => 'Статус: '.Booking::STATUSES[$current->status],
                            $current->wasChanged(['paid_amount', 'payment_channel', 'payment_bank']) => 'Данные оплаты изменены',
                            default => 'Бронь изменена',
                        });
                    }
                    if ($current->user_id && ($new || $changed)) {
                        $message = match (true) {
                            $new => 'Бронь создана',
                            $current->wasChanged('status') && $current->status === 'confirmed' => 'Бронь подтверждена',
                            $current->wasChanged('status') && $current->status === 'cancelled' => 'Бронь отменена',
                            $current->wasChanged('paid_amount') && $current->paid_amount > 0 => 'Оплата учтена',
                            default => 'Данные брони изменены',
                        };
                        $this->notifyMember($current, $message);
                    }
                    if ($data['status'] !== 'cancelled') {
                        $slots = [];
                        for ($slot = $start; $slot < $end; $slot = $slot->addMinutes(30)) {
                            $slots[] = ['booking_id' => $current->id, 'platform' => $platform, 'seat' => $seat, 'starts_at' => $slot->toDateTimeString()];
                        }
                        DB::table('booking_slots')->insert($slots);
                    }

                    return $current;
                }, 3);
            } catch (UniqueConstraintViolationException) {
                // A concurrent booking may have taken the same seat. Recheck availability.
            }
        }

        throw ValidationException::withMessages(['starts_at' => 'Место только что заняли. Попробуйте выбрать время ещё раз.']);
    }

    private function notifyMember(Booking $booking, string $message): void
    {
        if ($booking->user_id) {
            MemberNotification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'kind' => $message === 'Бронь подтверждена' ? 'confirmed' : 'general',
                'message' => $message.' · '.$booking->number(),
            ]);
        }
    }
}
