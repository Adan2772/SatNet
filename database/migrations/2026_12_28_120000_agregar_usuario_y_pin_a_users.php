<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * El panel ahora se entra con un nombre de usuario y un PIN de 4 dígitos en lugar del correo.
 * - Se agrega la columna `usuario` (única). A las cuentas que ya existen se les asigna la parte
 *   del correo antes de la "@" (admin@satnet.test → admin), sin repetir.
 * - El correo pasa a ser opcional: solo se usa para mandar el resumen semanal de cobros.
 * - La contraseña de las cuentas existentes no se toca: siguen pudiendo entrar con ella
 *   hasta que se pongan un PIN desde Usuarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('usuario', 30)->nullable()->after('name');
        });

        $usados = [];

        foreach (DB::table('users')->orderBy('id')->get(['id', 'email', 'name']) as $user) {
            $base = Str::of($user->email ? Str::before($user->email, '@') : $user->name)
                ->lower()->ascii()->replaceMatches('/[^a-z0-9._-]+/', '')->limit(25, '')->toString();
            $base = strlen($base) >= 3 ? $base : 'usuario'.$user->id;

            $usuario = $base;
            for ($n = 2; in_array($usuario, $usados, true); $n++) {
                $usuario = $base.$n;
            }
            $usados[] = $usuario;

            DB::table('users')->where('id', $user->id)->update(['usuario' => $usuario]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('usuario', 30)->nullable(false)->change();
            $table->unique('usuario');
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['usuario']);
            $table->dropColumn('usuario');
        });
    }
};
