<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FluentTalk AI')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="text-lg font-semibold text-indigo-700">🗣️ FluentTalk AI</a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'font-semibold text-indigo-700' : 'text-slate-600 hover:text-indigo-700' }}">Inicio</a>
                <a href="{{ route('conversations.index') }}" class="{{ request()->routeIs('conversations.index') ? 'font-semibold text-indigo-700' : 'text-slate-600 hover:text-indigo-700' }}">Historial</a>
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'font-semibold text-indigo-700' : 'text-slate-600 hover:text-indigo-700' }}">Usuarios</a>
                    <a href="{{ route('admin.azure.edit') }}" class="{{ request()->routeIs('admin.azure.*') ? 'font-semibold text-indigo-700' : 'text-slate-600 hover:text-indigo-700' }}">Configuración</a>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-slate-600 hover:text-indigo-700">Salir ({{ auth()->user()->name }})</button>
                </form>
            </nav>
        </div>
    </div>

    <main class="mx-auto max-w-4xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
