<?php

namespace App\Enums;

enum CorrectionMode: string
{
    case Strict = 'strict';
    case Balanced = 'balanced';
    case Natural = 'natural';

    public function label(): string
    {
        return match ($this) {
            self::Strict => 'Estricto',
            self::Balanced => 'Balanceado',
            self::Natural => 'Natural',
        };
    }

    /** Texto que se inserta en el system prompt de la IA describiendo esta regla. */
    public function promptRule(): string
    {
        return match ($this) {
            self::Strict => 'correct every grammar/vocabulary mistake in the student\'s last message.',
            self::Balanced => 'correct only mistakes that affect understanding.',
            self::Natural => 'keep the conversation flowing; only correct clear, important mistakes.',
        };
    }
}
