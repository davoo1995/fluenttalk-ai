<?php

namespace App\Exceptions;

use RuntimeException;

/** Una llamada a Azure OpenAI o Azure Speech falló o devolvió una respuesta inesperada. */
class AiServiceException extends RuntimeException {}
