<?php

namespace App\Services\Payments;

use RuntimeException;

/** Falha ao falar com o provedor de pagamento. A mensagem é segura para exibir ao jogador. */
class PaymentException extends RuntimeException {}
