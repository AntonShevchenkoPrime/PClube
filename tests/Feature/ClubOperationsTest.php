<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClubOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_staff_photo_but_only_admin_can_invite(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['email' => 'anton.shevchenko.prime@gmail.com', 'staff_password_set_at' => now()]);
        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $employee = User::factory()->create(['email' => 'new-staff@example.org']);
        $admin->forceFill(['avatar_path' => UploadedFile::fake()->image('photo.png')->store('avatars', 'local')])->save();
        $staffPage = route('management', ['tab' => 'users', 'people' => 'staff']);

        $this->actingAs($manager)->get($staffPage)->assertOk()->assertSee($admin->name)
            ->assertSee(route('management.staff.avatar', $admin))->assertDontSee('Пригласить сотрудника');
        $this->get(route('management.staff.avatar', $admin))->assertOk()->assertHeader('content-type', 'image/png');
        $this->get(route('management.staff.avatar', $employee))->assertNotFound();
        $this->post(route('management.staff.invite'), ['email' => $employee->email, 'role' => 'admin'])->assertForbidden();

        $this->actingAs($admin)->get($staffPage)->assertOk()->assertSee('Пригласить сотрудника');
        $this->post(route('management.staff.invite'), ['email' => $employee->email, 'role' => 'manager'])->assertRedirect($staffPage);
        $this->assertDatabaseHas('staff_invites', ['email' => $employee->email, 'role' => 'manager']);
        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
        $this->actingAs($manager)->get($staffPage)->assertOk()->assertSee($employee->email)->assertSee('Ожидает активации');

        $this->post(route('account.logout'));
        Auth::forgetGuards();
        $this->post(route('account.start'), ['email' => $employee->email])->assertSessionHas('account.step', 'code');
        $message = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('/\b[0-9]{6}\b/', $message->getTextBody(), $matches);
        $this->post(route('account.verify'), ['code' => $matches[0]])->assertSessionHas('account.step', 'setup');
        $this->post(route('account.setup'), [
            'password' => 'new-staff-password', 'password_confirmation' => 'new-staff-password',
        ])->assertRedirect(route('cabinet'))->assertSessionHas('staff_access_key');
        $this->get(route('management'))->assertOk();
        $this->get($staffPage)->assertOk()->assertSee($employee->email)->assertSee('Активирован');
        $this->app['session']->forget('staff_access_key');
        $this->get(route('management'))->assertForbidden();
    }

    public function test_shifts_fund_entries_and_audit_history_use_persisted_records(): void
    {
        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $this->actingAs($manager);
        $shifts = route('management', ['tab' => 'operations', 'section' => 'shifts']);
        $funds = route('management', ['tab' => 'operations', 'section' => 'funds']);
        $this->get($shifts)->assertOk()->assertDontSee('Бот');
        $this->post(route('management.funds.top-up'), ['amount' => 1000, 'note' => 'Размен'])->assertSessionHasErrors('amount');
        $this->post(route('management.shifts.open'), ['opening_amount' => 600])->assertRedirect($shifts);
        $this->post(route('management.shifts.open'), ['opening_amount' => 600])->assertSessionHasErrors('opening_amount');
        $this->post(route('management.funds.top-up'), ['amount' => 1000, 'note' => 'Размен'])->assertRedirect($funds);
        $this->get($funds)->assertOk()->assertSee('Размен')->assertSee('+1 000 ₽');
        $this->patch(route('management.shifts.close', 1), ['closing_amount' => 1600])->assertRedirect($shifts);
        $this->get($shifts)->assertOk()->assertSee('1 600 ₽');
        $this->get(route('management', ['tab' => 'history', 'category' => 'Смены']))->assertOk()
            ->assertSee('Смена открыта')->assertSee('Смена закрыта')->assertDontSee('Пополнение кассы');
    }

    public function test_staff_cancellation_preserves_recorded_payment_and_releases_slots(): void
    {
        $member = User::factory()->create();
        $start = Booking::clubNow()->addDay()->startOfDay()->addHours(10)->format('Y-m-d\TH:i');
        $data = ['platform' => 'PC', 'starts_at' => $start, 'duration' => 60];
        $this->actingAs($member)->post(route('booking.store'), $data + ['payment_method' => 'club'])->assertRedirect(route('cabinet'));
        $booking = Booking::firstOrFail();
        $cancel = route('management.bookings.cancel', $booking);
        $this->patch($cancel)->assertForbidden();

        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $this->actingAs($manager)->patch(route('management.bookings.update', $booking), $data + [
            'client_name' => $member->name, 'status' => 'confirmed', 'paid' => 1,
            'payment_method' => 'club', 'payment_channel' => 'sbp', 'payment_bank' => 'Банк клуба',
        ])->assertRedirect();
        $this->get(route('management', ['tab' => 'operations', 'section' => 'payments']))->assertOk()
            ->assertSee('В клубе · СБП · Банк клуба');
        $this->patch($cancel)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseCount('booking_slots', 0);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled', 'paid_amount' => 250]);
        $this->assertDatabaseHas('club_activity', ['subject' => $booking->number(), 'action' => 'Бронь отменена']);
        $this->patch($cancel)->assertSessionHasErrors('booking');
        $this->actingAs($member)->get(route('cabinet', ['tab' => 'operations']))->assertOk()
            ->assertSee('В клубе · СБП · Банк клуба');
        $this->get(route('cabinet', ['tab' => 'notifications']))->assertOk()->assertSee('Бронь отменена');
    }
}
