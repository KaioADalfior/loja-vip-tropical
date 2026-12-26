<?php

namespace App\Contracts\Integrations;

/** Algo que pode ser pago pelo provedor de pagamento (hoje: recargas de créditos). */
interface Payable
{
    /** Código único enviado ao provedor (order_nsu). */
    public function paymentCode(): string;

    /** @return list<array{description: string, price: int, quantity: int}> preços em centavos */
    public function paymentItems(): array;

    public function paymentTotalCents(): int;

    /** @return array{name?: string, email?: string} */
    public function paymentCustomer(): array;
}
