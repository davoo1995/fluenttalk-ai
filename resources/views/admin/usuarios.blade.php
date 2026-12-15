@extends('layouts.app')

@section('title', 'Usuarios · FluentTalk AI')

@section('content')
    <h1 class="text-xl font-semibold">Usuarios</h1>
    <p class="mt-1 text-sm text-slate-500">Da de alta a las personas que van a usar FluentTalk AI. No hay registro público.</p>

    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2">Nombre</th>
                    <th class="px-4 py-2">Correo</th>
                    <th class="px-4 py-2">Rol</th>
                    <th class="px-4 py-2">Perfil</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    @php $formId = 'user-'.$user->id; @endphp
                    <tr>
                        <td class="px-4 py-2"><input form="{{ $formId }}" type="text" name="name" value="{{ $user->name }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                        <td class="px-4 py-2"><input form="{{ $formId }}" type="email" name="email" value="{{ $user->email }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                        <td class="px-4 py-2">
                            <select form="{{ $formId }}" name="role" class="rounded border border-slate-200 px-2 py-1">
                                <option value="user" {{ $user->role->value === 'user' ? 'selected' : '' }}>Usuario</option>
                                <option value="admin" {{ $user->role->value === 'admin' ? 'selected' : '' }}>Administrador</option>
                            </select>
                        </td>
                        <td class="px-4 py-2">
                            <select form="{{ $formId }}" name="profile" class="rounded border border-slate-200 px-2 py-1">
                                @foreach ($profiles as $p)
                                    <option value="{{ $p->value }}" {{ $user->profile->value === $p->value ? 'selected' : '' }}>{{ $p->label() }}</option>
                                @endforeach
                            </select>
                            <select form="{{ $formId }}" name="response_style" class="mt-1 rounded border border-slate-200 px-2 py-1">
                                @foreach ($responseStyles as $s)
                                    <option value="{{ $s->value }}" {{ $user->response_style->value === $s->value ? 'selected' : '' }}>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                            <input form="{{ $formId }}" type="password" name="password" placeholder="Nueva contraseña (opcional)" class="mt-1 w-full rounded border border-slate-200 px-2 py-1 text-xs">
                        </td>
                        <td class="whitespace-nowrap px-4 py-2 align-top">
                            <form id="{{ $formId }}" method="POST" action="{{ route('admin.users.update', $user) }}">
                                @csrf @method('PUT')
                            </form>
                            <button type="submit" form="{{ $formId }}" class="rounded bg-indigo-600 px-2 py-1 text-xs text-white">Guardar</button>

                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-1" onsubmit="return confirm('¿Eliminar a {{ $user->name }}?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2 py-1 text-xs text-white">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="font-medium">Nuevo usuario</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @csrf
            <input type="text" name="name" placeholder="Nombre" required class="rounded border border-slate-300 px-3 py-2 text-sm">
            <input type="email" name="email" placeholder="Correo" required class="rounded border border-slate-300 px-3 py-2 text-sm">
            <input type="password" name="password" placeholder="Contraseña" required class="rounded border border-slate-300 px-3 py-2 text-sm">
            <select name="role" class="rounded border border-slate-300 px-3 py-2 text-sm">
                <option value="user">Usuario</option>
                <option value="admin">Administrador</option>
            </select>
            <select name="profile" class="rounded border border-slate-300 px-3 py-2 text-sm">
                @foreach ($profiles as $p)
                    <option value="{{ $p->value }}" {{ $p->value === 'basic' ? 'selected' : '' }}>{{ $p->label() }}</option>
                @endforeach
            </select>
            <select name="response_style" class="rounded border border-slate-300 px-3 py-2 text-sm">
                @foreach ($responseStyles as $s)
                    <option value="{{ $s->value }}" {{ $s->value === 'tutor' ? 'selected' : '' }}>{{ $s->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white sm:col-span-2">Crear usuario</button>
        </form>
    </div>
@endsection
