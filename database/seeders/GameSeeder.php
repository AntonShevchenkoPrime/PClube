<?php

namespace Database\Seeders;

use App\Models\GamesLibrary;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            ['Counter-Strike 2', 'PC', 'Тактический командный шутер.'],
            ['Cyberpunk 2077', 'PC, PS5', 'Ролевая игра в мире будущего.'],
            ['EA Sports FC 25', 'PC, PS5', 'Футбольный симулятор.'],
            ['Gran Turismo 7', 'PS5', 'Автосимулятор.'],
            ['Beat Saber', 'VR', 'Музыкальная игра в виртуальной реальности.'],
            ['Half-Life: Alyx', 'VR', 'Приключенческий шутер в виртуальной реальности.'],
        ];

        foreach ($games as [$name, $category, $description]) {
            GamesLibrary::firstOrCreate(['name' => $name], [
                'category' => $category,
                'tag' => 'Доступно',
                'description' => $description,
                'state' => 'Установлено',
            ]);
        }
    }
}
