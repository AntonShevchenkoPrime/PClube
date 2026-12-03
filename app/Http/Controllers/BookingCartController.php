<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GamesLibrary;
use App\Services\HallLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingCartController extends Controller
{
    public function show(Request $request): View
    {
        $draft = $request->session()->get('booking_cart.seat');
        $bundle = (bool) $request->session()->get('booking_cart.bundle', false);
        $game = isset($draft['game_id']) ? GamesLibrary::where('is_visible', true)->find($draft['game_id']) : null;

        return view('booking-cart', [
            'draft' => $draft,
            'bundle' => $bundle,
            'game' => $game,
            'seatAmount' => $draft ? intdiv(config("booking.platforms.{$draft['platform']}.hourly") * $draft['duration'], 60) : 0,
            'bundleAmount' => config('booking.bundle_price'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $draft = $request->validate([
            'platform' => ['required', Rule::in(array_keys(config('booking.platforms')))],
            'seat' => 'required|integer|min:1',
            'duration' => ['required', 'integer', Rule::in(array_keys(config('booking.durations')))],
            'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'game_id' => 'nullable|integer',
            'payment_method' => ['nullable', Rule::in(array_keys(Booking::PAYMENT_METHODS))],
        ]);
        if (! in_array((int) $draft['seat'], HallLayout::seats($draft['platform']), true)
            || isset(HallLayout::disabled($draft['platform'])[$draft['seat']])) {
            throw ValidationException::withMessages(['starts_at' => 'Выберите доступное место на схеме.']);
        }

        $request->session()->put('booking_cart.seat', $draft);

        return to_route('cart')->with('success', 'Игровое место добавлено в корзину.');
    }

    public function removeSeat(Request $request): RedirectResponse
    {
        $request->session()->forget('booking_cart.seat');

        return to_route('cart')->with('success', 'Игровое место удалено из корзины.');
    }

    public function bundle(Request $request): RedirectResponse
    {
        $request->validate(['include_bundle' => 'required|boolean']);
        if ($request->boolean('include_bundle') && $request->session()->has('booking_cart.seat')) {
            $request->session()->put('booking_cart.bundle', true);
        } else {
            $request->session()->forget('booking_cart.bundle');
        }

        return to_route('cart');
    }
}
