<div class="min-h-screen bg-slate-50 text-slate-900">

    @php
        $imagenes = collect([
            $producto->imagen_principal,
            $producto->imagen_2,
            $producto->imagen_3,
            $producto->imagen_4,
            $producto->imagen_5,
            $producto->imagen_6,
            $producto->imagen_7,
        ])
            ->filter(fn ($imagen) => filled($imagen))
            ->map(fn ($imagen) => \Illuminate\Support\Facades\Storage::disk('public')->url($imagen))
            ->values();

        $multimedia = $imagenes
            ->map(fn ($imagen) => [
                'tipo' => 'imagen',
                'url' => $imagen,
            ])
            ->values();

        if (filled($producto->video)) {
            $multimedia->push([
                'tipo' => 'video',
                'url' => \Illuminate\Support\Facades\Storage::disk('public')->url($producto->video),
            ]);
        }

        $stockDisponible = max(
            0,
            (int) ($producto->inventario?->stock_fisico ?? 0)
            - (int) ($producto->inventario?->stock_reservado ?? 0)
        );
    @endphp

    {{-- ENCABEZADO --}}
    <header class="border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6">

            <a href="{{ route('home') }}"
               class="text-3xl font-extrabold tracking-tight text-slate-900">
                KUBI
            </a>

            <a href="{{ route('home') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold transition hover:bg-slate-100">
                ← Volver al catálogo
            </a>

        </div>
    </header>

    {{-- CONTENIDO PRINCIPAL --}}
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:py-8">

        {{-- MIGAS DE PAN --}}
        <nav aria-label="Navegación"
             class="mb-6 flex flex-wrap items-center gap-2 text-sm">

            <a href="{{ route('home') }}"
               class="font-medium text-slate-500 transition hover:text-slate-900">
                Inicio
            </a>

            <span class="text-slate-400">/</span>

            <span class="text-slate-500">
                {{ $producto->categoria?->nombre ?? 'General' }}
            </span>

            <span class="text-slate-400">/</span>

            <span class="font-semibold text-slate-900">
                {{ $producto->nombre }}
            </span>

        </nav>

        {{-- TARJETA PRINCIPAL --}}
        <section class="grid grid-cols-1 gap-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:grid-cols-12">

            {{-- CARRUSEL MULTIMEDIA ESTILO MERCADO LIBRE --}}
            <div
                class="min-w-0 lg:col-span-7"
                x-data="{
                    indiceActual: 0,
                    total: {{ $multimedia->count() }},

                    seleccionar(nuevoIndice) {
                        this.pausarVideos();
                        this.indiceActual = nuevoIndice;
                    },

                    anterior() {
                        if (this.total > 1) {
                            this.seleccionar((this.indiceActual - 1 + this.total) % this.total);
                        }
                    },

                    siguiente() {
                        if (this.total > 1) {
                            this.seleccionar((this.indiceActual + 1) % this.total);
                        }
                    },

                    pausarVideos() {
                        this.$root.querySelectorAll('video').forEach(v => v.pause());
                    }
                }"
            >
                <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-start">

                    {{-- COLUMNA DE MINIATURAS (Izquierda en escritorio, abajo en móvil) --}}
                    @if ($multimedia->count() > 1)
                        <div class="flex shrink-0 gap-2 overflow-x-auto pb-1 sm:h-[460px] sm:flex-col sm:overflow-y-auto sm:overflow-x-hidden sm:pb-0 sm:pr-1">
                            @foreach ($multimedia as $elemento)
                                <button
                                    type="button"
                                    wire:key="multimedia-producto-{{ $loop->index }}"
                                    @click="seleccionar({{ $loop->index }})"
                                    @mouseenter="seleccionar({{ $loop->index }})"
                                    :class="indiceActual === {{ $loop->index }}
                                        ? 'border-blue-600 ring-2 ring-blue-100'
                                        : 'border-slate-200 hover:border-slate-400'"
                                    aria-label="Ver contenido {{ $loop->iteration }}"
                                    class="relative flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border-2 bg-white transition"
                                >
                                    @if ($elemento['tipo'] === 'imagen')
                                        <img
                                            src="{{ $elemento['url'] }}"
                                            alt="Miniatura {{ $loop->iteration }}"
                                            class="h-full w-full object-contain p-1"
                                        >
                                    @else
                                        <div class="flex flex-col items-center justify-center text-slate-700">
                                            <span class="text-base leading-none">▶</span>
                                            <span class="mt-0.5 text-[9px] font-bold tracking-tight">VIDEO</span>
                                        </div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- CONTENEDOR FIJO ESTRICTO (No crece ni se encoge sin importar el tamaño real de la foto) --}}
                    <div class="min-w-0 flex-1">
                        <div class="relative h-[340px] w-full overflow-hidden rounded-xl border border-slate-200 bg-white sm:h-[460px]">

                            @forelse ($multimedia as $elemento)
                                <div
                                    x-show="indiceActual === {{ $loop->index }}"
                                    x-cloak
                                    class="absolute inset-0 flex h-full w-full items-center justify-center"
                                >
                                    @if ($elemento['tipo'] === 'imagen')
                                        <img
                                            src="{{ $elemento['url'] }}"
                                            alt="{{ $producto->nombre }} - Imagen {{ $loop->iteration }}"
                                            class="block h-full w-full object-contain p-4"
                                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                        >

                                        <div
                                            class="hidden h-full w-full flex-col items-center justify-center gap-2 text-center text-slate-400"
                                        >
                                            <span class="text-4xl">▧</span>
                                            <p class="text-sm font-medium">No se pudo cargar esta imagen.</p>
                                        </div>
                                    @else
                                        <video
                                            controls
                                            preload="metadata"
                                            class="h-full w-full rounded-lg bg-black object-contain"
                                        >
                                            <source src="{{ $elemento['url'] }}">
                                            Tu navegador no puede reproducir este video.
                                        </video>
                                    @endif
                                </div>
                            @empty
                                <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center text-slate-400">
                                    <span class="text-5xl">▧</span>
                                    <p class="text-sm font-medium">
                                        Este producto no tiene contenido multimedia.
                                    </p>
                                </div>
                            @endforelse

                            {{-- FLECHAS DE NAVEGACIÓN --}}
                            @if ($multimedia->count() > 1)
                                <button
                                    type="button"
                                    @click="anterior()"
                                    aria-label="Contenido anterior"
                                    class="absolute left-3 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white/95 text-xl font-bold text-slate-700 shadow-md transition hover:bg-white hover:text-slate-950"
                                >
                                    ‹
                                </button>

                                <button
                                    type="button"
                                    @click="siguiente()"
                                    aria-label="Contenido siguiente"
                                    class="absolute right-3 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white/95 text-xl font-bold text-slate-700 shadow-md transition hover:bg-white hover:text-slate-950"
                                >
                                    ›
                                </button>
                            @endif

                        </div>

                        {{-- CONTADOR DISCRETO --}}
                        @if ($multimedia->isNotEmpty())
                            <p class="mt-2 text-right text-xs text-slate-400">
                                <span x-text="indiceActual + 1"></span> / {{ $multimedia->count() }}
                            </p>
                        @endif
                    </div>

                </div>
            </div>

            {{-- INFORMACIÓN DEL PRODUCTO (5 columnas en escritorio) --}}
            <div class="flex min-w-0 flex-col justify-between lg:col-span-5">

                <div>

                    {{-- CATEGORÍA --}}
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                        {{ $producto->categoria?->nombre ?? 'General' }}
                    </span>

                    {{-- NOMBRE --}}
                    <h1 class="mt-4 text-2xl font-extrabold leading-tight text-slate-900 sm:text-3xl">
                        {{ $producto->nombre }}
                    </h1>

                    {{-- PRECIO --}}
                    <div class="mt-6 border-b border-slate-200 pb-6">

                        <p class="text-sm font-medium text-slate-500">
                            Precio
                        </p>

                        <p class="mt-1 text-4xl font-extrabold tracking-tight text-slate-900">
                            ${{ number_format((float) $producto->precio, 2) }}

                            <span class="text-base font-semibold text-slate-500">
                                MXN
                            </span>
                        </p>

                    </div>

                    {{-- DISPONIBILIDAD --}}
                    <div class="mt-6">

                        @if ($stockDisponible > 0)

                            <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">

                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>

                                Producto disponible

                            </div>

                            <p class="mt-2 text-sm text-slate-500">
                                {{ $stockDisponible }}
                                {{ $stockDisponible === 1 ? 'unidad disponible' : 'unidades disponibles' }}
                            </p>

                        @else

                            <div class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">

                                <span class="h-2 w-2 rounded-full bg-red-500"></span>

                                Producto agotado

                            </div>

                            <p class="mt-2 text-sm text-slate-500">
                                Actualmente no hay existencias disponibles.
                            </p>

                        @endif

                    </div>

                    {{-- DESCRIPCIÓN BREVE --}}
                    <div class="mt-7">

                        <h2 class="text-base font-bold text-slate-900">
                            Acerca de este producto
                        </h2>

                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                            {{ $producto->descripcion ?: 'Este producto no cuenta con una descripción.' }}
                        </p>

                    </div>

                </div>

                {{-- INFORMACIÓN DEL VENDEDOR --}}
                <div class="mt-8 rounded-xl border border-slate-200 bg-slate-50 p-4">

                    <h2 class="mb-4 text-sm font-bold text-slate-900">
                        Información del vendedor
                    </h2>

                    <div class="flex items-center gap-3">

                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-slate-200 text-lg font-bold text-slate-700">
                            {{ mb_strtoupper(mb_substr($producto->vendedor?->nombre_comercial ?? 'V', 0, 1)) }}
                        </div>

                        <div class="min-w-0">

                            <p class="truncate text-sm font-bold text-slate-900">
                                {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Vendedor de KUBI
                            </p>

                        </div>

                    </div>

                </div>

                {{-- REGRESAR AL CATÁLOGO --}}
                <div class="mt-6">

                    <a href="{{ route('home') }}"
                       class="block w-full rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-bold text-slate-700 transition hover:bg-slate-100">
                        Seguir explorando productos
                    </a>

                </div>

            </div>

        </section>

        {{-- INFORMACIÓN ADICIONAL --}}
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">

            <div class="border-b border-slate-200 pb-4">

                <h2 class="text-lg font-extrabold text-slate-900">
                    Descripción del producto
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Información proporcionada por el vendedor.
                </p>

            </div>

            <div class="mt-5">

                <p class="whitespace-pre-line text-sm leading-8 text-slate-600">
                    {{ $producto->descripcion ?: 'Este producto no cuenta con una descripción.' }}
                </p>

            </div>

        </section>

    </main>

    {{-- PIE DE PÁGINA --}}
    <footer class="mt-12 border-t border-slate-200 bg-white">

        <div class="mx-auto max-w-7xl px-4 py-6 text-center">

            <p class="text-lg font-extrabold text-slate-900">
                KUBI
            </p>

            <p class="mt-1 text-xs text-slate-500">
                © {{ date('Y') }} KUBI. Todos los derechos reservados.
            </p>

        </div>

    </footer>

</div>
