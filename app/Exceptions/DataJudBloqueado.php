<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * O DataJud bloqueou ou recusou as consultas (limite de requisições ou chave inválida). A rodada para na hora, sem insistir.
 */
class DataJudBloqueado extends RuntimeException {}
