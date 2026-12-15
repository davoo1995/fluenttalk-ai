<?php

namespace App\Enums;

enum InstructorPersonality: string
{
    case FriendlyTeacher = 'friendlyTeacher';
    case Coworker = 'coworker';
    case Interviewer = 'interviewer';
    case BusinessClient = 'businessClient';
    case CasualFriend = 'casualFriend';

    public function label(): string
    {
        return match ($this) {
            self::FriendlyTeacher => 'Profesor amigable',
            self::Coworker => 'Compañero de trabajo',
            self::Interviewer => 'Entrevistador',
            self::BusinessClient => 'Cliente de negocios',
            self::CasualFriend => 'Amigo para conversación casual',
        };
    }
}
