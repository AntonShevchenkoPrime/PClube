<?php

namespace App\Http\Controllers;

use App\Services\ClubActivity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClubOperationsController extends Controller
{
    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate(['opening_amount' => 'required|integer|min:0|max:10000000']);
        try {
            DB::transaction(function () use ($request, $data): void {
                $id = DB::table('club_shifts')->insertGetId([
                    'open_key' => 1,
                    'opened_by' => $request->user()->name,
                    'opening_amount' => $data['opening_amount'],
                    'opened_at' => now(),
                ]);
                ClubActivity::record($request->user(), 'Смены', "Смена №{$id}", 'Смена открыта');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['opening_amount' => 'В клубе уже открыта смена.']);
        }

        return $this->done('Смена открыта.');
    }

    public function close(Request $request, int $shift): RedirectResponse
    {
        $data = $request->validate(['closing_amount' => 'required|integer|min:0|max:10000000']);
        DB::transaction(function () use ($request, $shift, $data): void {
            $changed = DB::table('club_shifts')->where('id', $shift)->where('open_key', 1)->update([
                'open_key' => null,
                'closed_by' => $request->user()->name,
                'closing_amount' => $data['closing_amount'],
                'closed_at' => now(),
            ]);
            if (! $changed) {
                throw ValidationException::withMessages(['closing_amount' => 'Эта смена уже закрыта.']);
            }

            ClubActivity::record($request->user(), 'Смены', "Смена №{$shift}", 'Смена закрыта');
        }, 3);

        return $this->done('Смена закрыта.');
    }

    public function topUp(Request $request): RedirectResponse
    {
        $data = $request->validate(['amount' => 'required|integer|min:1|max:10000000', 'note' => 'required|string|max:255']);
        DB::transaction(function () use ($request, $data): void {
            $shift = DB::table('club_shifts')->where('open_key', 1)->lockForUpdate()->first();
            if (! $shift) {
                throw ValidationException::withMessages(['amount' => 'Сначала откройте смену.']);
            }
            DB::table('club_fund_entries')->insert([
                'shift_id' => $shift->id, 'actor' => $request->user()->name,
                'amount' => $data['amount'], 'note' => $data['note'], 'created_at' => now(),
            ]);
            ClubActivity::record($request->user(), 'Средства', "Смена №{$shift->id}", 'Пополнение кассы: '.$data['amount'].' ₽');
        }, 3);

        return $this->done('Пополнение записано.', 'funds');
    }

    private function done(string $message, string $section = 'shifts'): RedirectResponse
    {
        return to_route('management', ['tab' => 'operations', 'section' => $section])->with('success', $message);
    }
}
