<?php

namespace App\Enums;

enum UserProfile: string
{
    case Basic = 'basic';
    case Advanced = 'advanced';
    case Expert = 'expert';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Básico',
            self::Advanced => 'Avanzado',
            self::Expert => 'Experto',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Basic => 'El instructor siempre pregunta y tú respondes.',
            self::Advanced => 'Conversación bidireccional: tú también puedes preguntarle al instructor sobre gramática, vocabulario, etc.',
            self::Expert => 'Todo lo de Avanzado, más traducción al español activable y elección de estilo de respuesta del instructor.',
        };
    }

    public function supportsTranslation(): bool
    {
        return $this === self::Expert;
    }
}
