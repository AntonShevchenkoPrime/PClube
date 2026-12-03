<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MemberNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_preview_halls_then_select_a_specific_station(): void
    {
        $this->get(route('booking'))->assertOk()
            ->assertSee('Выберите платформу')->assertSee('VR Lab')->assertSee('Console Lounge');
        $this->get(route('booking', ['platform' => 'PC']))->assertOk()
            ->assertSee('Выберите зал')->assertSee('Cyber Arena')->assertSee('Pro Sector');
        $this->get(route('booking', ['platform' => 'PC', 'preview_platform' => 'PC', 'preview_type' => 'vip']))
            ->assertOk()->assertSee('booking-plan-preview')->assertSee('VIP-лаунж');

        $this->get(route('booking', ['platform' => 'PC', 'type' => 'vip', 'seat' => 13]))
            ->assertOk()->assertSee('Выберите место')->assertSee('PC-13 · Свободно')->assertSee(route('booking.checkout'));
        $this->get(route('booking.checkout', ['platform' => 'PC', 'seat' => 13]))
            ->assertRedirect(route('login'));
    }

    public function test_cart_items_can_be_removed_independently_and_checkout_persists_the_bundle_once(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = [
            'platform' => 'PC',
            'seat' => 13,
            'duration' => 60,
            'starts_at' => Booking::clubNow()->addDay()->startOfDay()->addHours(10)->format('Y-m-d\TH:i'),
        ];

        $this->get(route('cart'))->assertOk()->assertSee('Корзина пуста');
        $this->post(route('cart.seat.store'), $draft)->assertRedirect(route('cart'));
        $this->patch(route('cart.bundle'), ['include_bundle' => 1])->assertRedirect(route('cart'));
        $this->get(route('cart'))->assertOk()->assertSee('PC-13')->assertSee('Геймерский набор')->assertSee('640 ₽');
        $this->assertDatabaseCount('booking_slots', 0);
        $this->delete(route('cart.seat.destroy'))->assertRedirect(route('cart'));
        $this->get(route('cart'))->assertOk()->assertSee('Удалить набор')->assertDontSee('Оформить бронь');
        $this->patch(route('cart.bundle'), ['include_bundle' => 0])->assertRedirect(route('cart'));
        $this->get(route('cart'))->assertOk()->assertSee('Корзина пуста');

        $this->post(route('cart.seat.store'), $draft)->assertRedirect(route('cart'));
        $this->patch(route('cart.bundle'), ['include_bundle' => 1])->assertRedirect(route('cart'));
        $this->post(route('booking.store'), ['from_cart' => 1, 'payment_method' => 'club', 'amount' => 1])
            ->assertRedirect(route('cabinet'));
        $this->assertDatabaseHas('bookings', ['seat' => 13, 'bundle_amount' => 390, 'amount' => 640]);
        $this->get(route('cart'))->assertOk()->assertSee('Корзина пуста');
        $this->post(route('booking.store'), ['from_cart' => 1])->assertRedirect(route('cart'));
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_staff_confirmation_is_visible_in_customer_history_and_only_notifies_once(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('booking.store'), [
            'platform' => 'PC', 'seat' => 1, 'duration' => 60,
            'starts_at' => Booking::clubNow()->addDay()->startOfDay()->addHours(10)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('cabinet'));
        $booking = Booking::firstOrFail();
        $action = route('management.bookings.confirm', $booking);
        $this->patch($action)->assertForbidden();

        $manager = User::factory()->create(['email' => 'efimsish@gmail.com', 'staff_password_set_at' => now()]);
        $this->actingAs($manager)->get(route('management', ['tab' => 'bookings']))->assertOk()->assertSee($action);
        $this->patch($action)->assertRedirect()->assertSessionHas('success');
        $this->patch($action)->assertRedirect()->assertSessionHasErrors('booking');

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame(1, MemberNotification::where('booking_id', $booking->id)->where('kind', 'confirmed')->count());
        $this->actingAs($member)->get(route('cabinet'), ['X-PClube-Live' => '1'])->assertOk()
            ->assertSee($booking->number())->assertSee('Подтверждено');
        $this->get(route('cabinet', ['tab' => 'notifications']), ['X-PClube-Live' => '1'])->assertOk()
            ->assertSee('Бронь подтверждена');
    }
}
