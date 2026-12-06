<?php

namespace App\Services;

use App\Models\User;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    private function configure(): void
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createQrisSnapToken(string $orderId, int $amount, User $user, ?string $finishUrl = null): string
    {
        $this->configure();

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'enabled_payments' => ['other_qris'],
            'callbacks' => [
                'finish' => $finishUrl ?: route('riwayat'),
            ],
        ];

        return Snap::getSnapToken($params);
    }

    public function getTransactionStatus(string $orderId): object
    {
        $this->configure();

        return (object) Transaction::status($orderId);
    }
}
