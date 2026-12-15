@extends('layouts.app')

@section('title', 'Historial · FluentTalk AI')

@section('content')
    <h1 class="text-xl font-semibold">Historial de conversaciones</h1>

    <div class="mt-4 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
        @forelse ($conversations as $conversation)
            <a href="{{ route('conversations.show', $conversation) }}" class="flex items-center justify-between px-4 py-3 hover:bg-slate-50">
                <div>
                    <p class="text-sm font-medium">{{ $conversation->topic_category }} · {{ $conversation->topic_name }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $conversation->started_at->format('d/m/Y H:i') }} ·
                        Perfil {{ $conversation->profile->label() }} · {{ $conversation->messages()->count() }} mensajes
                    </p>
                </div>
                <span class="text-slate-400">→</span>
            </a>
        @empty
            <p class="px-4 py-6 text-center text-sm text-slate-500">Todavía no tienes conversaciones. <a href="{{ route('home') }}" class="text-indigo-600 underline">Empieza una</a>.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $conversations->links() }}</div>
@endsection
