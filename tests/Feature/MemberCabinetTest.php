<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\GamesLibrary;
use App\Models\MemberNotification;
use App\Models\User;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MemberCabinetTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_details_and_stats_use_only_their_own_bookings(): void
    {
        $member = User::factory()->create();
        $another = User::factory()->create();
        $booking = $this->booking($member);
        $otherBooking = $this->booking($another, ['game_name' => 'Другой игрок']);
        $pending = $this->booking($member, ['status' => 'pending', 'paid_amount' => 0]);

        $this->actingAs($member)->get(route('cabinet'))->assertOk()
            ->assertSee($booking->number())->assertSee('Завершено')
            ->assertDontSee($otherBooking->number());
        $this->get(route('cabinet', ['filter' => 'paid']))->assertOk()->assertDontSee($pending->number());
        $this->get(route('cabinet', ['booking' => $booking->id]))->assertOk()
            ->assertSee('member-booking-details')->assertSee($booking->game_name);
        $this->get(route('cabinet', ['booking' => $otherBooking->id]))->assertNotFound();
        $this->get(route('cabinet', ['tab' => 'statistics']))->assertOk()
            ->assertSee('Игровая активность')->assertSee('100% времени')->assertSee('2 ч')
            ->assertSee('500 ₽')->assertDontSee($otherBooking->game_name);
    }

    public function test_profile_settings_save_favorite_game_and_do_not_allow_unverified_email_changes(): void
    {
        $this->seed(GameSeeder::class);
        $member = User::factory()->create();
        $game = GamesLibrary::firstOrFail();
        $this->actingAs($member)->patch(route('cabinet.profile.update'), [
            'name' => 'Игрок PClube',
            'phone' => '+7 900 000-00-00',
            'city' => 'Саратов',
            'favorite_game_id' => $game->id,
            'email' => 'fake@example.com',
        ])->assertRedirect(route('cabinet', ['tab' => 'settings']));
        $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Игрок PClube', 'city' => 'Саратов',
            'favorite_game_id' => $game->id, 'email' => $member->email]);
        $this->get(route('cabinet', ['tab' => 'settings']))->assertOk()->assertSee($game->name)->assertSee('Саратов');
    }

    public function test_email_change_requires_a_signed_confirmation_for_the_current_member(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('cabinet.email.request'), ['new_email' => 'new@example.org'])
            ->assertRedirect(route('cabinet', ['tab' => 'settings']));
        $this->assertSame($member->email, $member->fresh()->email);

        $message = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('~https?://\S+~', $message->getTextBody(), $matches);
        $url = $matches[0];
        $this->get($url)->assertOk()->assertSee('Подтвердите новый адрес');
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->actingAs($member)->post($url)->assertRedirect(route('cabinet', ['tab' => 'settings']));
        $this->assertSame('new@example.org', $member->fresh()->email);
        $this->actingAs($member->fresh())->post($url)->assertForbidden();
    }

    public function test_notification_deletion_respects_ownership_age_and_role(): void
    {
        $this->freezeSecond();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['email' => 'anton.shevchenko.prime@gmail.com', 'staff_password_set_at' => now()]);
        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $fresh = $this->notification($member, 1, 'confirmed');
        $old = $this->notification($member, 301);
        $boundary = $this->notification($member, 300);
        $foreign = $this->notification($other, 600);

        $this->actingAs($member)->get(route('cabinet', ['tab' => 'notifications']))
            ->assertOk()->assertSee($fresh->message)->assertSee('member-confirmed')
            ->assertSee(route('cabinet.notifications.destroy', $old))
            ->assertDontSee(route('cabinet.notifications.destroy', $fresh))
            ->assertDontSee($foreign->message);
        $this->delete(route('cabinet.notifications.destroy', $fresh))->assertForbidden();
        $this->delete(route('cabinet.notifications.destroy', $boundary))->assertForbidden();
        $this->delete(route('cabinet.notifications.destroy', $foreign))->assertForbidden();
        $this->delete(route('cabinet.notifications.destroy', $old))->assertRedirect(route('cabinet', ['tab' => 'notifications']));
        $this->assertModelMissing($old);
        $this->actingAs($manager)->delete(route('cabinet.notifications.destroy', $fresh))->assertForbidden();
        $this->actingAs($admin)->get(route('management.member-notifications', $member))->assertOk()->assertSee($fresh->message);
        $this->delete(route('cabinet.notifications.destroy', $fresh))->assertRedirect(route('management.member-notifications', $member));
        $this->assertModelMissing($fresh);
    }

    public function test_club_history_is_visible_to_staff_and_member_payments_remain_private(): void
    {
        $member = User::factory()->create(['name' => 'Клиент проверки']);
        $paid = $this->booking($member, ['paid_at' => now(), 'paid_amount' => 750]);
        $pending = $this->booking($member, ['status' => 'pending', 'paid_amount' => 0]);

        foreach (array_keys(config('pclube.staff')) as $address) {
            $staff = User::factory()->create(['email' => $address, 'staff_password_set_at' => now()]);
            $this->actingAs($staff)->get(route('cabinet'))->assertOk()
                ->assertSee('История бронирований клуба')->assertSee($member->name)
                ->assertSee($paid->number())->assertSee($pending->number())->assertSee('data-live-section', false);
            $this->get(route('cabinet', ['tab' => 'payments']))->assertOk()
                ->assertSee('История платежей клуба')->assertSee($paid->number())->assertSee('750 ₽')
                ->assertDontSee('<strong>'.$pending->number().'</strong>', false);
        }

        $this->actingAs($member)->get(route('cabinet', ['tab' => 'payments']))->assertOk()
            ->assertSee($paid->number())->assertDontSee($pending->number());
        $this->actingAs(User::factory()->create())->get(route('cabinet', ['tab' => 'payments']))->assertOk()
            ->assertDontSee($paid->number());

        $this->withSession(['success' => 'Проверка уведомления', '_flash.new' => ['success']])
            ->get(route('cabinet'), ['X-Requested-With' => 'XMLHttpRequest', 'X-PClube-Live' => '1'])
            ->assertOk()->assertSessionHas('success', 'Проверка уведомления');
        $this->get(route('cabinet'))->assertOk()->assertSee('Проверка уведомления');
    }

    private function booking(User $member, array $data = []): Booking
    {
        return Booking::create($data + [
            'user_id' => $member->id, 'client_name' => $member->name,
            'game_name' => 'Игра участника', 'platform' => 'PC', 'hall' => 'Cyber Arena', 'seat' => 1,
            'status' => 'confirmed', 'starts_at' => now()->subDay(), 'duration' => 120, 'amount' => 500, 'paid_amount' => 500,
        ]);
    }

    private function notification(User $user, int $minutes, string $kind = 'general'): MemberNotification
    {
        return MemberNotification::forceCreate([
            'user_id' => $user->id, 'kind' => $kind, 'message' => 'Уведомление '.$minutes,
            'created_at' => now()->subMinutes($minutes),
        ]);
    }
}
