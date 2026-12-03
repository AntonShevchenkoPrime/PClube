<?php

namespace Tests\Feature;

use App\Models\GamesLibrary;
use App\Models\User;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GameManagementTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('employees')]
    public function test_staff_can_edit_and_hide_a_game_from_the_catalog(string $email): void
    {
        $this->seed(GameSeeder::class);
        $game = GamesLibrary::firstOrFail();
        $staff = User::factory()->create(['email' => $email, 'staff_password_set_at' => now()]);
        $this->actingAs($staff);

        $editor = route('games', ['edit' => $game->id]);
        $this->get(route('games'))->assertOk()->assertSee('club-quick-edit');
        $this->get($editor)->assertOk()->assertSee('id="quick-game-editor"', false)->assertSee($game->name);
        $this->from($editor)->put(route('management.games.update', $game), [
            'name' => '',
            'return_to' => 'catalog',
        ])->assertRedirect($editor)->assertSessionHasErrors('name');

        $this->put(route('management.games.update', $game), [
            'name' => $game->name,
            'category' => $game->category,
            'state' => 'Недоступна',
            'is_visible' => '0',
            'return_to' => 'catalog',
        ])->assertRedirect(route('games'))->assertSessionHas('success');

        $this->get(route('games'))->assertOk()->assertDontSee($game->name)->assertSee('Изменения игры сохранены.');
        $this->get(route('management.games.index'))->assertOk()->assertSee($game->name)->assertSee('Скрыта');
        $this->get(route('management', ['tab' => 'history']))->assertOk()
            ->assertSee($staff->name)->assertSee('Скрыта из каталога');

        $this->patch(route('management.games.visibility', $game), ['is_visible' => '1'])
            ->assertRedirect(route('management.games.index'));
        $this->get(route('games'))->assertOk()->assertSee($game->name);
    }

    public static function employees(): array
    {
        return [
            'admin' => ['anton.shevchenko.prime@gmail.com'],
            'manager' => ['efimsish@gmail.com'],
        ];
    }

    public function test_staff_can_add_and_remove_games_and_open_each_management_tab(): void
    {
        $staff = User::factory()->create([
            'email' => 'efimsish@gmail.com',
            'staff_password_set_at' => now(),
        ]);
        $this->actingAs($staff);

        foreach (['overview', 'bookings', 'halls', 'statistics', 'operations', 'history', 'users', 'system'] as $tab) {
            $this->get(route('management', ['tab' => $tab]))->assertOk()->assertSee('Центр управления');
        }

        $this->get(route('management.games.create'))->assertOk()->assertSee('class="club-file"', false);
        $this->post(route('management.games.store'), ['name' => 'Test Game', 'category' => 'PC', 'state' => 'Установлено'])
            ->assertRedirect(route('management.games.index'));
        $game = GamesLibrary::where('name', 'Test Game')->firstOrFail();
        $this->assertTrue($game->is_visible);
        $this->get(route('management.games.edit', $game))->assertOk()->assertSee('Test Game');
        $this->delete(route('management.games.destroy', $game))->assertRedirect(route('management.games.index'));
        $this->assertDatabaseMissing('games__libraries', ['id' => $game->id]);
        $this->assertDatabaseHas('game_activity', ['game' => 'Test Game', 'action' => 'Удалена']);
    }

    public function test_catalog_editing_and_visibility_updates_are_staff_only(): void
    {
        $this->seed(GameSeeder::class);
        $game = GamesLibrary::firstOrFail();
        $this->get(route('games', ['edit' => $game->id]))->assertOk()->assertDontSee('quick-game-editor');
        $this->actingAs(User::factory()->create());
        $this->get(route('games'))->assertOk()->assertDontSee('club-quick-edit');
        $this->get(route('management.games.edit', $game))->assertForbidden();
        $this->patch(route('management.games.visibility', $game), ['is_visible' => '0'])->assertForbidden();
        $this->delete(route('management.games.destroy', $game))->assertForbidden();
        $this->assertTrue($game->fresh()->is_visible);
    }
}
