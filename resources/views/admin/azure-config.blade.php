@extends('layouts.app')

@section('title', 'Configuración de Azure · FluentTalk AI')

@section('content')
    <h1 class="text-xl font-semibold">Configuración de Azure</h1>
    <p class="mt-1 text-sm text-slate-500">
        Estas llaves son compartidas por todos los usuarios y se guardan cifradas — nadie más las ve.
    </p>

    <form method="POST" action="{{ route('admin.azure.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Azure OpenAI</h2>
            <p class="mt-1 text-xs text-slate-500">
                Desde Azure AI Foundry → "Llamar al modelo" → autenticación por API Key.
            </p>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Endpoint</label>
                    <input type="text" name="openai_endpoint" value="{{ $config->openai_endpoint }}"
                           placeholder="https://tu-recurso.services.ai.azure.com/openai/v1"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">API Key</label>
                    <input type="password" name="openai_api_key" value="{{ $config->openai_api_key }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Deployment</label>
                    <input type="text" name="openai_deployment" value="{{ $config->openai_deployment }}"
                           placeholder="gpt-4.1-mini" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-medium">Azure AI Speech</h2>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Región</label>
                    <input type="text" name="speech_region" value="{{ $config->speech_region }}"
                           placeholder="eastus" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">API Key</label>
                    <input type="password" name="speech_api_key" value="{{ $config->speech_api_key }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
            Guardar configuración
        </button>
    </form>
@endsection
