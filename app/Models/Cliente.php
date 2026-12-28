<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'telefono',
        'correo',
        'direccion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    public function suscripcionActiva(): ?Suscripcion
    {
        return $this->suscripciones->firstWhere('activa', true);
    }

    /** Solo los dígitos del teléfono; null si no tiene uno utilizable. */
    public function telefonoDigitos(): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $this->telefono);

        return strlen($digitos) >= 7 ? $digitos : null;
    }

    /** Enlace wa.me; a un número de 10 dígitos se le antepone la lada de México (52). */
    public function whatsappUrl(?string $mensaje = null): ?string
    {
        $digitos = $this->telefonoDigitos();

        if ($digitos === null) {
            return null;
        }

        if (strlen($digitos) === 10) {
            $digitos = '52'.$digitos;
        }

        return 'https://wa.me/'.$digitos.($mensaje ? '?text='.rawurlencode($mensaje) : '');
    }

    /** Iniciales para el avatar de color (máximo 2 letras). */
    public function iniciales(): string
    {
        return collect(preg_split('/\s+/', trim($this->nombre)))
            ->filter()
            ->take(2)
            ->map(fn (string $palabra) => mb_strtoupper(mb_substr($palabra, 0, 1)))
            ->implode('');
    }
}
