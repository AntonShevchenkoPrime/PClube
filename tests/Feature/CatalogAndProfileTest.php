<?php

namespace Tests\Feature;

use App\Models\GamesLibrary;
use App\Models\User;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_displays_six_games_with_platforms_and_placeholders(): void
    {
        $this->seed(GameSeeder::class);
        $this->seed(GameSeeder::class);
        $this->assertDatabaseCount('games__libraries', 6);

        $page = $this->get(route('games'))->assertOk();
        foreach ([
            'Counter-Strike 2' => 'pc',
            'Cyberpunk 2077' => 'pc, ps5',
            'EA Sports FC 25' => 'pc, ps5',
            'Gran Turismo 7' => 'ps5',
            'Beat Saber' => 'vr',
            'Half-Life: Alyx' => 'vr',
        ] as $title => $platforms) {
            $page->assertSee($title)
                ->assertSee('data-name="'.strtolower($title).'" data-category="'.$platforms.'"', false);
        }

        $page->assertSee('game-art-placeholder')->assertDontSee('images/counter-strike-2.jpg');
        $this->assertSame(6, GamesLibrary::whereNull('image')->count());
        $this->get(route('start'))->assertOk()->assertSee('images/pclube-hero.png')->assertSee('@font-face', false);
    }

    public function test_profile_photo_is_private_and_can_be_replaced(): void
    {
        Storage::fake('local');
        $this->get(route('cabinet.avatar.show'))->assertRedirect(route('login'));
        $this->post(route('cabinet.avatar.update'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('cabinet.avatar.show'))->assertNotFound();
        $this->from(route('cabinet', ['tab' => 'settings']))
            ->post(route('cabinet.avatar.update'), ['avatar' => UploadedFile::fake()->create('file.txt')])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar_path);

        $this->post(route('cabinet.avatar.update'), ['avatar' => UploadedFile::fake()->image('first.png')])
            ->assertRedirect(route('cabinet', ['tab' => 'settings']));
        $first = $user->fresh()->avatar_path;
        Storage::disk('local')->assertExists($first);

        $this->post(route('cabinet.avatar.update'), ['avatar' => UploadedFile::fake()->image('second.jpg')])
            ->assertRedirect(route('cabinet', ['tab' => 'settings']));
        $replacement = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $replacement);
        Storage::disk('local')->assertExists($replacement);
        Storage::disk('local')->assertMissing($first);

        $this->actingAs($user->fresh())->get(route('cabinet', ['tab' => 'settings']))->assertOk()
            ->assertSee('Фотография обновлена.')
            ->assertSee(route('cabinet.avatar.show'));
        $this->get(route('cabinet.avatar.show'))->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertHeader('x-content-type-options', 'nosniff');
    }
}
