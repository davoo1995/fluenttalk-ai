<?php

namespace App\Enums;

enum InstructorGender: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Hombre',
            self::Female => 'Mujer',
        };
    }

    /** Nombre de voz neural de Azure Speech usado en el SSML. */
    public function azureVoiceName(): string
    {
        return match ($this) {
            self::Male => 'en-US-GuyNeural',
            self::Female => 'en-US-AriaNeural',
        };
    }
}
