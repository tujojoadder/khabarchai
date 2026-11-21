<?php

namespace App\Services;

use App\Library\SslCommerz\SslCommerzNotification;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymentReconciliationService
{
    public function reconcile(Order $order): bool
    {
        $data = Http::connectTimeout(10)->timeout(25)->get(
            config('sslcommerz.apiDomain').config('sslcommerz.apiUrl.transaction_status'), [
                'tran_id' => $order->transaction_id,
                'store_id' => config('sslcommerz.apiCredentials.store_id'),
                'store_passwd' => config('sslcommerz.apiCredentials.store_password'),
                'format' => 'json',
            ])->throw()->json();
        if (($data['APIConnect'] ?? null) !== 'DONE') {
            throw new RuntimeException('Gateway transaction query not confirmed');
        }
        foreach (($data['element'] ?? []) as $entry) {
            if (! in_array($entry['status'] ?? '', ['VALID', 'VALIDATED'], true) || empty($entry['val_id'])) {
                continue;
            }
            $gateway = app(SslCommerzNotification::class);
            if ($gateway->orderValidate($entry, $order->transaction_id, $order->payableAmount(), 'BDT') !== true) {
                continue;
            }
            app(OrderPaymentService::class)->markPaid($order, $gateway->getValidationData(), 'reconcile');

            return true;
        }

        return false;
    }
}
