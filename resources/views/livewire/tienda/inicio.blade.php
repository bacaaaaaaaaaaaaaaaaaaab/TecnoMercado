<div class="min-h-screen bg-slate-50 text-slate-900">

    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

            <a href="{{ route('home') }}"
               class="shrink-0 text-3xl font-bold tracking-tight">
                //KUBI\\
            </a>

            <div class="w-full flex-1 sm:px-8">
                <label for="busqueda" class="sr-only">
                    Buscar productos
                </label>

                <input
                    id="busqueda"
                    type="search"
                    wire:model.live.debounce.350ms="busqueda"
                    placeholder="Buscar productos..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                >
            </div>

            <div class="shrink-0">
                @auth
                    <a href="{{ route('cuenta.perfil') }}"
                       class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium hover:bg-slate-100">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium hover:bg-slate-100">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN (CENTRADA) --}}
    <nav class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

            {{-- SELECTOR DE CATEGORÍAS --}}
            <div class="shrink-0">
                <select
                    id="categoria"
                    wire:model.live="categoriaSeleccionada"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                >
                    <option value="">Categorías</option>

                    @foreach ($this->categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}">
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- ENLACES DE NAVEGACIÓN --}}
            <a href="{{ route('home') }}" class="shrink-0 text-slate-900">
                Inicio
            </a>

            <a href="{{ route('carrito.index') }}"
               class="...">
                Carrito
            </a>

            <a href="{{ route('cuenta.notificaciones') }}" aria-disabled="true" class="shrink-0 text-slate-500">
                Notificaciones
            </a>

            <a href="{{ route('cuenta.favoritos') }}" aria-disabled="true" class="shrink-0 text-slate-500">
                Favoritos
            </a>

            <a href="{{route('cuenta.pedidos')}}" aria-disabled="true" class="shrink-0 text-slate-500">
                Mis pedidos
            </a>

        </div>
    </nav>


    {{-- CONTENIDO --}}
    <main class="mx-auto max-w-7xl px-4 py-6">
        <div>

            {{-- CATÁLOGO DE PRODUCTOS --}}
            <section id="productos" class="min-w-0">

                <div wire:loading.class="opacity-50"
                     class="transition-opacity">

                    {{-- CUADRÍCULA DE PRODUCTOS --}}
                    <div class="grid grid-cols-4 gap-4">

                        @forelse ($this->productos as $producto)

                            <article
                                wire:key="producto-{{ $producto->id_producto }}"
                                class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white"
                            >

                                {{-- IMAGEN DEL PRODUCTO --}}
                                <a
                                    href="{{ route('productos.detalle', [
                                        'id_producto' => $producto->id_producto
                                    ]) }}"
                                    class="flex aspect-[4/3] w-full items-center justify-center overflow-hidden bg-slate-100 p-2"
                                >
                                    @if ($producto->imagen_principal)
                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::url($producto->imagen_principal) }}"
                                            alt="{{ $producto->nombre }}"
                                            loading="lazy"
                                            class="h-full w-full object-contain"
                                        >
                                    @else
                                        <span class="text-sm text-slate-400">
                                            Sin imagen disponible
                                        </span>
                                    @endif
                                </a>

                                {{-- INFORMACIÓN DEL PRODUCTO --}}
                                <div class="flex flex-1 flex-col gap-2 p-3">

                                    <h2 class="line-clamp-2 min-h-10 text-sm font-medium">
                                        {{ $producto->nombre }}
                                    </h2>

                                    <p class="text-lg font-semibold">
                                        ${{ number_format((float) $producto->precio, 2) }}
                                        <span class="text-xs font-normal text-slate-500">
                                            MXN
                                        </span>
                                    </p>

                                    <p class="text-xs text-slate-500">
                                        {{ $producto->categoria?->nombre ?? 'General' }}
                                    </p>

                                    <p class="truncate text-xs text-slate-500">
                                        Vendedor:
                                        {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                                    </p>

                                    <p class="text-xs text-slate-500">
                                        Existencias:
                                        {{ max(
                                            0,
                                            (int) ($producto->inventario?->stock_fisico ?? 0)
                                            - (int) ($producto->inventario?->stock_reservado ?? 0)
                                        ) }}
                                    </p>

                                    <a
                                        href="{{ route('productos.detalle', [
                                            'id_producto' => $producto->id_producto
                                        ]) }}"
                                        class="mt-auto block rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium hover:bg-slate-100"
                                    >
                                        Consultar producto
                                    </a>

                                </div>
                            </article>

                        @empty

                            <div class="col-span-4 rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">

                                <p class="text-lg font-semibold">
                                    No se encontraron productos
                                </p>

                                <p class="mt-2 text-sm text-slate-500">
                                    Intenta cambiar la búsqueda o seleccionar otra categoría.
                                </p>

                                @if ($categoriaSeleccionada !== null || trim($busqueda) !== '')
                                    <button
                                        type="button"
                                        wire:click="seleccionarCategoria(null)"
                                        class="mt-4 rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100"
                                    >
                                        Mostrar todos los productos
                                    </button>
                                @endif

                            </div>

                        @endforelse

                    </div>
                </div>


                {{-- PAGINACIÓN --}}
                <div class="mt-6">
                    {{ $this->productos->links() }}
                </div>

            </section>

        </div>
    </main>

    {{-- PIE DE PÁGINA --}}
    <footer class="mt-12 border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 text-center">
            <p class="font-bold">//KUBI\\</p>
            <p class="mt-1 text-xs text-slate-500">
                © {{ date('Y') }} KUBI. Todos los derechos reservados.
            </p>
        </div>
    </footer>

</div>
