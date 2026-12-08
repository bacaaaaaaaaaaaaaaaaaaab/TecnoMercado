<div class="min-h-screen bg-slate-50 text-black">

    {{-- Encabezado principal --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">

            <a href="{{ route('home') }}"
               class="text-3xl font-black tracking-tight text-black">
                //KUBI\\
            </a>

            <div class="w-full max-w-xl">
                <form action="{{ route('home') }}" method="GET" class="flex items-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-3">
                    <svg class="h-5 w-5 shrink-0 text-black"
                         style="width: 20px; height: 20px;"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="m21 21-4.35-4.35m1.35-5.15a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                    </svg>

                    <input type="text"
                           name="busqueda"
                           value="{{ request('busqueda') }}"
                           placeholder="Buscar productos..."
                           class="ml-3 w-full border-0 bg-transparent text-sm text-black placeholder-black outline-none focus:ring-0">
                </form>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ auth()->check() ? route('cuenta.perfil') : route('login') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-black transition hover:bg-slate-100">
                    {{ auth()->check() ? 'Mi cuenta' : 'Iniciar sesión' }}
                </a>
            </div>

        </div>
    </header>

    {{-- Navegación --}}
    <nav class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-7 gap-y-3 px-4 py-4 text-sm font-semibold sm:px-6 lg:px-8">

            <a href="{{ route('home') }}"
               class="text-slate-600 hover:text-black">
                Inicio
            </a>

            <a href="{{ url('/carrito') }}"
               class="text-slate-600 hover:text-black">
                Carrito
            </a>

            <a href="{{ url('/notificaciones') }}"
               class="text-slate-600 hover:text-black">
                Notificaciones
            </a>

            <a href="{{ route('cuenta.favoritos') }}"
               class="border-b-2 border-black pb-1 text-black">
                Favoritos
            </a>

            <a href="{{ url('/mis-pedidos') }}"
               class="text-slate-600 hover:text-black">
                Mis pedidos
            </a>

        </div>
    </nav>

    {{-- Contenido --}}
    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">

        <section class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-black tracking-tight">
                    Notificaciones
                </h1>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta las novedades y movimientos de tu cuenta.
                </p>

                <p class="mt-2 text-sm font-semibold">
                    {{ $noLeidas }} {{ $noLeidas === 1 ? 'notificación pendiente' : 'notificaciones pendientes' }}
                </p>
            </div>

            @if ($noLeidas > 0)
                <button
                    type="button"
                    wire:click="marcarTodasComoLeidas"
                    wire:loading.attr="disabled"
                    wire:target="marcarTodasComoLeidas"
                    class="rounded-xl border-2 border-black bg-white px-5 py-3 text-sm font-bold transition hover:bg-black hover:text-white disabled:opacity-50"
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
                        ? 'border-slate-200 bg-white'
                        : 'border-black bg-white' }}"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">

                        {{-- Indicador --}}
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl
                            {{ $notificacion->leida
                                ? 'bg-slate-100 text-slate-500'
                                : 'bg-black text-white' }}">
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
                                <span class="text-xs font-black uppercase tracking-wider text-slate-500">
                                    {{ str_replace('_', ' ', $notificacion->tipo) }}
                                </span>

                                @if (!$notificacion->leida)
                                    <span class="rounded-full bg-black px-3 py-1 text-xs font-bold text-white">
                                        Nueva
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                        Leída
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm leading-6 text-slate-800">
                                {{ $notificacion->mensaje }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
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
                                    class="w-full rounded-xl border-2 border-black bg-white px-4 py-2 text-sm font-bold transition hover:bg-black hover:text-white disabled:opacity-50 sm:w-auto"
                                >
                                    Marcar como leída
                                </button>
                            </div>
                        @endif

                    </div>
                </article>
            @empty
                <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-8 w-8 text-slate-500"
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

                    <p class="mt-2 text-sm text-slate-500">
                        Cuando ocurra alguna actividad importante en tu cuenta, aparecerá aquí.
                    </p>

                    <a href="{{ route('home') }}"
                       class="mt-6 inline-flex rounded-xl border-2 border-black bg-black px-6 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-black">
                        Explorar productos
                    </a>
                </div>
            @endforelse

        </section>

        @if ($notificaciones->count() === 20)
            <p class="mt-5 text-center text-xs text-slate-500">
                Mostrando tus 20 notificaciones más recientes.
            </p>
        @endif

    </main>
</div>
