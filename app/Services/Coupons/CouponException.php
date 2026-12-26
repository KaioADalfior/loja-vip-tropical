<?php

namespace App\Services\Coupons;

use RuntimeException;

/** Cupom que não pode ser usado nesta compra. A mensagem é mostrada ao jogador. */
class CouponException extends RuntimeException {}
