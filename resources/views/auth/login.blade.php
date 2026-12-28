<!doctype html>
<html lang="es" class="h-full bg-brand-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Iniciar sesión — {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/satnet-icon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/app-icon-192.png') }}">
    <meta name="theme-color" content="#051121">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center font-sans text-white antialiased">
    <div class="w-full max-w-sm px-6 py-10">
        <img src="{{ asset('images/satnet-logo-dark.svg') }}" alt="SATNET — internet satelital" class="mx-auto mb-8 h-24 w-auto">

        <h1 class="mb-1 text-center font-display text-2xl font-bold text-white">¡Hola! 👋</h1>
        <p class="mb-6 text-center text-lg text-white/70">Entra para ver los cobros de tus clientes.</p>

        @if ($errors->any())
            <div class="mb-5 flex items-center gap-3 rounded-xl border-2 border-rose-300 bg-rose-50 px-4 py-3 text-base font-semibold text-rose-800">
                <x-icon name="alert" class="h-6 w-6" />
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-base font-semibold text-white/90">Tu correo</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username" inputmode="email" autocapitalize="none"
                       class="w-full rounded-xl border-2 border-transparent bg-white px-4 py-3.5 text-lg text-ink focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/30">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-base font-semibold text-white/90">Tu contraseña</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-xl border-2 border-transparent bg-white py-3.5 pl-4 pr-16 text-lg text-ink focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/30">
                    <button type="button" data-ver-contrasena="password"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1.5 text-sm font-bold text-brand-500">
                        Ver
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-3 rounded-xl bg-white/5 px-4 py-3 text-base text-white/90">
                <input type="checkbox" name="recordar" value="1" @checked(old('recordar', true))
                       class="h-6 w-6 rounded border-brand-200 text-brand-600 focus:ring-brand-300">
                <span>
                    No volver a pedir la contraseña en este teléfono
                    <span class="block text-sm text-white/60">Quítala si el teléfono es compartido.</span>
                </span>
            </label>
            <button type="submit"
                    class="w-full rounded-xl bg-accent px-4 py-4 text-xl font-bold text-white shadow-lg shadow-accent/30 hover:bg-brand-400 active:scale-[0.98]">
                Entrar
            </button>
        </form>
    </div>
</body>
</html>
