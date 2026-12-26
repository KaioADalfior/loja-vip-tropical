<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/** Disparado UMA vez quando o pagamento de um pedido é confirmado. */
class OrderPaid
{
    use Dispatchable;

    public function __construct(public Order $order) {}
}
