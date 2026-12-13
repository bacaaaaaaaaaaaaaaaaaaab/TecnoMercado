@props(['title' => 'TecnoMercado'])

<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F3F4F6">
    <title>{{ $title }} | TecnoMercado</title>
</head>

<body class="min-h-screen bg-kubi-background text-kubi-text antialiased">

    <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-10 sm:px-6">

        <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-kubi-sky-soft blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-32 h-96 w-96 rounded-full bg-kubi-sky-highlight blur-3xl"></div>

        <div class="relative z-10 mb-8 text-center">
            <a href="{{ route('home') }}" wire:navigate
               class="inline-flex flex-col items-center no-underline">

                <span class="text-4xl font-black tracking-[-0.09em] text-kubi-navy">
                    //<span class="text-kubi-blue">KUBI</span>\\
                </span>

                <span class="mt-2 text-[10px] font-bold uppercase tracking-[0.35em] text-kubi-muted">
                    TECNOMERCADO
                </span>
            </a>
        </div>

        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-kubi-border bg-kubi-surface p-6 shadow-[0_15px_50px_rgba(17,24,39,0.08)] sm:p-9">
            {{ $slot }}
        </div>

        <div class="relative z-10 mt-8 text-center">
            <a href="{{ route('home') }}" wire:navigate
               class="text-sm font-semibold text-kubi-muted transition hover:text-kubi-blue">
                ← Volver a la tienda
            </a>

            <p class="mt-4 text-xs text-kubi-text-light">
                © {{ date('Y') }} TecnoMercado. Todos los derechos reservados.
            </p>
        </div>

    </main>

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>
</html>