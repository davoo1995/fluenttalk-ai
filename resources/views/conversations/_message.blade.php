@php $isInstructor = $message['role'] === 'instructor'; @endphp
<div class="message-bubble flex {{ $isInstructor ? 'justify-start' : 'justify-end' }}" data-message-id="{{ $message['id'] }}">
    <div class="max-w-[80%] rounded-2xl px-4 py-3 text-sm {{ $isInstructor ? 'bg-slate-200 text-slate-900' : 'bg-indigo-600 text-white' }}">
        <p class="subtitle-text">{{ $message['text'] }}</p>

        @if (!empty($message['translation']))
            <p class="translation-text mt-1 text-xs italic opacity-75">{{ $message['translation'] }}</p>
        @endif

        @if (!empty($message['correction']))
            <div class="mt-2 rounded-lg px-3 py-2 text-xs {{ $message['correction']['had_error'] ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                @if ($message['correction']['had_error'])
                    <p>❌ {{ $message['correction']['original'] }}</p>
                    <p class="font-semibold">✅ {{ $message['correction']['corrected'] }}</p>
                    @if (!empty($message['correction']['explanation']))
                        <p class="mt-1">{{ $message['correction']['explanation'] }}</p>
                    @endif
                @else
                    <p>✅ Correcto, buen trabajo.</p>
                @endif
            </div>
        @endif

        @if (!empty($message['evaluation']))
            <div class="mt-2 flex flex-wrap gap-1 text-xs">
                <span class="rounded-full bg-white/60 px-2 py-0.5">Gramática: {{ $message['evaluation']['grammar'] }}/10</span>
                <span class="rounded-full bg-white/60 px-2 py-0.5">Pronunciación: {{ $message['evaluation']['pronunciation'] }}/10</span>
                <span class="rounded-full bg-white/60 px-2 py-0.5">Fluidez: {{ $message['evaluation']['fluency'] }}/10</span>
                <span class="rounded-full bg-white/60 px-2 py-0.5">Vocabulario: {{ $message['evaluation']['vocabulary'] }}/10</span>
            </div>
        @endif

        @if (!empty($message['pronunciation_words']))
            <div class="mt-2 flex flex-wrap gap-1 text-xs">
                @foreach ($message['pronunciation_words'] as $word)
                    @php $score = $word['user_score'] ?? 0; @endphp
                    <span class="rounded px-1.5 py-0.5 {{ $score >= 80 ? 'bg-emerald-100 text-emerald-900' : ($score >= 60 ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900') }}"
                          title="{{ $score }}/100">{{ $word['word'] ?? '' }}</span>
                @endforeach
            </div>
        @endif

        @if (!empty($message['audio_url']))
            <button type="button" class="play-audio mt-2 text-xs underline opacity-75" data-audio-url="{{ $message['audio_url'] }}">🔊 Escuchar</button>
        @endif
    </div>
</div>
