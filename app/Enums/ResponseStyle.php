<?php

namespace App\Enums;

enum ResponseStyle: string
{
    case Tutor = 'tutor';
    case Native = 'native';

    public function label(): string
    {
        return match ($this) {
            self::Tutor => 'Tutor',
            self::Native => 'Nativo',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Tutor => 'Siempre explica completo cuando le preguntas algo, como una clase.',
            self::Native => 'Responde con naturalidad conversacional, sin explicaciones largas salvo que se pidan.',
        };
    }
}
