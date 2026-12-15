@extends('layouts.app')

@section('title', 'Inicio · FluentTalk AI')

@section('content')
    <h1 class="text-xl font-semibold">Configura tu conversación</h1>
    <p class="mt-1 text-sm text-slate-500">Elige tema, instructor y modo antes de empezar a hablar.</p>

    <form method="POST" action="{{ route('conversations.store') }}" class="mt-6 space-y-6" x-data="{ profile: 'basic', topicId: '{{ $topics->first()?->id }}' }">
        @csrf

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Perfil</h2>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                @foreach ($profiles as $p)
                    <label class="flex cursor-pointer flex-col rounded-lg border border-slate-300 p-3 text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                        <span class="flex items-center gap-2 font-medium">
                            <input type="radio" name="profile" value="{{ $p->value }}" x-model="profile" {{ $p->value === 'basic' ? 'checked' : '' }}>
                            {{ $p->label() }}
                        </span>
                        <span class="mt-1 text-xs text-slate-500">{{ $p->description() }}</span>
                    </label>
                @endforeach
            </div>

            <div x-show="profile === 'expert'" class="mt-4">
                <h3 class="text-sm font-medium">Estilo de respuesta del instructor</h3>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach ($responseStyles as $s)
                        <label class="flex cursor-pointer flex-col rounded-lg border border-slate-300 p-3 text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                            <span class="flex items-center gap-2 font-medium">
                                <input type="radio" name="response_style" value="{{ $s->value }}" {{ $s->value === 'tutor' ? 'checked' : '' }}>
                                {{ $s->label() }}
                            </span>
                            <span class="mt-1 text-xs text-slate-500">{{ $s->description() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <input type="hidden" name="response_style" value="tutor" x-show="profile !== 'expert'">

            <label class="mt-4 flex items-center gap-2 text-sm" x-show="profile === 'expert'">
                <input type="checkbox" name="translation_on" value="1"> Mostrar traducción al español
            </label>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Tema</h2>
            <select name="topic_id" x-model="topicId" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($topics as $topic)
                    <option value="{{ $topic->id }}">{{ $topic->label() }}</option>
                @endforeach
                <option value="">Tema personalizado…</option>
            </select>
            <input type="text" name="custom_topic_name" x-show="topicId === ''" placeholder="Escribe tu propio tema"
                   class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Instructor</h2>
            <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <span class="text-sm text-slate-600">Género</span>
                    <div class="mt-1 flex gap-2">
                        @foreach ($genders as $g)
                            <label class="flex-1 cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-center text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                <input type="radio" name="instructor_gender" value="{{ $g->value }}" class="sr-only" {{ $g->value === 'female' ? 'checked' : '' }}>
                                {{ $g->label() }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <span class="text-sm text-slate-600">Personalidad</span>
                    <select name="instructor_personality" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($personalities as $p)
                            <option value="{{ $p->value }}" {{ $p->value === 'friendlyTeacher' ? 'selected' : '' }}>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Velocidad de habla</h2>
            <div class="mt-3 flex gap-2">
                @foreach ($rates as $r)
                    <label class="flex-1 cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-center text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                        <input type="radio" name="speech_rate" value="{{ $r->value }}" class="sr-only" {{ $r->value === 'medium' ? 'checked' : '' }}>
                        {{ $r->label() }}
                    </label>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Modo de corrección</h2>
            <div class="mt-3 flex gap-2">
                @foreach ($correctionModes as $c)
                    <label class="flex-1 cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-center text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                        <input type="radio" name="correction_mode" value="{{ $c->value }}" class="sr-only" {{ $c->value === 'balanced' ? 'checked' : '' }}>
                        {{ $c->label() }}
                    </label>
                @endforeach
            </div>
        </section>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="subtitles_on" value="1" checked> Mostrar subtítulos
        </label>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
            Iniciar chat
        </button>
    </form>
@endsection
