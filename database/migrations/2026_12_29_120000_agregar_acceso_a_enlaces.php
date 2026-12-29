<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Usuario y contraseña para entrar a la antena; la contraseña se guarda cifrada (cast "encrypted").
        Schema::table('enlaces', function (Blueprint $table) {
            $table->string('usuario_antena', 100)->nullable()->after('ip_asignada');
            $table->text('contrasena_antena')->nullable()->after('usuario_antena');
        });
    }

    public function down(): void
    {
        Schema::table('enlaces', function (Blueprint $table) {
            $table->dropColumn(['usuario_antena', 'contrasena_antena']);
        });
    }
};
