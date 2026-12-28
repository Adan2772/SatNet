<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\Pin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => new User()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request, new User());

        User::create($datos);

        return redirect()->route('usuarios.index')->with('status', "Usuario {$datos['usuario']} creado. Ya puede entrar con su PIN.");
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $usuario->update($this->validar($request, $usuario));

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->id === $request->user()->id) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $usuario->delete();

        return redirect()->route('usuarios.index')->with('status', 'Usuario eliminado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, User $usuario): array
    {
        $request->merge([
            'usuario' => Str::lower(trim((string) $request->input('usuario'))),
            'email' => trim((string) $request->input('email')) ?: null,
        ]);

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'usuario' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'usuario')->ignore($usuario->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            // Al crear el PIN es obligatorio; al editar, vacío significa "no cambiarlo".
            'pin' => [$usuario->exists ? 'nullable' : 'required', 'confirmed', new Pin()],
        ], [
            'usuario.regex' => 'El usuario solo puede llevar letras sin acentos, números, punto o guion (sin espacios).',
            'usuario.unique' => 'Ese usuario ya existe. Elige otro.',
            'usuario.min' => 'El usuario debe tener al menos 3 letras.',
            'pin.required' => 'Escribe un PIN de 4 números.',
            'pin.confirmed' => 'Los dos PIN no coinciden.',
        ]);

        if (! empty($datos['pin'])) {
            $datos['password'] = $datos['pin'];
        }
        unset($datos['pin']);

        return $datos;
    }
}
