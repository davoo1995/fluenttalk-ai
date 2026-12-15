<?php

namespace App\Exceptions;

use RuntimeException;

/** Las llaves de Azure (OpenAI o Speech) no están cargadas todavía en la configuración del admin. */
class NotConfiguredException extends RuntimeException {}
