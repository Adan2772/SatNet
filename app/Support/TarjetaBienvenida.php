<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Suscripcion;
use Carbon\Carbon;

/**
 * Dibuja (con GD) la tarjeta de bienvenida de un cliente nuevo: su paquete,
 * su día de pago, los días de tolerancia y cómo pagar. Sale en PNG vertical
 * para mandarla por WhatsApp.
 */
class TarjetaBienvenida
{
    private const ANCHO = 1080;

    private const MARGEN = 56;

    private const RELLENO = 44;

    private const SEPARACION = 28;

    /** @var \GdImage */
    private $img;

    /** @var array<string, int> */
    private array $colores = [];

    private string $normal;

    private string $negrita;

    /** @param  array<string, string>|null  $negocio */
    public function __construct(private Suscripcion $suscripcion, private ?array $negocio = null)
    {
        $this->negocio ??= Ajuste::negocio();
        $fuentes = base_path('vendor/dompdf/dompdf/lib/fonts');
        $this->normal = $fuentes.'/DejaVuSans.ttf';
        $this->negrita = $fuentes.'/DejaVuSans-Bold.ttf';
    }

    public function png(): string
    {
        $encabezado = $this->encabezado();
        $tarjetas = $this->tarjetas();
        $cierre = [['¡Gracias por tu confianza!', 30, true, 'marca', true]];

        $alto = $this->altoEncabezado($encabezado) + self::SEPARACION * 2;
        foreach ($tarjetas as $tarjeta) {
            $alto += $this->altoTarjeta($tarjeta['lineas']) + self::SEPARACION;
        }
        $alto += $this->altoLineas($cierre, self::ANCHO - self::MARGEN * 2) + self::MARGEN;

        $this->img = imagecreatetruecolor(self::ANCHO, $alto);
        $this->prepararColores();
        imagefilledrectangle($this->img, 0, 0, self::ANCHO, $alto, $this->colores['papel']);

        $y = $this->dibujarEncabezado($encabezado);
        $y += self::SEPARACION * 2;

        foreach ($tarjetas as $tarjeta) {
            $y = $this->dibujarTarjeta($tarjeta, $y) + self::SEPARACION;
        }

        $this->dibujarLineas($cierre, self::MARGEN, $y, self::ANCHO - self::MARGEN * 2);

        ob_start();
        imagepng($this->img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($this->img);

        return $png;
    }

    /**
     * Todo el texto que lleva la tarjeta, en orden (sirve para revisarla sin ver la imagen).
     *
     * @return list<string>
     */
    public function textos(): array
    {
        $lineas = $this->encabezado();
        foreach ($this->tarjetas() as $tarjeta) {
            array_push($lineas, ...$tarjeta['lineas']);
        }

        return array_map(fn (array $linea) => $linea[0], $lineas);
    }

    /** Teléfono de 10 dígitos en grupos: 496 143 6233. */
    public static function formatearTelefono(string $telefono): string
    {
        $digitos = preg_replace('/\D+/', '', $telefono);

        return strlen($digitos) === 10
            ? substr($digitos, 0, 3).' '.substr($digitos, 3, 3).' '.substr($digitos, 6)
            : $telefono;
    }

    /* ------------------------------------------------------------------ */
    /* Contenido                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Cada línea: [texto, tamaño, negrita, color, centrada].
     *
     * @return list<array{0:string,1:int,2:bool,3:string,4:bool}>
     */
    private function encabezado(): array
    {
        return [
            ['¡Te damos la bienvenida!', 40, true, 'blanco', true],
            [$this->suscripcion->cliente->nombre, 50, true, 'celeste', true],
            ['Ya eres parte de '.$this->negocio['nombre_negocio'].'. Aquí tienes los datos de tu servicio.', 26, false, 'blancoSuave', true],
        ];
    }

    /** @return list<array{fondo:string,borde:?string,lineas:list<array>}> */
    private function tarjetas(): array
    {
        $s = $this->suscripcion;
        $plan = $s->plan;
        $n = $this->negocio;
        $tolerancia = (int) config('satnet.tolerancia_dias');
        $proximo = $s->fecha_proximo_pago->copy();
        $instalacion = $s->enlace?->fecha_instalacion ?? $s->created_at ?? Carbon::today();
        $esPrimerPago = ! $s->pagos()->exists();

        $detallePlan = collect([
            $plan->velocidad_mbps ? $plan->velocidad_mbps.' Mbps' : null,
            '$'.number_format((float) $plan->precio, 2).' al mes',
        ])->filter()->implode('  ·  ');

        $tarjetas = [];

        $tarjetas[] = ['fondo' => 'blanco', 'borde' => 'bordeSuave', 'lineas' => [
            ['TU PAQUETE', 20, true, 'etiqueta', false],
            [$plan->nombre, 40, true, 'tinta', false],
            [$detallePlan, 30, true, 'marca', false],
            ['Instalado el '.$this->fecha($instalacion), 24, false, 'gris', false],
        ]];

        $dia = 'Día '.$s->dia_pago.' de cada mes';
        $tarjetas[] = ['fondo' => 'azulClaro', 'borde' => 'marca', 'lineas' => array_values(array_filter([
            ['TU DÍA DE PAGO', 20, true, 'etiqueta', false],
            [$dia, 50, true, 'marca', false],
            $s->dia_pago > 28 ? ['En los meses que no tienen ese día, pagas el último día del mes.', 22, false, 'gris', false] : null,
            [($esPrimerPago ? 'Tu primer pago: ' : 'Tu próximo pago: ').$this->fecha($proximo), 30, true, 'tinta', false],
        ]))];

        if ($tolerancia > 0) {
            $tarjetas[] = ['fondo' => 'ambarClaro', 'borde' => 'ambar', 'lineas' => array_values(array_filter([
                ['DÍAS DE TOLERANCIA', 20, true, 'ambarOscuro', false],
                ['Tienes '.$tolerancia.' '.($tolerancia === 1 ? 'día' : 'días').' después de tu fecha de pago para pagar.', 30, true, 'tinta', false],
                ['Fecha límite '.($esPrimerPago ? 'de tu primer pago' : 'de tu próximo pago').': '.$this->fecha($proximo->copy()->addDays($tolerancia)), 26, false, 'tinta', false],
                $n['aviso_suspension'] !== '' ? [$n['aviso_suspension'], 26, true, 'rojo', false] : null,
            ]))];
        }

        $lineasPago = array_values(array_filter([
            ['CÓMO PAGAR', 20, true, 'etiqueta', false],
            $n['formas_pago'] !== '' ? [$n['formas_pago'], 34, true, 'tinta', false] : null,
            $n['datos_transferencia'] !== '' ? [$n['datos_transferencia'], 26, false, 'tinta', false] : null,
            $n['lugar_pago'] !== '' ? ['Puedes pagar tu servicio en '.$n['lugar_pago'].'.', 28, false, 'tinta', false] : null,
        ]));
        if (count($lineasPago) > 1) {
            $tarjetas[] = ['fondo' => 'blanco', 'borde' => 'bordeSuave', 'lineas' => $lineasPago];
        }

        $lineasContacto = array_values(array_filter([
            ['DUDAS, REPORTES Y RECIBOS', 20, true, 'celeste', false],
            $n['telefono_contacto'] !== '' ? [self::formatearTelefono($n['telefono_contacto']), 54, true, 'blanco', false] : null,
            $n['telefono_contacto'] !== '' ? ['WhatsApp o llamada', 24, false, 'blancoSuave', false] : null,
            $n['nota'] !== '' ? [$n['nota'], 25, false, 'blanco', false] : null,
        ]));
        if (count($lineasContacto) > 1) {
            $tarjetas[] = ['fondo' => 'marino', 'borde' => null, 'lineas' => $lineasContacto];
        }

        return $tarjetas;
    }

    private function fecha(Carbon $fecha): string
    {
        return $fecha->locale('es')->translatedFormat('j \d\e F \d\e Y');
    }

    /* ------------------------------------------------------------------ */
    /* Dibujo                                                               */
    /* ------------------------------------------------------------------ */

    private function prepararColores(): void
    {
        $hex = [
            'papel' => '#eef3fa', 'blanco' => '#ffffff', 'blancoSuave' => '#c9d6ea',
            'marino' => '#00153e', 'marca' => '#1565d8', 'celeste' => '#4cc3ff',
            'tinta' => '#0f1b2d', 'gris' => '#5b6b82', 'etiqueta' => '#4a6fa5',
            'bordeSuave' => '#d6e2f3', 'azulClaro' => '#e3eeff',
            'ambarClaro' => '#fff6e0', 'ambar' => '#f2b134', 'ambarOscuro' => '#9a6300',
            'rojo' => '#b42318',
        ];

        foreach ($hex as $nombre => $valor) {
            [$r, $g, $b] = sscanf($valor, '#%02x%02x%02x');
            $this->colores[$nombre] = imagecolorallocate($this->img, $r, $g, $b);
        }
    }

    private const LOGO = 200;

    private function altoEncabezado(array $lineas): int
    {
        return 64 + self::LOGO + 36 + $this->altoLineas($lineas, self::ANCHO - self::MARGEN * 2) + 56;
    }

    private function dibujarEncabezado(array $lineas): int
    {
        $alto = $this->altoEncabezado($lineas);
        imagefilledrectangle($this->img, 0, 0, self::ANCHO, $alto, $this->colores['marino']);

        $logo = @imagecreatefrompng(public_path('images/satnet-app.png'));
        if ($logo) {
            imagealphablending($this->img, true);
            imagecopyresampled($this->img, $logo, (int) ((self::ANCHO - self::LOGO) / 2), 64, 0, 0,
                self::LOGO, self::LOGO, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
        }

        $this->dibujarLineas($lineas, self::MARGEN, 64 + self::LOGO + 36, self::ANCHO - self::MARGEN * 2);

        return $alto;
    }

    /** @param  array{fondo:string,borde:?string,lineas:list<array>}  $tarjeta */
    private function dibujarTarjeta(array $tarjeta, int $y): int
    {
        $alto = $this->altoTarjeta($tarjeta['lineas']);
        $x1 = self::MARGEN;
        $x2 = self::ANCHO - self::MARGEN;

        if ($tarjeta['borde']) {
            $this->rectanguloRedondo($x1, $y, $x2, $y + $alto, 28, $this->colores[$tarjeta['borde']]);
            $this->rectanguloRedondo($x1 + 3, $y + 3, $x2 - 3, $y + $alto - 3, 25, $this->colores[$tarjeta['fondo']]);
        } else {
            $this->rectanguloRedondo($x1, $y, $x2, $y + $alto, 28, $this->colores[$tarjeta['fondo']]);
        }

        $this->dibujarLineas($tarjeta['lineas'], $x1 + self::RELLENO, $y + self::RELLENO, $x2 - $x1 - self::RELLENO * 2);

        return $y + $alto;
    }

    private function altoTarjeta(array $lineas): int
    {
        return self::RELLENO * 2 + $this->altoLineas($lineas, self::ANCHO - self::MARGEN * 2 - self::RELLENO * 2);
    }

    private function altoLineas(array $lineas, int $ancho): int
    {
        $alto = 0;
        foreach ($lineas as $i => [$texto, $tam, $negrita]) {
            $renglones = count($this->envolver($texto, $tam, $negrita ? $this->negrita : $this->normal, $ancho));
            $alto += $renglones * $this->altoRenglon($tam) + ($i > 0 ? $this->espacioAntes($tam) : 0);
        }

        return $alto;
    }

    private function dibujarLineas(array $lineas, int $x, int $y, int $ancho): int
    {
        foreach ($lineas as $i => [$texto, $tam, $negrita, $color, $centrada]) {
            $fuente = $negrita ? $this->negrita : $this->normal;
            $y += $i > 0 ? $this->espacioAntes($tam) : 0;

            foreach ($this->envolver($texto, $tam, $fuente, $ancho) as $renglon) {
                $dx = $centrada ? (int) (($ancho - $this->anchoTexto($renglon, $tam, $fuente)) / 2) : 0;
                imagettftext($this->img, $tam, 0, $x + $dx, $y + (int) round($tam * 1.28), $this->colores[$color], $fuente, $renglon);
                $y += $this->altoRenglon($tam);
            }
        }

        return $y;
    }

    private function altoRenglon(int $tam): int
    {
        return (int) round($tam * 1.62);
    }

    private function espacioAntes(int $tam): int
    {
        return (int) round($tam * 0.45);
    }

    /** @return list<string> */
    private function envolver(string $texto, int $tam, string $fuente, int $ancho): array
    {
        $renglones = [];
        $actual = '';

        foreach (preg_split('/\s+/u', trim($texto)) ?: [] as $palabra) {
            $prueba = $actual === '' ? $palabra : $actual.' '.$palabra;

            if ($actual === '' || $this->anchoTexto($prueba, $tam, $fuente) <= $ancho) {
                $actual = $prueba;
            } else {
                $renglones[] = $actual;
                $actual = $palabra;
            }
        }

        if ($actual !== '') {
            $renglones[] = $actual;
        }

        return $renglones ?: [''];
    }

    private function anchoTexto(string $texto, int $tam, string $fuente): int
    {
        $caja = imagettfbbox($tam, 0, $fuente, $texto);

        return abs($caja[2] - $caja[0]);
    }

    private function rectanguloRedondo(int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        imagefilledrectangle($this->img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($this->img, $x1, $y1 + $r, $x2, $y2 - $r, $color);

        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($this->img, $cx, $cy, $r * 2, $r * 2, $color);
        }
    }
}
