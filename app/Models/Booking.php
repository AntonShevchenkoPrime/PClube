<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    public const STATUSES = [
        'pending' => 'Ожидает',
        'confirmed' => 'Подтверждено',
        'cancelled' => 'Отменено',
    ];

    public const PAYMENT_METHODS = [
        'club' => 'Оплата в клубе',
        'card_demo' => 'Картой · демо без списания',
    ];

    public const PAYMENT_CHANNELS = [
        'cash' => 'Наличные',
        'terminal' => 'Карта через терминал',
        'sbp' => 'СБП',
        'bank_card' => 'Банковская карта',
    ];

    protected $fillable = [
        'user_id', 'game_id', 'game_name', 'client_name', 'phone', 'platform', 'hall', 'seat',
        'starts_at', 'duration', 'amount', 'bundle_amount', 'paid_amount', 'paid_at', 'status', 'payment_method', 'payment_channel', 'payment_bank',
    ];

    protected $casts = ['starts_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime'];

    public static function clubNow(): Carbon
    {
        return now(config('booking.timezone'));
    }

    public function number(): string
    {
        return sprintf('BK-%06d', $this->id);
    }

    public function seatCode(): string
    {
        return sprintf('%s-%02d', $this->platform, $this->seat);
    }

    public function paymentLabel(): string
    {
        if ($this->paid_amount > 0 && isset(self::PAYMENT_CHANNELS[$this->payment_channel])) {
            $origin = $this->payment_method === 'club' ? 'В клубе · ' : '';

            return $origin.self::PAYMENT_CHANNELS[$this->payment_channel].($this->payment_bank ? ' · '.$this->payment_bank : '');
        }

        return self::PAYMENT_METHODS[$this->payment_method] ?? 'Способ оплаты не указан';
    }

    public function isFinished(): bool
    {
        return $this->status === 'confirmed' && $this->starts_at->addMinutes($this->duration)->lte(now());
    }

    public function sessionLabel(): string
    {
        $start = $this->starts_at->setTimezone(config('booking.timezone'));

        return $start->format('d.m.Y · H:i').'–'.$start->addMinutes($this->duration)->format('H:i');
    }
}
