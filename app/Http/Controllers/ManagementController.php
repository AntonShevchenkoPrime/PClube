<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingReports;
use App\Services\ClubActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ManagementController extends Controller
{
    public function __invoke(Request $request, BookingReports $reports): View
    {
        $tab = $request->query('tab', 'overview');
        abort_unless(is_string($tab) && in_array($tab, [
            'overview', 'bookings', 'halls', 'statistics', 'operations', 'history', 'users', 'system',
        ], true), 404);

        $data = match ($tab) {
            'overview' => $reports->overview(),
            'bookings' => $reports->bookings($request),
            'statistics' => $reports->statistics($request),
            'history' => $this->history($request),
            'users' => $this->people($request),
            'operations' => $this->operations($request),
            'system' => ['databaseAvailable' => DB::selectOne('SELECT 1') !== null],
            default => [],
        };

        return view('management.center', ['tab' => $tab] + $data);
    }

    private function history(Request $request): array
    {
        $category = $request->string('category')->toString();
        $activity = ClubActivity::records()->when($category !== '', fn ($query) => $query->where('section', $category))
            ->paginate(20)->withQueryString();

        return compact('activity', 'category');
    }

    private function people(Request $request): array
    {
        $people = $request->query('people') === 'staff' ? 'staff' : 'users';
        $roster = config('pclube.staff') + DB::table('staff_invites')->orderBy('id')->pluck('role', 'email')->all();
        $emailColumn = DB::raw('LOWER(email)');

        if ($people === 'staff') {
            $staffAccounts = User::whereIn($emailColumn, array_keys($roster))->get()->keyBy(fn (User $account) => strtolower($account->email));

            return compact('people', 'roster', 'staffAccounts');
        }

        return [
            'people' => $people,
            'accounts' => User::whereNotIn($emailColumn, array_keys($roster))->orderByDesc('id')->paginate(20)->withQueryString(),
        ];
    }

    private function operations(Request $request): array
    {
        $section = $request->query('section', 'shifts');

        return match ($section) {
            'funds' => [
                'section' => 'funds',
                'activeShift' => DB::table('club_shifts')->where('open_key', 1)->first(),
                'funds' => DB::table('club_fund_entries')->orderByDesc('id')->paginate(20)->withQueryString(),
            ],
            'payments' => [
                'section' => 'payments',
                'payments' => Booking::where('paid_amount', '>', 0)->orderByDesc('paid_at')->orderByDesc('id')
                    ->paginate(20)->withQueryString(),
            ],
            default => [
                'section' => 'shifts',
                'activeShift' => DB::table('club_shifts')->where('open_key', 1)->first(),
                'shifts' => DB::table('club_shifts')->orderByDesc('id')->paginate(20)->withQueryString(),
            ],
        };
    }
}
