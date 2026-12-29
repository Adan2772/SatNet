<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class AvisoWhatsapp extends Model
{
    protected $table = 'avisos_whatsapp';

    protected $fillable = [
        'suscripcion_id',
        'user_id',
        'meses',
        'monto',
    ];

    protected $casts = [
        'meses' => 'integer',
        'monto' => 'decimal:2',
    ];

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** "Avisado hoy", "Avisado ayer" o "Avisado hace 3 días". */
    protected function cuando(): Attribute
    {
        return Attribute::get(function (): string {
            $dias = (int) $this->created_at->copy()->startOfDay()->diffInDays(Carbon::today());

            return match (true) {
                $dias <= 0 => 'Avisado hoy',
                $dias === 1 => 'Avisado ayer',
                default => "Avisado hace {$dias} días",
            };
        });
    }

    public function esDeHoy(): bool
    {
        return $this->created_at->isToday();
    }
}
