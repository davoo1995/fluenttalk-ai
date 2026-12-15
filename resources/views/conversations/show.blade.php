@extends('layouts.app')

@section('title', $conversation->topic_name.' · FluentTalk AI')

@section('content')
    @unless ($azureConfigured)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            El administrador todavía no cargó las llaves de Azure OpenAI / Azure Speech en Configuración —
            la conversación no va a funcionar hasta que estén listas.
        </div>
    @endunless

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold">{{ $conversation->topic_category }} · {{ $conversation->topic_name }}</h1>
            <p class="text-xs text-slate-500">
                Perfil {{ $conversation->profile->label() }} · Instructor {{ $conversation->instructor_gender->label() }} ·
                Velocidad {{ $conversation->speech_rate->label() }} · Corrección {{ $conversation->correction_mode->label() }}
            </p>
        </div>
        <div class="flex gap-2 text-xs">
            <button type="button" data-toggle="subtitles" class="rounded-full border border-slate-300 px-3 py-1">Subtítulos</button>
            @if ($conversation->profile->supportsTranslation())
                <button type="button" data-toggle="translation" class="rounded-full border border-slate-300 px-3 py-1">Traducción</button>
            @endif
        </div>
    </div>

    <div id="conversation-app"
         data-conversation-id="{{ $conversation->id }}"
         data-empty="{{ $conversation->messages->isEmpty() ? '1' : '0' }}"
         data-first-turn-url="{{ route('conversations.first-turn', $conversation) }}"
         data-turn-url="{{ route('conversations.turns.store', $conversation) }}"
         data-subtitles-on="{{ $conversation->subtitles_on ? '1' : '0' }}"
         data-translation-on="{{ $conversation->translation_on ? '1' : '0' }}"
         class="mt-4">

        <div id="chat-error" class="mb-3 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800"></div>

        <div id="chat-messages" class="flex flex-col gap-3">
            @foreach ($conversation->messages as $message)
                @include('conversations._message', ['message' => [
                    'id' => $message->id,
                    'role' => $message->role->value,
                    'text' => $message->text,
                    'translation' => $message->translation,
                    'audio_url' => $message->audioUrl(),
                    'pronunciation_words' => $message->pronunciation_words,
                    'correction' => $message->hasCorrection() ? [
                        'original' => $message->correction_original,
                        'corrected' => $message->correction_corrected,
                        'explanation' => $message->correction_explanation,
                        'had_error' => $message->correctionHadError(),
                    ] : null,
                    'evaluation' => $message->hasEvaluation() ? [
                        'grammar' => $message->eval_grammar,
                        'pronunciation' => $message->eval_pronunciation,
                        'fluency' => $message->eval_fluency,
                        'vocabulary' => $message->eval_vocabulary,
                    ] : null,
                ]])
            @endforeach
        </div>

        <div id="chat-loading" class="mt-3 hidden text-center text-sm text-slate-400">El instructor está pensando…</div>

        <div class="sticky bottom-4 mt-6 flex justify-center">
            <button id="record-btn" type="button"
                    class="flex h-20 w-20 select-none items-center justify-center rounded-full bg-indigo-600 text-3xl text-white shadow-lg active:scale-95">
                🎙️
            </button>
        </div>
        <p class="mt-2 text-center text-xs text-slate-400">Mantén presionado para hablar, suelta para enviar.</p>
    </div>

    <audio id="tts-player" class="hidden"></audio>
@endsection
