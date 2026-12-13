<div class="min-h-screen bg-kubi-background text-kubi-text">
    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

            <a href="{{ route('home') }}"
               class="shrink-0 text-3xl font-bold tracking-tight">
                //KUBI\\
            </a>

            <form action="{{ route('home') }}" method="GET"
                  class="w-full flex-1 sm:px-8">
                <label for="busqueda-kubi" class="sr-only">
                    Buscar productos
                </label>

                <input
                    id="busqueda-kubi"
                    name="busqueda"
                    type="search"
                    value="{{ request('busqueda') }}"
                    placeholder="Buscar productos..."
                    class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                >
            </form>

            <div class="shrink-0">
                @auth
                    <a href="{{ route('cuenta.perfil') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-sky-soft">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-sky-soft">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
    <nav class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

            {{-- SELECTOR DE CATEGORÍAS --}}
            <form action="{{ route('home') }}" method="GET" class="shrink-0">
                <select
                    name="categoriaSeleccionada"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                >
                    <option value="">Categorías</option>

                    @foreach ($categorias as $categoria)
                        <option
                            value="{{ $categoria->id_categoria }}"
                            @selected(request('categoriaSeleccionada') == $categoria->id_categoria)
                        >
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </select>
            </form>

            {{-- ENLACES DE NAVEGACIÓN --}}
            <a href="{{ route('home') }}" class="shrink-0 text-kubi-navy">
                Inicio
            </a>

            <a href="{{ route('carrito.index') }}"
               class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                Carrito
            </a>

            <a href="{{ route('cuenta.notificaciones') }}"
               class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                Notificaciones
            </a>

            <a href="{{ route('cuenta.favoritos') }}"
               class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                Favoritos
            </a>

            <a href="{{ route('cuenta.pedidos') }}"
               class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                Mis pedidos
            </a>

        </div>
    </nav>

    {{-- Contenido --}}
    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">

        <section class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <header>
                <h1 class="text-3xl font-black tracking-tight">
                    Notificaciones
                </h1>

                <p class="mt-2 text-sm text-kubi-muted">
                    Consulta las novedades y movimientos de tu cuenta.
                </p>

                <p class="mt-2 text-sm font-semibold">
                    {{ $noLeidas }} {{ $noLeidas === 1 ? 'notificación pendiente' : 'notificaciones pendientes' }}
                </p>
            </header>

            @if ($noLeidas > 0)
                <button
                    type="button"
                    wire:click="marcarTodasComoLeidas"
                    wire:loading.attr="disabled"
                    wire:target="marcarTodasComoLeidas"
                    class="rounded-xl border-2 border-kubi-navy bg-kubi-surface px-5 py-3 text-sm font-bold transition hover:bg-kubi-navy hover:text-kubi-surface disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="marcarTodasComoLeidas">
                        Marcar todas como leídas
                    </span>

                    <span wire:loading wire:target="marcarTodasComoLeidas">
                        Procesando...
                    </span>
                </button>
            @endif
        </section>

        {{-- Lista de notificaciones --}}
        <section class="space-y-4">

            @forelse ($notificaciones as $notificacion)
                <article
                    wire:key="notificacion-{{ $notificacion->id_notificacion }}"
                    class="rounded-2xl border-2 p-5 shadow-sm transition
                    {{ $notificacion->leida
                        ? 'border-kubi-border bg-kubi-surface'
                        : 'border-kubi-navy bg-kubi-surface' }}"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">

                        {{-- Indicador --}}
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl
                            {{ $notificacion->leida
                                ? 'bg-kubi-sky-soft text-kubi-muted'
                                : 'bg-kubi-blue text-kubi-surface' }}">
                            @if ($notificacion->leida)
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-6 w-6"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M5 13l4 4L19 7" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-6 w-6"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
                                </svg>
                            @endif
                        </div>

                        {{-- Información --}}
                        <div class="min-w-0 flex-1">

                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black uppercase tracking-wider text-kubi-muted">
                                    {{ str_replace('\_', ' ', $notificacion->tipo) }}
                                </span>

                                @if (!$notificacion->leida)
                                    <span class="rounded-full bg-kubi-navy px-3 py-1 text-xs font-bold text-kubi-surface">
                                        Nueva
                                    </span>
                                @else
                                    <span class="rounded-full bg-kubi-sky-soft px-3 py-1 text-xs font-bold text-kubi-muted">
                                        Leída
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm leading-6 text-kubi-navy">
                                {{ $notificacion->mensaje }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-kubi-muted">
                                <span>
                                    Recibida:
                                    {{ $notificacion->created_at?->format('d/m/Y h:i A') ?? 'Fecha no disponible' }}
                                </span>

                                @if ($notificacion->leida && $notificacion->fecha_lectura)
                                    <span>
                                        Leída:
                                        {{ $notificacion->fecha_lectura->format('d/m/Y h:i A') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Acción --}}
                        @if (!$notificacion->leida)
                            <div class="shrink-0">
                                <button
                                    type="button"
                                    wire:click="marcarComoLeida({{ $notificacion->id_notificacion }})"
                                    wire:loading.attr="disabled"
                                    wire:target="marcarComoLeida({{ $notificacion->id_notificacion }})"
                                    class="w-full rounded-xl border-2 border-kubi-navy bg-kubi-surface px-4 py-2 text-sm font-bold transition hover:bg-kubi-navy hover:text-kubi-surface disabled:opacity-50 sm:w-auto"
                                >
                                    Marcar como leída
                                </button>
                            </div>
                        @endif

                    </div>
                </article>
            @empty
                <section class="rounded-2xl border-2 border-dashed border-kubi-border-strong bg-kubi-surface px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-kubi-sky-soft">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-8 w-8 text-kubi-muted"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
                        </svg>
                    </div>

                    <h2 class="text-xl font-black">
                        No tienes notificaciones
                    </h2>

                    <p class="mt-2 text-sm text-kubi-muted">
                        Cuando ocurra alguna actividad importante en tu cuenta, aparecerá aquí.
                    </p>

                    <a href="{{ route('home') }}"
                       class="mt-6 inline-flex rounded-xl border-2 border-kubi-navy bg-kubi-navy px-6 py-3 text-sm font-bold text-kubi-surface transition hover:bg-kubi-surface hover:text-kubi-text">
                        Explorar productos
                    </a>
                </section>
            @endforelse

        </section>

        @if ($notificaciones->count() === 20)
            <p class="mt-5 text-center text-xs text-kubi-muted">
                Mostrando tus 20 notificaciones más recientes.
            </p>
        @endif

    </main>
</div>
