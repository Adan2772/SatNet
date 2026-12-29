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
                @php
                    $adeudados = $suscripcion->mesesAdeudados();
                    $puedeCobrar = $suscripcion->maximoMesesPorCobrar() > 0;
                @endphp
                <section id="registrar-pago" class="scroll-mt-20 rounded-2xl border-2 border-emerald-300 bg-emerald-50/50 p-5">
                    <h2 class="flex items-center gap-2 font-display text-xl font-bold text-emerald-800">
                        <x-icon name="cash" class="h-7 w-7" /> Cobrar
                    </h2>
                    <dl class="mt-3 space-y-1.5 text-base">
                        <div class="flex justify-between gap-3"><dt class="text-ink/70">Plan</dt><dd class="text-right font-semibold">{{ $suscripcion->plan->nombre }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/70">Precio al mes</dt><dd class="font-semibold tabular-nums">${{ number_format($suscripcion->plan->precio, 2) }}</dd></div>
                    </dl>

                    @if ($suscripcion->inicioSuspension())
                        <p class="mt-3 rounded-xl bg-gray-100 px-3 py-2 text-base text-gray-700">
                            ⏸️ Dado de baja desde el {{ $suscripcion->inicioSuspension()->translatedFormat('d \d\e F') }}.
                            Los meses de la baja no se cobran{{ $puedeCobrar ? '; solo lo que debía de antes.' : '.' }}
                        </p>
                    @endif

                    @if ($puedeCobrar)
                        <x-meses-debe :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-3" />
                        <x-boton-cobrar :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-3" />
                        <a href="{{ route('cobrar.show', $suscripcion) }}"
                           class="mt-1 block py-2 text-center text-base font-semibold text-brand-500">
                            {{ $adeudados->count() > 1 ? 'Pagó menos meses' : 'Pagó más de un mes' }}
                        </a>
                        <p class="text-center text-sm text-ink/60">
                            {{ $cliente->correo ? 'Se le enviará el recibo por correo.' : 'Se generará su recibo.' }}
                        </p>
                        @if ($cliente->activo)
                            <x-boton-avisar :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-4 border-t border-emerald-200 pt-4" />
                        @endif
                    @else
                        <p class="mt-3 text-base text-ink/70">No debe nada. Para volver a cobrarle, reactívalo con el botón de abajo.</p>
                    @endif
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
                                @if ($suscripcion->enlace->usuario_antena)
                                    <div class="flex justify-between gap-3"><dt class="text-ink/70">Usuario</dt><dd class="font-mono">{{ $suscripcion->enlace->usuario_antena }}</dd></div>
                                @endif
                                @if ($suscripcion->enlace->contrasena_antena)
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-ink/70">Contraseña</dt>
                                        <dd class="flex min-w-0 items-center gap-1">
                                            <input id="ficha-contrasena-antena" type="password" readonly aria-label="Contraseña de la antena"
                                                   value="{{ $suscripcion->enlace->contrasena_antena }}"
                                                   class="w-36 min-w-0 border-0 bg-transparent p-0 text-right font-mono text-base focus:outline-none focus:ring-0">
                                            <button type="button" data-ver-contrasena="ficha-contrasena-antena"
                                                    class="rounded-lg px-2 py-1 text-sm font-bold text-brand-500 hover:bg-brand-50">Ver</button>
                                        </dd>
                                    </div>
                                @endif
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
                                        @if ($pago->meses_texto)
                                            <div class="text-base font-semibold text-emerald-800">🗓️ {{ $pago->meses_texto }}{{ $pago->cantidad_meses > 1 ? " ({$pago->cantidad_meses} meses)" : '' }}</div>
                                        @endif
                                        <div class="text-base text-ink/70">Pagó el {{ $pago->fecha_pago->translatedFormat('d \d\e F Y') }}</div>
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
                                              ? 'Se borra el pago de $'.number_format($pago->monto, 2).' y el cliente vuelve a deber esos meses.'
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

    {{-- Tarjeta de bienvenida: imagen con su paquete, día de pago y tolerancia --}}
    @if ($suscripcion && $cliente->activo)
        <section class="mt-6 rounded-2xl border border-brand-100 bg-white p-5">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">🎉 Bienvenida</h2>
            <p class="mt-1 text-base text-ink/70">Una imagen con su paquete, su día de pago, los días de tolerancia y cómo pagar.</p>
            <x-boton-bienvenida :cliente="$cliente" class="mt-3" />
        </section>
    @endif

    {{-- Recién creado: se ofrece mandar la bienvenida de una vez --}}
    @if (session('nuevo_cliente') && $suscripcion)
        <div id="celebrar" role="dialog" aria-modal="true" aria-labelledby="bienvenida-titulo"
             class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-4 sm:items-center">
            <div class="animate-subir w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl">
                <div class="animate-rebote mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/40">
                    <x-icon name="check-circle" class="h-12 w-12" />
                </div>
                <h2 id="bienvenida-titulo" class="mt-4 font-display text-2xl font-bold">¡Cliente registrado! 🎉</h2>
                <p class="mt-1 text-lg font-semibold">{{ $cliente->nombre }}</p>
                <div class="mt-4 space-y-1 rounded-2xl bg-paper p-4 text-left text-base">
                    <p>📡 Paquete: <strong>{{ $suscripcion->plan->nombre }}</strong></p>
                    <p>📅 Paga el <strong>día {{ $suscripcion->dia_pago }} de cada mes</strong></p>
                    <p>🗓️ Primer pago: <strong>{{ $suscripcion->fecha_proximo_pago->translatedFormat('j \d\e F Y') }}</strong></p>
                </div>
                <p class="mt-4 text-base text-ink/70">Mándale su tarjeta de bienvenida con estos datos.</p>
                <div class="mt-3 grid gap-3">
                    <x-boton-bienvenida :cliente="$cliente" />
                    <button type="button" data-celebrar-cerrar
                            class="rounded-xl bg-brand-500 py-3.5 text-lg font-bold text-white hover:bg-brand-600">Listo</button>
                </div>
            </div>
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
