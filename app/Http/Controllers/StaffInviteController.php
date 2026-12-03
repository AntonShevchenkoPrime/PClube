<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ClubActivity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class StaffInviteController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->staffRole() === 'admin', 403);
        $data = $request->validate([
            'email' => 'required|string|email|max:254',
            'role' => ['required', Rule::in(['manager', 'admin'])],
        ]);
        $email = Str::lower($data['email']);

        if (User::staffRoleFor($email)) {
            throw ValidationException::withMessages(['email' => 'Этот адрес уже назначен сотруднику.']);
        }

        try {
            DB::transaction(function () use ($request, $data, $email): void {
                DB::table('staff_invites')->insert([
                    'email' => $email, 'role' => $data['role'], 'session_key' => Str::uuid()->toString(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                User::whereRaw('LOWER(email) = ?', [$email])->update(['staff_password_set_at' => null]);
                ClubActivity::record($request->user(), 'Сотрудники', $email,
                    $data['role'] === 'admin' ? 'Приглашён администратор' : 'Приглашён менеджер');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Этот адрес уже назначен сотруднику.']);
        }

        $sent = false;
        if (! in_array(config('mail.default'), ['log', 'array'], true) || app()->environment('testing')) {
            try {
                $link = route('login');
                $sent = (bool) Mail::raw(
                    "Вас пригласили в команду PC Club. Откройте {$link}, введите этот адрес, подтвердите почту кодом и создайте пароль сотрудника.",
                    fn ($message) => $message->to($email)->subject('Приглашение в команду PC Club'),
                );
            } catch (TransportExceptionInterface) {
                // The invitation remains visible and the invitee can activate it from the login form.
            }
        }

        $destination = to_route('management', ['tab' => 'users', 'people' => 'staff']);
        if (! $sent) {
            return $destination->withErrors(['invite' => 'Приглашение сохранено. Письмо не отправилось. Передайте сотруднику ссылку на вход.']);
        }

        return $destination->with('success', 'Приглашение отправлено. Сотрудник появится в списке как активный после подтверждения почты и создания пароля.');
    }
}
