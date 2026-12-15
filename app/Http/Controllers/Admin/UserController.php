<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ResponseStyle;
use App\Enums\UserProfile;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Alta de usuarios por el admin — esto es lo que estaba en pausa desde el intento con Firebase en el Flutter. */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.usuarios', [
            'users' => User::orderBy('name')->get(),
            'profiles' => UserProfile::cases(),
            'responseStyles' => ResponseStyle::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,user'],
            'profile' => ['required', 'in:'.implode(',', array_column(UserProfile::cases(), 'value'))],
            'response_style' => ['required', 'in:'.implode(',', array_column(ResponseStyle::cases(), 'value'))],
        ]);

        User::create([
            ...$data,
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('status', "Usuario {$data['name']} creado.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:admin,user'],
            'profile' => ['required', 'in:'.implode(',', array_column(UserProfile::cases(), 'value'))],
            'response_style' => ['required', 'in:'.implode(',', array_column(ResponseStyle::cases(), 'value'))],
        ]);

        if (filled($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('status', "Usuario {$user->name} actualizado.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'No puedes eliminar tu propia cuenta.');

        $user->delete();

        return back()->with('status', 'Usuario eliminado.');
    }
}
