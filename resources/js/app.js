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

document.addEventListener('DOMContentLoaded', () => {
    iniciarMenu();
    iniciarConfirmaciones();
    iniciarBotonesDeEnvio();
    iniciarContadores();
    iniciarCelebracion();
    iniciarAvisos();
    iniciarBusquedaPorVoz();
    registrarServiceWorker();
});
