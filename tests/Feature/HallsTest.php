<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HallsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_platforms_show_their_standard_and_vip_floor_plans(): void
    {
        foreach ([
            ['PC', 'Cyber Arena', 12, 13, 'Pro Sector', 6],
            ['PS5', 'Console Lounge', 6, 7, 'Console VIP', 2],
            ['VR', 'VR Lab', 4, 5, 'VR Private', 2],
        ] as [$platform, $room, $count, $firstVip, $vipName, $vipCount]) {
            $standard = $this->get(route('halls', ['platform' => $platform]))->assertOk()
                ->assertSee($room)->assertSee("Мест: {$count}")->assertSee('Окна')
                ->assertSee('Ресепшен')->assertSee('Диваны')->assertSee('Вход / выход')->assertDontSee('RTX 4070');
            $standard->assertDontSee("{$platform}-".sprintf('%02d', $firstVip).' · Свободно');
            $this->get(route('halls', ['platform' => $platform, 'type' => 'vip', 'seat' => $firstVip]))
                ->assertOk()->assertSee($vipName)->assertSee("Мест: {$vipCount}")->assertSee('hall-plan-vip')->assertSee("{$platform}-".sprintf('%02d', $firstVip))
                ->assertSee('Забронировать')->assertSee('Оборудование и условия');
        }
    }

    public function test_customer_can_book_selected_vip_seat_and_cannot_double_book_it(): void
    {
        config([
            'halls.disabled.PC' => [14 => 'Техническое обслуживание'],
            'halls.stations.PC.13.equipment' => 'Комплектация тестового места 13',
        ]);
        $start = Booking::clubNow()->addDay()->startOfDay()->addHours(10)->format('Y-m-d\TH:i');
        $params = ['platform' => 'PC', 'seat' => 13, 'duration' => 120, 'starts_at' => $start];

        $this->get(route('halls', $params + ['type' => 'vip']))
            ->assertOk()->assertSee('PC-13 · Свободно')->assertSee('Забронировать')->assertSee('Комплектация тестового места 13')->assertSee('Оборудование и условия');
        $this->get(route('halls', array_replace($params, ['type' => 'vip', 'seat' => 14])))
            ->assertOk()->assertSee('PC-14 · Отключено')->assertSee('Техническое обслуживание')
            ->assertDontSee('Комплектация тестового места 13')
            ->assertDontSee('Забронировать');

        $this->actingAs(User::factory()->create())->get(route('booking', $params))
            ->assertOk()->assertSee('Pro Sector · PC-13')->assertSee('name="seat" value="13"', false)
            ->assertSee($start);
        $this->post(route('booking.store'), $params)->assertRedirect(route('cabinet'));
        $this->assertDatabaseHas('bookings', ['platform' => 'PC', 'hall' => 'Pro Sector', 'seat' => 13, 'amount' => 500]);

        $overlap = array_replace($params, [
            'starts_at' => Booking::clubNow()->addDay()->startOfDay()->addHours(11)->format('Y-m-d\TH:i'),
        ]);
        $this->get(route('halls', $overlap + ['type' => 'vip']))->assertOk()->assertSee('PC-13 · Занято')->assertSee('class="hall-seat hall-busy "', false)->assertSee('id="hall-availability" data-live-section', false)->assertDontSee('Забронировать');
        $this->post(route('booking.store'), $overlap)->assertSessionHasErrors('starts_at');
        $this->post(route('booking.store'), array_replace($params, ['seat' => 14]))->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('bookings', 1);
    }
}
