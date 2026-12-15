<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionMode;
use App\Enums\InstructorGender;
use App\Enums\InstructorPersonality;
use App\Enums\ResponseStyle;
use App\Enums\SpeechRateLevel;
use App\Enums\UserProfile;
use App\Models\Topic;

class HomeController extends Controller
{
    /** Pantalla de Inicio: configurar tema, instructor y modo antes de empezar a hablar. */
    public function index()
    {
        return view('home', [
            'topics' => Topic::orderBy('category')->orderBy('name')->get(),
            'profiles' => UserProfile::cases(),
            'responseStyles' => ResponseStyle::cases(),
            'genders' => InstructorGender::cases(),
            'personalities' => InstructorPersonality::cases(),
            'rates' => SpeechRateLevel::cases(),
            'correctionModes' => CorrectionMode::cases(),
        ]);
    }
}
