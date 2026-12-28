<x-app-layout :title="$cliente->nombre">
    @php
        $telefono = $cliente->telefonoDigitos();
        $inputClase = 'w-full rounded-xl border-2 border-brand-100 bg-white px-4 py-3 text-lg focus:border-brand-400 focus:outline-none focus:ring-4 focus:ring-brand-100';
    @endphp

    <a href="{{ route('clientes.index') }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Clientes
    </a>

    {{-- Encabezado del cliente --}}
    <div class="mt-3 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
        <div class="flex items-center gap-4">
            <x-avatar :nombre="$cliente->nombre" size="lg" />
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-bold leading-tight">{{ $cliente->nombre }}</h1>
                <div class="mt-1.5">
                    @if (! $cliente->activo)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-gray-100 px-3 py-1.5 text-base font-semibold text-gray-700">
                            <x-icon name="pause" class="h-5 w-5" /> Dado de baja
                        </span>
                    @elseif ($suscripcion)
                        <x-pill :estado="$suscripcion->estado" size="lg" />
                    @endif
                </div>
            </div>
        </div>

        <dl class="mt-4 space-y-1.5 text-base">
            <div class="flex items-center gap-2"><span aria-hidden="true">📞</span><dt class="sr-only">Teléfono</dt><dd>{{ $cliente->telefono ?: 'Sin teléfono' }}</dd></div>
            <div class="flex items-center gap-2"><span aria-hidden="true">📧</span><dt class="sr-only">Correo</dt><dd class="truncate">{{ $cliente->correo ?: 'Sin correo' }}</dd></div>
            @if ($cliente->direccion)
                <div class="flex items-center gap-2"><span aria-hidden="true">📍</span><dt class="sr-only">Dirección</dt><dd>{{ $cliente->direccion }}</dd></div>
            @endif
        </dl>

        @if ($telefono)
            <div class="mt-4 grid grid-cols-2 gap-3">
                <a href="tel:{{ $telefono }}" class="flex items-center justify-center gap-2 rounded-xl bg-brand-50 py-3 text-lg font-bold text-brand-700 active:bg-brand-100">
                    <x-icon name="phone" class="h-6 w-6" /> Llamar
                </a>
                <a href="{{ $cliente->whatsappUrl('Hola '.$cliente->nombre.', te saludamos de '.config('app.name').'.') }}" target="_blank" rel="noopener"
                   class="flex items-center justify-center gap-2 rounded-xl bg-[#e7f8ee] py-3 text-lg font-bold text-[#128c4a] active:bg-[#d2f2df]">
                    <x-icon name="whatsapp" class="h-6 w-6" /> WhatsApp
                </a>
            </div>
        @endif
    </div>

    @if ($suscripcion)
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
            {{-- Cobrar: primero en el celular, a la derecha en computadora --}}
            <div class="lg:order-2">
                <section id="registrar-pago" class="scroll-mt-20 rounded-2xl border-2 border-emerald-300 bg-emerald-50/50 p-5">
                    <h2 class="flex items-center gap-2 font-display text-xl font-bold text-emerald-800">
                        <x-icon name="cash" class="h-7 w-7" /> Registrar pago
                    </h2>
                    <dl class="mt-3 space-y-1.5 text-base">
                        <div class="flex justify-between gap-3"><dt class="text-ink/70">Plan</dt><dd class="text-right font-semibold">{{ $suscripcion->plan->nombre }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/70">Precio</dt><dd class="font-semibold tabular-nums">${{ number_format($suscripcion->plan->precio, 2) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/70">Le toca pagar</dt><dd class="font-semibold">{{ $suscripcion->fecha_proximo_pago->translatedFormat('d \d\e F') }}</dd></div>
                    </dl>
                    <form method="POST" action="{{ route('suscripciones.pagos.store', $suscripcion) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="monto" class="mb-1 block text-base font-semibold">¿Cuánto pagó?</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl font-bold text-ink/50">$</span>
                                <input id="monto" type="number" step="0.01" min="0" name="monto" inputmode="decimal"
                                       value="{{ old('monto', $suscripcion->plan->precio) }}" required
                                       class="{{ $inputClase }} pl-9 text-2xl font-bold tabular-nums">
                            </div>
                            @error('monto') <p class="mt-1 text-base font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fecha_pago" class="mb-1 block text-base font-semibold">¿Qué día pagó?</label>
                            <input id="fecha_pago" type="date" name="fecha_pago"
                                   value="{{ old('fecha_pago', now()->toDateString()) }}" required class="{{ $inputClase }}">
                            @error('fecha_pago') <p class="mt-1 text-base font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="notas" class="mb-1 block text-base font-semibold">Nota <span class="font-normal text-ink/60">(si quieres)</span></label>
                            <input id="notas" name="notas" value="{{ old('notas') }}" placeholder="Ej. pagó en efectivo" class="{{ $inputClase }}">
                        </div>
                        <button type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-4 text-xl font-bold text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 active:scale-[0.98]">
                            <x-icon name="check-circle" class="h-7 w-7" /> Guardar pago
                        </button>
                        <p class="text-center text-sm text-ink/60">
                            {{ $cliente->correo ? 'Se le enviará el recibo por correo.' : 'Se generará su recibo.' }}
                        </p>
                    </form>
                </section>

                {{-- Enlace técnico --}}
                <section class="mt-6">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                            <x-icon name="satellite" class="h-6 w-6 text-accent" /> Antena e internet
                        </h2>
                        <a href="{{ route('suscripciones.enlace.edit', $suscripcion) }}" class="text-base font-semibold text-brand-500 hover:text-brand-700">
                            {{ $suscripcion->enlace ? 'Editar' : '+ Agregar' }}
                        </a>
                    </div>
                    <div class="rounded-2xl border border-brand-100 bg-white p-4">
                        @if ($suscripcion->enlace)
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <span class="font-mono text-base font-semibold">{{ $suscripcion->enlace->nombre }}</span>
                                <x-pill :estado="$suscripcion->enlace->estado" />
                            </div>
                            <dl class="space-y-1.5 text-base">
                                <div class="flex justify-between gap-3"><dt class="text-ink/70">IP asignada</dt><dd class="font-mono">{{ $suscripcion->enlace->ip_asignada ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-ink/70">Antena / equipo</dt><dd class="text-right">{{ $suscripcion->enlace->tipo_antena ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-ink/70">Nodo</dt><dd class="text-right">{{ $suscripcion->enlace->nodo ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-ink/70">Instalado</dt><dd>{{ $suscripcion->enlace->fecha_instalacion->translatedFormat('d M Y') }}</dd></div>
                            </dl>
                            @if ($suscripcion->enlace->latitud && $suscripcion->enlace->longitud)
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $suscripcion->enlace->latitud }},{{ $suscripcion->enlace->longitud }}"
                                   target="_blank" rel="noopener"
                                   class="mt-3 flex items-center justify-center gap-2 rounded-xl bg-accent-soft py-3 text-base font-bold text-brand-700">
                                    📍 Cómo llegar (Google Maps)
                                </a>
                            @endif
                        @else
                            <p class="text-base text-ink/70">Todavía no se registraron los datos técnicos (IP, antena, nodo, fecha de instalación).</p>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Historial de pagos --}}
            <section class="lg:order-1">
                <h2 class="mb-3 flex items-center gap-2 font-display text-xl font-bold">
                    🧾 Pagos anteriores
                </h2>
                @if ($suscripcion->pagos->isEmpty())
                    <div class="rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-10 text-center">
                        <div class="text-4xl">💸</div>
                        <p class="mt-2 text-base text-ink/70">Todavía no hay pagos registrados.</p>
                    </div>
                @else
                    @php
                        $pagosOrdenados = $suscripcion->pagos->sortByDesc(
                            fn ($p) => $p->fecha_pago->timestamp * 100000 + $p->id
                        );
                        $pagoMasRecienteId = $pagosOrdenados->first()?->id;
                    @endphp
                    <ul class="space-y-3">
                        @foreach ($pagosOrdenados as $pago)
                            @php $esReciente = $pago->id === $pagoMasRecienteId; @endphp
                            <li class="rounded-2xl border border-brand-100 bg-white p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-2xl font-bold tabular-nums">${{ number_format($pago->monto, 2) }}</div>
                                        <div class="text-base text-ink/70">{{ $pago->fecha_pago->translatedFormat('d \d\e F Y') }}</div>
                                        @if ($pago->notas)
                                            <div class="mt-1 text-base text-ink/70">📝 {{ $pago->notas }}</div>
                                        @endif
                                    </div>
                                    @if ($esReciente)
                                        <span class="rounded-full bg-accent-soft px-2.5 py-1 text-sm font-semibold text-brand-600">Último</span>
                                    @endif
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @if ($pago->recibo)
                                        <a href="{{ route('recibos.show', $pago->recibo) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-2 text-base font-semibold text-brand-700 hover:bg-brand-100">
                                            🧾 {{ $pago->recibo->folio }}
                                        </a>
                                        <x-compartir-recibo :url="route('recibos.show', $pago->recibo).'?descargar=1'" :folio="$pago->recibo->folio" texto="Compartir"
                                            class="rounded-lg bg-brand-50 px-3 py-2 text-base font-semibold text-brand-700 hover:bg-brand-100" />
                                    @endif
                                    <a href="{{ route('suscripciones.pagos.edit', [$suscripcion, $pago]) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-brand-100 px-3 py-2 text-base font-semibold hover:bg-brand-50">
                                        ✏️ Corregir
                                    </a>
                                    <form method="POST" action="{{ route('suscripciones.pagos.destroy', [$suscripcion, $pago]) }}"
                                          data-confirm="{{ $esReciente ? '¿Anular este pago?' : '¿Eliminar este pago?' }}"
                                          data-confirm-detalle="{{ $esReciente
                                              ? 'Se borra el pago de $'.number_format($pago->monto, 2).' y la fecha de próximo pago regresa a la anterior.'
                                              : 'Se borra el pago de $'.number_format($pago->monto, 2).' y su recibo. La fecha de próximo pago no cambia.' }}"
                                          data-confirm-ok="{{ $esReciente ? 'Sí, anular' : 'Sí, eliminar' }}">
                                        @csrf @method('DELETE')
                                        <button class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-2 text-base font-semibold text-rose-600 hover:bg-rose-50">
                                            🗑️ {{ $esReciente ? 'Anular' : 'Eliminar' }}
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @else
        <div class="mt-6 rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-10 text-center">
            <div class="text-4xl">📡</div>
            <p class="mt-2 text-base text-ink/70">Este cliente no tiene un plan activo.</p>
            <a href="{{ route('clientes.edit', $cliente) }}" class="mt-3 inline-block rounded-xl bg-brand-500 px-4 py-3 text-base font-bold text-white">Asignarle un plan</a>
        </div>
    @endif

    {{-- Opciones menos frecuentes, al final para no tocarlas por error --}}
    <section class="mt-10 border-t border-brand-100 pt-6">
        <h2 class="mb-3 text-base font-semibold text-ink/70">Más opciones</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <a href="{{ route('clientes.edit', $cliente) }}"
               class="flex items-center justify-center gap-2 rounded-xl border-2 border-brand-100 bg-white py-3 text-base font-bold hover:bg-brand-50">
                ✏️ Editar datos
            </a>
            <form method="POST" action="{{ route('clientes.toggle-activo', $cliente) }}"
                  @if ($cliente->activo)
                      data-confirm="¿Dar de baja a {{ $cliente->nombre }}?"
                      data-confirm-detalle="Ya no aparecerá en cobros ni recordatorios. Puedes reactivarlo después."
                      data-confirm-ok="Sí, dar de baja"
                  @endif>
                @csrf
                <button class="flex w-full items-center justify-center gap-2 rounded-xl border-2 border-brand-100 bg-white py-3 text-base font-bold hover:bg-brand-50">
                    {{ $cliente->activo ? '⏸️ Dar de baja' : '▶️ Reactivar' }}
                </button>
            </form>
            <form method="POST" action="{{ route('clientes.destroy', $cliente) }}"
                  data-confirm="¿Eliminar a {{ $cliente->nombre }}?"
                  data-confirm-detalle="Se borrarán sus datos y todos sus pagos. Esto no se puede deshacer."
                  data-confirm-ok="Sí, eliminar">
                @csrf @method('DELETE')
                <button class="flex w-full items-center justify-center gap-2 rounded-xl border-2 border-rose-200 bg-white py-3 text-base font-bold text-rose-600 hover:bg-rose-50">
                    🗑️ Eliminar cliente
                </button>
            </form>
        </div>
    </section>
</x-app-layout>
