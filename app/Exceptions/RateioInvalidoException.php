<?php

namespace App\Exceptions;

use DomainException;

/**
 * Regra de rateio que não fecha 100% ou com beneficiário inválido (D11, D13).
 */
class RateioInvalidoException extends DomainException {}
