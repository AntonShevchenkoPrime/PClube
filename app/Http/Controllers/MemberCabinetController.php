<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GamesLibrary;
use App\Models\MemberNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MemberCabinetController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $bookings = Booking::where('user_id', $user->id)->orderByDesc('starts_at')->orderByDesc('id');
        $tab = $request->string('tab', 'history')->toString();
        $tab = $tab === 'operations' ? 'payments' : $tab;
        abort_unless(in_array($tab, ['history', 'payments', 'statistics', 'settings', 'notifications'], true), 404);

        if ($user->staffRole()) {
            $club = Booking::query();

            return view('staff-cabinet', [
                'tab' => $tab === 'statistics' ? 'history' : $tab,
                'clubBookingCount' => (clone $club)->count(),
                'pendingCount' => (clone $club)->where('status', 'pending')->count(),
                'totalPaid' => (clone $club)->sum('paid_amount'),
                'clubBookings' => $tab === 'history' || $tab === 'statistics'
                    ? (clone $club)->orderByDesc('id')->paginate(15)->withQueryString() : null,
                'payments' => $tab === 'payments'
                    ? $this->payments(clone $club) : null,
                'recent' => $tab === 'notifications'
                    ? (clone $club)->whereNotNull('user_id')->orderByDesc('id')->paginate(15) : null,
            ]);
        }

        $history = $request->query('filter') === 'paid' ? 'paid' : 'all';
        $selected = $request->integer('booking') ? (clone $bookings)->findOrFail($request->integer('booking')) : null;
        $all = (clone $bookings)->get();
        $now = Booking::clubNow();
        $finished = $all->filter(fn (Booking $booking) => $booking->isFinished());
        $platformMinutes = $finished->groupBy('platform')->map->sum('duration')->sortDesc();
        $gameMinutes = $finished->filter(fn (Booking $booking) => $booking->game_name !== null)
            ->groupBy('game_name')->map->sum('duration')->sortDesc();
        $series = collect();
        if ($tab === 'statistics') {
            $byMonth = $finished->groupBy(fn (Booking $booking) => $booking->starts_at->setTimezone(config('booking.timezone'))->format('Y-m'));
            for ($offset = 5; $offset >= 0; $offset--) {
                $month = $now->copy()->startOfMonth()->subMonths($offset);
                $series[$month->locale('ru')->translatedFormat('M')] = $byMonth->get($month->format('Y-m'), collect())->sum('duration') / 60;
            }
        }

        $notifications = MemberNotification::where('user_id', $user->id)->latest()->orderByDesc('id');

        return view('cabinet', [
            'user' => $user,
            'tab' => $tab,
            'history' => $history,
            'selected' => $selected,
            'totalBookings' => $all->count(),
            'totalMinutes' => $finished->sum('duration'),
            'totalPaid' => $all->sum('paid_amount'),
            'platformMinutes' => $platformMinutes,
            'gameMinutes' => $gameMinutes,
            'favoriteGame' => $user->favorite_game_id ? GamesLibrary::find($user->favorite_game_id)?->name : $gameMinutes->keys()->first(),
            'series' => $series,
            'myBookings' => $tab === 'history' ? $bookings->when($history === 'paid', fn ($query) => $query->where('paid_amount', '>', 0))->paginate(15)->withQueryString() : null,
            'payments' => $tab === 'payments' ? $this->payments(clone $bookings) : null,
            'games' => $tab === 'settings' ? GamesLibrary::where(fn ($query) => $query->where('is_visible', true)->orWhere('id', $user->favorite_game_id))->orderBy('name')->get() : collect(),
            'notificationCount' => (clone $notifications)->count(),
            'notifications' => $tab === 'notifications' ? $notifications->paginate(15)->withQueryString() : null,
        ]);
    }

    private function payments(Builder $bookings): LengthAwarePaginator
    {
        return $bookings->where('paid_amount', '>', 0)->reorder()->orderByDesc('paid_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->staffRole(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[+0-9() .-]+$/'],
            'city' => 'nullable|string|max:100',
            'favorite_game_id' => ['nullable', 'integer', Rule::exists('games__libraries', 'id')
                ->where(fn ($query) => $query->where(fn ($query) => $query->where('is_visible', true)->orWhere('id', $user->favorite_game_id)))],
        ], [
            'name.required' => 'Укажите имя.',
            'phone.regex' => 'Проверьте формат телефона.',
            'favorite_game_id.exists' => 'Выберите игру из списка.',
        ]);

        $user->forceFill($data)->saveOrFail();

        return to_route('cabinet', ['tab' => 'settings'])->with('success', 'Настройки профиля сохранены.');
    }

    public function requestEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->staffRole(), 403);
        $email = Str::lower($request->validate(['new_email' => 'required|string|email|max:254'])['new_email']);
        $this->checkNewEmail($user, $email);
        $key = 'member-email-change:'.$user->id;
        $url = URL::temporarySignedRoute('cabinet.email.confirm', now()->addMinutes(15), [
            'member' => $user->id,
            'previous' => hash('sha256', $user->email),
            'address' => $email,
        ]);

        if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->environment('testing')) {
            throw ValidationException::withMessages(['new_email' => 'Отправка писем временно недоступна.']);
        }

        try {
            $sent = RateLimiter::attempt($key, 1, fn () => Mail::raw(
                "Чтобы подтвердить новый адрес профиля PClube, откройте ссылку в браузере, где вы вошли в кабинет. Ссылка действует 15 минут.\n\n".$url,
                fn ($message) => $message->to($email)->subject('Подтвердите новый адрес PClube'),
            ), 60);
        } catch (TransportExceptionInterface) {
            throw ValidationException::withMessages(['new_email' => 'Не удалось отправить письмо. Повторите попытку позже.']);
        }

        if (! $sent) {
            throw ValidationException::withMessages(['new_email' => 'Письмо не отправлено. Повторите попытку через минуту.']);
        }

        return to_route('cabinet', ['tab' => 'settings'])->with('success', 'Откройте ссылку подтверждения из письма на новый адрес.');
    }

    public function confirmEmailChange(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if($user->staffRole(), 403);
        abort_unless($request->integer('member') === (int) $user->id
            && hash_equals(hash('sha256', $user->email), $request->string('previous')->toString()), 403);

        $email = $request->string('address')->toString();
        $this->checkNewEmail($user, $email);
        if ($request->isMethod('GET')) {
            return view('member.confirm-email', ['newEmail' => $email]);
        }

        try {
            $updated = User::whereKey($user->id)->where('email', $user->email)
                ->update(['email' => $email, 'email_verified_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['new_email' => 'Этот адрес уже используется.']);
        }

        abort_unless($updated, 403);
        $request->session()->regenerate();

        return to_route('cabinet', ['tab' => 'settings'])->with('success', 'Электронная почта обновлена.');
    }

    private function checkNewEmail(User $user, string $email): void
    {
        if (Str::lower($user->email) === $email || User::staffRoleFor($email) || User::findByEmail($email)) {
            throw ValidationException::withMessages(['new_email' => 'Выберите другой адрес электронной почты.'])
                ->redirectTo(route('cabinet', ['tab' => 'settings']));
        }
    }

    public function moderate(Request $request, User $user): View
    {
        abort_unless($request->user()->staffRole() === 'admin', 403);

        return view('management.member-notifications', [
            'member' => $user,
            'notifications' => MemberNotification::where('user_id', $user->id)->latest()->orderByDesc('id')->paginate(15),
        ]);
    }

    public function deleteNotification(Request $request, MemberNotification $notification): RedirectResponse
    {
        $user = $request->user();
        abort_unless($notification->canBeDeletedBy($user), 403);
        $owner = $notification->user_id;
        $notification->delete();

        $destination = (int) $owner === (int) $user->id && $user->staffRole() !== 'admin'
            ? to_route('cabinet', ['tab' => 'notifications'])
            : to_route('management.member-notifications', ['user' => $owner]);

        return $destination->with('success', 'Уведомление удалено.');
    }
}
