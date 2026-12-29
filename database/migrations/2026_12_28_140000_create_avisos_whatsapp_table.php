<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de los recordatorios de pago que se mandaron por WhatsApp desde el panel
 * (el operador toca "Avisar", se abre WhatsApp con el mensaje listo y lo envía él).
 * Sirve para no mandarle el mismo aviso dos veces al mismo cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('meses');
            $table->decimal('monto', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_whatsapp');
    }
};
