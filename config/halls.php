<?php

return [
    'address' => 'Саратов, Волжская, 28',
    'platforms' => [
        'PC' => [
            'label' => 'Компьютеры', 'standard' => 12, 'vip' => 6, 'columns' => 4, 'vip_columns' => 3,
            'vip_name' => 'Pro Sector', 'icon' => 'halls', 'image' => 'cyber-arena.jpg',
            'standard_features' => ['Индивидуальное игровое место'],
            'vip_features' => ['Расширенный стол', 'Больше пространства между компьютерами', 'Увеличенная зона для кресла'],
        ],
        'PS5' => [
            'label' => 'Консоли', 'standard' => 6, 'vip' => 2, 'columns' => 3, 'vip_columns' => 2,
            'vip_name' => 'Console VIP', 'icon' => 'games', 'image' => 'console-lounge.jpg',
            'standard_features' => ['Индивидуальная консольная зона'],
            'vip_features' => ['Просторная зона с диваном', 'Больше расстояние между игровыми зонами'],
        ],
        'VR' => [
            'label' => 'Виртуальная реальность', 'standard' => 4, 'vip' => 2, 'columns' => 2, 'vip_columns' => 2,
            'vip_name' => 'VR Private', 'icon' => 'vr', 'image' => 'vr-lab.jpg',
            'standard_features' => ['Индивидуальная зона виртуальной реальности'],
            'vip_features' => ['Увеличенная свободная зона для движения', 'Отдельное место для отдыха'],
        ],
    ],
    // Platform and seat number => station-specific hardware or an out-of-service reason.
    'stations' => [],
    'disabled' => [],
];
