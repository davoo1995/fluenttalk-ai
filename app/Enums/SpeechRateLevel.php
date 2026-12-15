<?php

namespace App\Enums;

enum SpeechRateLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case NativeSpeed = 'native';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Lento',
            self::Medium => 'Medio',
            self::NativeSpeed => 'Nativo',
        };
    }

    /** Multiplicador de velocidad usado para calcular el % del SSML rate. */
    public function ssmlRateMultiplier(): float
    {
        return match ($this) {
            self::Low => 0.75,
            self::Medium => 1.0,
            self::NativeSpeed => 1.15,
        };
    }

    /** Porcentaje de SSML <prosody rate="..."> ya formateado con signo, ej. "-25%". */
    public function ssmlRatePercent(): string
    {
        $percent = (int) round(($this->ssmlRateMultiplier() - 1.0) * 100);

        return ($percent >= 0 ? '+' : '').$percent.'%';
    }
}
