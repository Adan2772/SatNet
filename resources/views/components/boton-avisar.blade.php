{{-- "Recordar por WhatsApp": abre WhatsApp con el mensaje listo y anota el aviso en segundo plano. --}}
@props(['suscripcion', 'adeudados' => null, 'grande' => false])

@php
    $adeudados ??= $suscripcion->mesesAdeudados();
    $url = $suscripcion->cliente->whatsappUrl($suscripcion->mensajeRecordatorio($adeudados));
    $ultimo = $suscripcion->ultimoAvisoWhatsapp;
@endphp

@if ($adeudados->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'flex flex-col items-stretch gap-1']) }}>
        @if ($url)
            <a href="{{ $url }}" target="_blank" rel="noopener"
               data-registrar-aviso="{{ route('avisos.store', $suscripcion) }}"
               class="flex items-center justify-center gap-2 rounded-xl border-2 border-[#25d366] bg-[#e7f8ee] px-4 {{ $grande ? 'py-3.5 text-lg' : 'py-2.5 text-base' }} font-bold text-[#128c4a] active:scale-[0.98] active:bg-[#d2f2df]">
                <x-icon name="whatsapp" class="h-6 w-6" />
                {{ $ultimo?->esDeHoy() ? 'Recordar otra vez' : 'Recordar por WhatsApp' }}
            </a>
            <span data-aviso-estado class="text-center text-sm {{ $ultimo?->esDeHoy() ? 'font-semibold text-emerald-700' : 'text-ink/60' }}">
                {{ $ultimo ? ($ultimo->esDeHoy() ? '✓ ' : '').$ultimo->cuando : 'Todavía no se le ha avisado' }}
            </span>
        @else
            <a href="{{ route('clientes.edit', $suscripcion->cliente) }}"
               class="rounded-xl border-2 border-dashed border-brand-200 px-4 py-2.5 text-center text-base font-semibold text-ink/70">
                Sin número de WhatsApp · Agregar teléfono
            </a>
        @endif
    </div>
@endif
