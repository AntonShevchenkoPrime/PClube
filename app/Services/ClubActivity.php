<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ClubActivity
{
    public static function record(User $actor, string $section, string $subject, string $action): void
    {
        DB::table('club_activity')->insert([
            'actor' => $actor->name,
            'section' => $section,
            'subject' => $subject,
            'action' => $action,
            'created_at' => now(),
        ]);
    }

    public static function records(): Builder
    {
        $games = DB::table('game_activity')
            ->select('id', 'actor', 'game as subject', 'action', 'created_at')
            ->selectRaw('? as section', ['Игры']);

        return DB::query()->fromSub(
            DB::table('club_activity')->select('id', 'actor', 'subject', 'action', 'created_at', 'section')->unionAll($games),
            'activity',
        )->orderByDesc('created_at')->orderByDesc('id');
    }
}
