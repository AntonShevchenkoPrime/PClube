<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\GamesLibrary;
use App\Models\User;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_booking_uses_server_price_and_shows_in_customer_account(): void
    {
        $this->seed(GameSeeder::class);
        $game = GamesLibrary::where('name', 'Counter-Strike 2')->firstOrFail();
        $this->get(route('games', ['game' => $game->id]))->assertOk()
            ->assertSee('Забронировать игру')->assertSee('30 минут')->assertSee('5 часов');

        $url = route('booking.checkout', ['game_id' => $game->id, 'platform' => 'PC', 'duration' => 30]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertSee($game->name);

        $data = $this->data(['game_id' => $game->id, 'duration' => 30, 'amount' => 1, 'paid' => 1]);
        $this->post(route('booking.store'), array_replace($data, ['platform' => 'PS5']))->assertSessionHasErrors('platform');
        $this->post(route('booking.store'), array_replace($data, ['duration' => 360]))->assertSessionHasErrors('duration');
        $this->post(route('booking.store'), $data)->assertRedirect(route('cabinet'));

        $booking = Booking::firstOrFail();
        $this->assertSame(125, $booking->amount);
        $this->assertSame(0, $booking->paid_amount);
        $this->assertSame('pending', $booking->status);
        $this->assertDatabaseHas('member_notifications', [
            'user_id' => $booking->user_id,
            'booking_id' => $booking->id,
            'message' => 'Бронь создана · '.$booking->number(),
        ]);
        $this->assertDatabaseCount('booking_slots', 1);
        $this->get(route('cabinet'))->assertOk()->assertSee($booking->number());
        $this->get(route('management.bookings.edit', $booking))->assertForbidden();

        $admin = User::factory()->create(['email' => 'anton.shevchenko.prime@gmail.com', 'staff_password_set_at' => now()]);
        $this->actingAs($admin)->patch(route('management.bookings.update', $booking), array_replace($data, [
            'client_name' => $booking->client_name, 'status' => 'confirmed', 'paid' => 0,
        ]))->assertRedirect(route('management', ['tab' => 'bookings']));
        $this->assertDatabaseHas('member_notifications', [
            'user_id' => $booking->user_id, 'booking_id' => $booking->id, 'kind' => 'confirmed',
        ]);

        $game->update(['is_visible' => false]);
        $this->get(route('games', ['game' => $game->id]))->assertNotFound();
    }

    public function test_staff_can_free_a_seat_and_record_revenue_for_the_reports(): void
    {
        config(['booking.platforms.PC.places' => 1]);
        $this->actingAs(User::factory()->create([
            'email' => 'efimsish@gmail.com',
            'staff_password_set_at' => now(),
        ]));
        $data = $this->data(['client_name' => 'Игрок PClube', 'status' => 'confirmed', 'paid' => 1]);
        $this->get(route('management.bookings.create'))->assertOk()->assertSee('Новая бронь');
        $this->post(route('management.bookings.store'), $data)->assertRedirect(route('management', ['tab' => 'bookings']));
        $booking = Booking::firstOrFail();
        $this->assertDatabaseCount('booking_slots', 2);
        $this->post(route('management.bookings.store'), $data)->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('bookings', 1);

        $this->get(route('management', ['tab' => 'bookings', 'q' => $booking->number(), 'status' => 'confirmed']))
            ->assertOk()->assertSee($data['client_name'])->assertSee('Редактировать '.$booking->number());
        $this->get(route('management.bookings.edit', $booking))->assertOk()->assertSee($data['client_name']);
        $this->get(route('management', ['tab' => 'statistics', 'period' => 1, 'direction' => 'platform']))
            ->assertOk()->assertSee('250 ₽')->assertSee('PC');
        $this->get(route('management', ['tab' => 'statistics', 'direction' => 'services']))
            ->assertOk()->assertSee('Учёт дополнительных услуг пока не подключён.');

        $this->patch(route('management.bookings.update', $booking), array_replace($data, ['status' => 'cancelled', 'paid' => 0]))
            ->assertRedirect(route('management', ['tab' => 'bookings']));
        $this->assertDatabaseCount('booking_slots', 0);
        $this->post(route('management.bookings.store'), $data)->assertRedirect(route('management', ['tab' => 'bookings']));
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_card_demo_does_not_record_funds_and_both_staff_roles_see_pending_customer_bookings(): void
    {
        $member = User::factory()->create(['name' => 'Игрок демо']);
        $this->actingAs($member)->get(route('booking.checkout'))->assertOk()
            ->assertSee('Картой на сайте')->assertSee('без реквизитов и списания денег.');
        $this->get(route('management.bookings.notifications'))->assertForbidden();
        $this->post(route('booking.store'), $this->data(['payment_method' => 'card_demo', 'paid' => 1]))
            ->assertRedirect(route('cabinet'))->assertSessionHas('success');
        $booking = Booking::firstOrFail();
        $this->assertSame('card_demo', $booking->payment_method);
        $this->assertSame('pending', $booking->status);
        $this->assertSame(0, $booking->paid_amount);
        $this->assertNull($booking->paid_at);

        foreach (array_keys(config('pclube.staff')) as $email) {
            $staff = User::factory()->create(['email' => $email, 'staff_password_set_at' => now()]);
            $this->actingAs($staff)->get(route('management.bookings.notifications'))->assertOk()
                ->assertSee($booking->number())->assertSee($booking->sessionLabel())->assertSee('Ожидает');
        }

        $this->patch(route('management.bookings.update', $booking), $this->data([
            'client_name' => $member->name, 'status' => 'confirmed', 'payment_method' => 'card_demo', 'paid' => 0,
        ]))->assertRedirect(route('management', ['tab' => 'bookings']));
        $this->get(route('management.bookings.notifications'))->assertOk()->assertSee('Подтверждено');
        $this->assertSame(0, $booking->fresh()->paid_amount);
        $this->assertDatabaseHas('member_notifications', ['user_id' => $member->id, 'booking_id' => $booking->id, 'kind' => 'confirmed']);
    }

    public function test_overview_groups_todays_active_bookings_by_club_hour(): void
    {
        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $this->actingAs($manager);
        $day = Booking::clubNow()->format('Y-m-d');
        foreach (['confirmed' => '14:00', 'pending' => '14:30', 'cancelled' => '15:00'] as $status => $time) {
            $this->post(route('management.bookings.store'), $this->data([
                'client_name' => 'Игрок',
                'starts_at' => $day.'T'.$time,
                'status' => $status,
            ]))->assertRedirect(route('management', ['tab' => 'bookings']));
        }

        $response = $this->get(route('management'))->assertOk()->assertSee('Сеансы клуба');
        $this->assertSame(2, $response->viewData('overviewSeries')->get('14:00'));
        $this->assertSame(0, $response->viewData('overviewSeries')->get('15:00'));
    }

    private function data(array $overrides): array
    {
        return $overrides + [
            'platform' => 'PC',
            'duration' => 60,
            'starts_at' => Booking::clubNow()->addDay()->startOfDay()->addHours(10)->format('Y-m-d\TH:i'),
        ];
    }
}
