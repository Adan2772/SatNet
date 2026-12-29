/* Tipografías incluidas en el proyecto: no se descargan de Google en cada visita (ahorra datos móviles) */
import '@fontsource/archivo/latin-600.css';
import '@fontsource/archivo/latin-700.css';
import '@fontsource/archivo/latin-800.css';
import '@fontsource/ibm-plex-sans/latin-400.css';
import '@fontsource/ibm-plex-sans/latin-500.css';
import '@fontsource/ibm-plex-sans/latin-600.css';
import '@fontsource/ibm-plex-sans/latin-700.css';

/* ---------- Menú lateral (cajón del botón "Más" en celular) ---------- */
function iniciarMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const close = document.querySelector('[data-menu-close]');
    const backdrop = document.querySelector('[data-menu-backdrop]');
    const nav = document.getElementById('mobile-nav');

    if (!toggle || !nav) {
        return;
    }

    const openMenu = () => {
        nav.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
    };

    const closeMenu = () => {
        nav.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
    };

    toggle.addEventListener('click', openMenu);
    close?.addEventListener('click', closeMenu);
    backdrop?.addEventListener('click', closeMenu);
}

/* ---------- Ventana de confirmación grande (reemplaza el confirm() del navegador) ----------
   Uso: <form data-confirm="¿Eliminar este pago?" data-confirm-detalle="..." data-confirm-ok="Sí, eliminar"> */
function iniciarConfirmaciones() {
    const modal = document.getElementById('confirmar');

    if (!modal) {
        return;
    }

    const titulo = modal.querySelector('[data-confirmar-titulo]');
    const detalle = modal.querySelector('[data-confirmar-detalle]');
    const ok = modal.querySelector('[data-confirmar-ok]');
    const cancelar = modal.querySelector('[data-confirmar-cancelar]');
    let formPendiente = null;

    const cerrar = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        formPendiente = null;
    };

    document.addEventListener('submit', (evento) => {
        const form = evento.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmado) {
            return;
        }

        evento.preventDefault();
        evento.stopImmediatePropagation();
        formPendiente = form;
        titulo.textContent = form.dataset.confirm;
        detalle.textContent = form.dataset.confirmDetalle || '';
        detalle.classList.toggle('hidden', !form.dataset.confirmDetalle);
        ok.textContent = form.dataset.confirmOk || 'Sí, continuar';
        // Tono verde para confirmar un cobro; rojo (el de siempre) para borrar o anular.
        const exito = form.dataset.confirmTono === 'exito';
        modal.querySelector('[data-confirmar-icono="peligro"]').classList.toggle('hidden', exito);
        modal.querySelector('[data-confirmar-icono="exito"]').classList.toggle('hidden', !exito);
        ok.classList.toggle('bg-rose-600', !exito);
        ok.classList.toggle('hover:bg-rose-700', !exito);
        ok.classList.toggle('bg-emerald-600', exito);
        ok.classList.toggle('hover:bg-emerald-700', exito);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        cancelar.focus();
    }, true);

    ok.addEventListener('click', () => {
        if (!formPendiente) {
            return;
        }

        const form = formPendiente;
        form.dataset.confirmado = '1';
        cerrar();
        form.requestSubmit();
    });

    cancelar.addEventListener('click', cerrar);
    modal.addEventListener('click', (evento) => evento.target === modal && cerrar());
    document.addEventListener('keydown', (evento) => evento.key === 'Escape' && cerrar());
}

/* ---------- Al enviar un formulario: bloquea el botón y muestra "Un momento…" (evita doble toque) ---------- */
function iniciarBotonesDeEnvio() {
    document.addEventListener('submit', (evento) => {
        const form = evento.target;

        if (!(form instanceof HTMLFormElement) || evento.defaultPrevented || form.method.toLowerCase() === 'get') {
            return;
        }

        const boton = evento.submitter || form.querySelector('button[type="submit"], button:not([type])');

        if (!boton) {
            return;
        }

        // Se espera un instante para que el navegador incluya el botón en el envío antes de desactivarlo.
        setTimeout(() => {
            boton.disabled = true;
            boton.classList.add('opacity-70', 'cursor-wait');
            if (boton.dataset.cargando !== 'no') {
                boton.innerHTML = '<span class="inline-flex items-center gap-2"><span class="h-5 w-5 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Un momento…</span>';
            }
        }, 0);
    });

    // Si el usuario regresa con el botón "atrás", se vuelven a habilitar los botones.
    window.addEventListener('pageshow', (evento) => evento.persisted && window.location.reload());
}

/* ---------- Números que suben con animación: <span data-contar="1234.5" data-decimales="2" data-prefijo="$"> ---------- */
function iniciarContadores() {
    const reducido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-contar]').forEach((el) => {
        const final = parseFloat(el.dataset.contar) || 0;
        const decimales = parseInt(el.dataset.decimales || '0', 10);
        const prefijo = el.dataset.prefijo || '';
        const formato = (n) => prefijo + n.toLocaleString('es-MX', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });

        if (reducido || final === 0) {
            el.textContent = formato(final);
            return;
        }

        const duracion = 900;
        const inicio = performance.now();
        const paso = (ahora) => {
            const t = Math.min(1, (ahora - inicio) / duracion);
            const suave = 1 - Math.pow(1 - t, 3);
            el.textContent = formato(final * suave);
            if (t < 1) {
                requestAnimationFrame(paso);
            }
        };
        requestAnimationFrame(paso);
    });
}

/* ---------- Confeti (sin librerías) ---------- */
function lanzarConfeti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.className = 'pointer-events-none fixed inset-0 z-[60]';
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');
    const escala = window.devicePixelRatio || 1;
    canvas.width = window.innerWidth * escala;
    canvas.height = window.innerHeight * escala;
    ctx.scale(escala, escala);

    const colores = ['#00a9e0', '#10b981', '#f59e0b', '#f43f5e', '#8b5cf6', '#1d5389'];
    const piezas = Array.from({ length: 140 }, () => ({
        x: window.innerWidth / 2,
        y: window.innerHeight / 2.5,
        vx: (Math.random() - 0.5) * 14,
        vy: Math.random() * -14 - 4,
        tam: Math.random() * 8 + 5,
        giro: Math.random() * Math.PI,
        vgiro: (Math.random() - 0.5) * 0.3,
        color: colores[Math.floor(Math.random() * colores.length)],
    }));

    const inicio = performance.now();
    const dibujar = (ahora) => {
        ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
        piezas.forEach((p) => {
            p.vy += 0.35;
            p.vx *= 0.99;
            p.x += p.vx;
            p.y += p.vy;
            p.giro += p.vgiro;
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.giro);
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.tam / 2, -p.tam / 4, p.tam, p.tam / 2);
            ctx.restore();
        });

        if (ahora - inicio < 3500) {
            requestAnimationFrame(dibujar);
        } else {
            canvas.remove();
        }
    };
    requestAnimationFrame(dibujar);
}

function iniciarCelebracion() {
    const modal = document.getElementById('celebrar');

    if (!modal) {
        return;
    }

    // Si el aviso viene dentro del contenido de la página, se pasa al frente de toda la pantalla.
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    lanzarConfeti();
    navigator.vibrate?.([60, 40, 60]);

    const cerrar = () => modal.remove();
    modal.querySelectorAll('[data-celebrar-cerrar]').forEach((b) => b.addEventListener('click', cerrar));
    modal.addEventListener('click', (evento) => evento.target === modal && cerrar());
}

/* ---------- Avisos que se desvanecen solos ---------- */
function iniciarAvisos() {
    document.querySelectorAll('[data-aviso]').forEach((aviso) => {
        setTimeout(() => {
            aviso.style.transition = 'opacity .5s, transform .5s';
            aviso.style.opacity = '0';
            aviso.style.transform = 'translateY(-8px)';
            setTimeout(() => aviso.remove(), 500);
        }, 7000);
    });
}

/* ---------- Búsqueda por voz (Chrome en Android y computadora) ---------- */
function iniciarBusquedaPorVoz() {
    const Reconocimiento = window.SpeechRecognition || window.webkitSpeechRecognition;

    document.querySelectorAll('[data-voz]').forEach((boton) => {
        if (!Reconocimiento) {
            boton.remove();
            return;
        }

        const input = document.getElementById(boton.dataset.voz);
        boton.classList.remove('hidden');

        boton.addEventListener('click', () => {
            const rec = new Reconocimiento();
            rec.lang = 'es-MX';
            rec.interimResults = false;
            boton.classList.add('animate-pulse', 'bg-rose-500', 'text-white');
            input.placeholder = 'Escuchando… di el nombre';

            rec.onresult = (evento) => {
                input.value = evento.results[0][0].transcript.replace(/[.?!]$/, '');
                input.form.requestSubmit();
            };
            rec.onend = () => {
                boton.classList.remove('animate-pulse', 'bg-rose-500', 'text-white');
                input.placeholder = input.dataset.placeholder || '';
            };
            rec.start();
        });
    });
}

/* ---------- App instalable (PWA) ---------- */
function registrarServiceWorker() {
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    // Chrome en Android avisa cuando la app se puede instalar: mostramos nuestro propio botón grande.
    let aviso = null;
    const botones = document.querySelectorAll('[data-instalar]');

    window.addEventListener('beforeinstallprompt', (evento) => {
        evento.preventDefault();
        aviso = evento;
        botones.forEach((b) => b.classList.replace('hidden', 'flex'));
    });

    botones.forEach((boton) => boton.addEventListener('click', async () => {
        if (!aviso) {
            return;
        }
        aviso.prompt();
        await aviso.userChoice;
        aviso = null;
        botones.forEach((b) => b.classList.replace('flex', 'hidden'));
    }));

    window.addEventListener('appinstalled', () => botones.forEach((b) => b.classList.replace('flex', 'hidden')));
}

/* ---------- Compartir el PDF del recibo (WhatsApp, correo…) con el menú del teléfono ---------- */
function iniciarCompartirRecibo() {
    document.querySelectorAll('[data-compartir-recibo]').forEach((enlace) => {
        enlace.addEventListener('click', async (evento) => {
            // Sin soporte para compartir archivos (o sin HTTPS), el enlace simplemente descarga el PDF.
            if (!navigator.canShare || !window.isSecureContext) {
                return;
            }

            evento.preventDefault();
            const texto = enlace.querySelector('[data-compartir-texto]');
            const original = texto?.textContent;
            if (texto) {
                texto.textContent = 'Preparando…';
            }

            try {
                const respuesta = await fetch(enlace.href, { credentials: 'same-origin' });
                // Sirve igual para el PDF del recibo y para la imagen de bienvenida.
                const tipo = enlace.dataset.tipo || 'application/pdf';
                const nombre = enlace.dataset.archivo || `${enlace.dataset.folio || 'recibo'}.pdf`;
                const archivo = new File([await respuesta.blob()], nombre, { type: tipo });

                if (navigator.canShare({ files: [archivo] })) {
                    const datos = { files: [archivo], title: enlace.dataset.titulo || `Recibo ${enlace.dataset.folio || ''}`.trim() };
                    if (enlace.dataset.texto) {
                        datos.text = enlace.dataset.texto;
                    }
                    await navigator.share(datos);
                } else {
                    window.location.href = enlace.href;
                }
            } catch (error) {
                // Si la persona cierra el menú de compartir no es un error; cualquier otro caso: descargar.
                if (error?.name !== 'AbortError') {
                    window.location.href = enlace.href;
                }
            } finally {
                if (texto) {
                    texto.textContent = original;
                }
            }
        });
    });
}

/* ---------- "Recordar por WhatsApp": el enlace abre WhatsApp y aquí se anota el aviso ---------- */
function iniciarAvisosWhatsapp() {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    document.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('[data-registrar-aviso]');

        if (!enlace || !token) {
            return;
        }

        // No se detiene el clic: WhatsApp se abre igual. El aviso se anota en segundo plano
        // (keepalive lo deja terminar aunque el teléfono cambie a la app de WhatsApp).
        fetch(enlace.dataset.registrarAviso, {
            method: 'POST',
            keepalive: true,
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
        })
            .then((respuesta) => (respuesta.ok ? respuesta.json() : null))
            .then((datos) => {
                const estado = enlace.parentElement.querySelector('[data-aviso-estado]');

                if (datos && estado) {
                    estado.textContent = `✓ ${datos.estado}`;
                    estado.classList.remove('text-ink/60');
                    estado.classList.add('font-semibold', 'text-emerald-700');
                }
            })
            .catch(() => {});
    });
}
/* ---------- Cobrar por meses: botones − y + que muestran qué meses cubre y cuánto es ---------- */
function iniciarSelectorMeses() {
    document.querySelectorAll('[data-selector-meses]').forEach((selector) => {
        const opciones = JSON.parse(selector.dataset.opciones || '{}');
        const campo = selector.querySelector('input[name="meses"]');
        const menos = selector.querySelector('[data-meses-menos]');
        const mas = selector.querySelector('[data-meses-mas]');
        const maximo = Number(campo.max) || 1;
        const form = selector.closest('form');

        const mostrar = () => {
            let n = Math.round(Number(campo.value)) || 1;
            n = Math.min(Math.max(n, 1), maximo);
            const opcion = opciones[n];

            if (!opcion) {
                return;
            }

            menos.disabled = n <= 1;
            mas.disabled = n >= maximo;
            selector.querySelector('[data-meses-palabra]').textContent = n === 1 ? 'mes' : 'meses';
            selector.querySelector('[data-meses-texto]').textContent = opcion.texto;
            selector.querySelector('[data-meses-cuenta]').textContent = opcion.cuenta;
            form.querySelectorAll('[data-meses-total]').forEach((total) => { total.textContent = opcion.total; });
        };

        const cambiar = (paso) => {
            const n = Math.min(Math.max((Math.round(Number(campo.value)) || 1) + paso, 1), maximo);
            campo.value = n;
            mostrar();

            if (navigator.vibrate) {
                navigator.vibrate(10);
            }
        };

        menos.addEventListener('click', () => cambiar(-1));
        mas.addEventListener('click', () => cambiar(1));
        campo.addEventListener('input', mostrar);
        campo.addEventListener('change', () => cambiar(0));
        mostrar();
    });
}
/* ---------- Botones que llenan un campo: "Precio del plan", "Hoy", "Ayer" ---------- */
function iniciarAtajosDeValor() {
    const activo = ['border-brand-500', 'bg-brand-50', 'text-brand-700'];
    const inactivo = ['border-brand-100', 'bg-white'];

    const marcarGrupo = (campo) => {
        document.querySelectorAll(`[data-poner-valor="${campo.id}"][data-grupo]`).forEach((b) => {
            const elegido = b.dataset.valor === campo.value;
            b.classList.remove(...(elegido ? inactivo : activo));
            b.classList.add(...(elegido ? activo : inactivo));
        });
    };

    document.querySelectorAll('[data-poner-valor]').forEach((boton) => {
        const campo = document.getElementById(boton.dataset.ponerValor);

        if (!campo) {
            return;
        }

        boton.addEventListener('click', () => {
            campo.value = boton.dataset.valor;
            campo.dispatchEvent(new Event('input', { bubbles: true }));
            marcarGrupo(campo);
        });

        campo.addEventListener('change', () => marcarGrupo(campo));
    });
}

/* ---------- Botón "Ver" para mostrar la contraseña mientras se escribe ---------- */
function iniciarVerContrasena() {
    document.querySelectorAll('[data-ver-contrasena]').forEach((boton) => {
        const campo = document.getElementById(boton.dataset.verContrasena);

        boton.addEventListener('click', () => {
            const oculta = campo.type === 'password';
            campo.type = oculta ? 'text' : 'password';
            boton.textContent = oculta ? 'Ocultar' : 'Ver';
            campo.focus();
        });
    });
}

/* ---------- "Usar mi ubicación actual": llena latitud y longitud con el GPS del teléfono ---------- */
function iniciarUbicacion() {
    const boton = document.querySelector('[data-ubicacion]');

    if (!boton) {
        return;
    }

    const estado = document.querySelector('[data-ubicacion-estado]');
    const aviso = (texto) => {
        if (estado) {
            estado.textContent = texto;
        }
    };

    if (!('geolocation' in navigator) || !window.isSecureContext) {
        boton.disabled = true;
        boton.classList.add('opacity-50');
        aviso('La ubicación automática solo funciona cuando la página está publicada con https://. Puedes escribirla a mano.');
        return;
    }

    boton.addEventListener('click', () => {
        aviso('Buscando tu ubicación… (acepta el permiso si te lo pide)');
        navigator.geolocation.getCurrentPosition(
            (posicion) => {
                document.getElementById('latitud').value = posicion.coords.latitude.toFixed(7);
                document.getElementById('longitud').value = posicion.coords.longitude.toFixed(7);
                aviso(`✅ Listo. Precisión aproximada: ${Math.round(posicion.coords.accuracy)} metros.`);
                navigator.vibrate?.(40);
            },
            () => aviso('No se pudo obtener la ubicación. Revisa que el GPS esté prendido y que diste permiso.'),
            { enableHighAccuracy: true, timeout: 20000 },
        );
    });
}

/* ---------- Inicio de sesión con PIN: solo números y entra solo al escribir el cuarto ---------- */
function iniciarLoginConPin() {
    const form = document.querySelector('[data-login]');

    if (!form) {
        return;
    }

    const usuario = form.querySelector('#usuario');
    const pin = form.querySelector('[data-pin]');
    let modoAnterior = false;

    // Si regresó con error, el usuario ya viene escrito: el cursor va directo al PIN.
    if (usuario.value) {
        pin.focus();
    }

    pin.addEventListener('input', () => {
        if (modoAnterior) {
            return;
        }
        pin.value = pin.value.replace(/\D/g, '').slice(0, 4);
        if (pin.value.length === 4 && usuario.value.trim()) {
            form.requestSubmit();
        }
    });

    // Cuentas creadas antes del cambio: permiten escribir su contraseña de letras una última vez.
    form.querySelector('[data-contrasena-anterior]')?.addEventListener('click', (evento) => {
        modoAnterior = true;
        pin.removeAttribute('maxlength');
        pin.removeAttribute('pattern');
        pin.setAttribute('inputmode', 'text');
        pin.classList.remove('text-center', 'font-mono', 'text-3xl', 'tracking-[0.6em]');
        pin.classList.add('text-lg');
        form.querySelector('[data-pin-etiqueta]').textContent = 'Tu contraseña anterior';
        form.querySelector('[data-pin-ayuda]').textContent = 'Después de entrar, ve a Más → Usuarios y ponte un PIN de 4 números.';
        evento.currentTarget.remove();
        pin.value = '';
        pin.focus();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    iniciarLoginConPin();
    iniciarMenu();
    iniciarConfirmaciones();
    iniciarBotonesDeEnvio();
    iniciarContadores();
    iniciarCelebracion();
    iniciarAvisos();
    iniciarBusquedaPorVoz();
    iniciarCompartirRecibo();
    iniciarAtajosDeValor();
    iniciarSelectorMeses();
    iniciarAvisosWhatsapp();
    iniciarVerContrasena();
    iniciarUbicacion();
    registrarServiceWorker();
});
