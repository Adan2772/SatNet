<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Datos del negocio (clave → valor) que salen en la tarjeta de bienvenida.
 * Si una clave nunca se ha guardado se usa su valor de fábrica.
 */
class Ajuste extends Model
{
    protected $table = 'ajustes';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];

    /** @return array<string, string> */
    public static function valoresDeFabrica(): array
    {
        return [
            'nombre_negocio' => (string) config('app.name'),
            'telefono_contacto' => '4961436233',
            'formas_pago' => 'Efectivo o transferencia',
            'datos_transferencia' => '',
            'lugar_pago' => 'Papelería Conchita',
            'aviso_suspension' => 'Si no pagas dentro de esos días, tu servicio se suspende.',
            'nota' => 'Al momento de pagar puedes solicitar tu recibo al número antes mencionado. Es importante que guardes tus recibos para futuras aclaraciones.',
        ];
    }

    /** @return array<string, string> */
    public static function negocio(): array
    {
        $guardados = static::query()->pluck('valor', 'clave')->all();
        $valores = [];

        foreach (static::valoresDeFabrica() as $clave => $deFabrica) {
            $valores[$clave] = array_key_exists($clave, $guardados)
                ? trim((string) $guardados[$clave])
                : $deFabrica;
        }

        return $valores;
    }

    /** @param  array<string, ?string>  $valores */
    public static function guardarNegocio(array $valores): void
    {
        foreach (array_keys(static::valoresDeFabrica()) as $clave) {
            if (array_key_exists($clave, $valores)) {
                static::updateOrCreate(['clave' => $clave], ['valor' => trim((string) $valores[$clave])]);
            }
        }
    }
}
