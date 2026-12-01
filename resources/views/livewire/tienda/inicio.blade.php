<div>
    {{-- Barra superior --}}
    <header>
        <a href="{{ route('home') }}">
            KUBI
        </a>

        {{-- Buscador --}}
        <div>
            <label for="busqueda">Buscar productos</label>

            <input
                id="busqueda"
                type="search"
                wire:model.live.debounce.350ms="busqueda"
                placeholder="Buscar productos..."
            >
        </div>

        {{-- Sesión --}}
        <div>
            @auth
                <a href="{{ route('cuenta.perfil') }}">
                    Mi cuenta
                </a>
            @else
                <a href="{{ route('login') }}">
                    Iniciar sesión
                </a>
            @endauth
        </div>
    </header>

    {{-- Navegación y categorías --}}
    <div>
        {{-- Menú de categorías --}}
        <div
            x-data="{ abierto: false }"
            @click.outside="abierto = false"
        >
            <button
                type="button"
                @click="abierto = !abierto"
                :aria-expanded="abierto"
            >
                Categorías
            </button>

            <div x-cloak x-show="abierto" x-transition>
                <p>Explorar categorías</p>

                <ul>
                    <li>
                        <button
                            type="button"
                            wire:click="seleccionarCategoria(null)"
                            @click="abierto = false"
                        >
                            Todas las categorías
                        </button>
                    </li>

                    @foreach ($this->categorias as $categoria)
                        <li wire:key="menu-categoria-{{ $categoria->id_categoria }}">
                            <button
                                type="button"
                                wire:click="seleccionarCategoria({{ $categoria->id_categoria }})"
                                @click="abierto = false"
                            >
                                {{ $categoria->nombre }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Navegación --}}
        <nav>
            <a href="{{ route('home') }}">Inicio</a>
            <a href="#">Carrito</a>
            <a href="#">Notificaciones</a>
            <a href="#">Favoritos</a>
            <a href="#">Mis pedidos</a>
        </nav>
    </div>

    {{-- Catálogo --}}
    <main>
        <section id="productos">
            <h1>Catálogo de productos</h1>

            <div wire:loading.class="opacity-50">
                @forelse ($this->productos as $producto)
                    <article wire:key="producto-{{ $producto->id_producto }}">

                        {{-- Imagen --}}
                        <div>
                            @if ($producto->imagen_principal)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::url($producto->imagen_principal) }}"
                                    alt="{{ $producto->nombre }}"
                                    loading="lazy"
                                >
                            @else
                                <p>Sin imagen</p>
                            @endif
                        </div>

                        {{-- Información --}}
                        <h2>{{ $producto->nombre }}</h2>

                        <p>
                            ${{ number_format((float) $producto->precio, 2) }}
                            MXN
                        </p>

                        <p>Disponible</p>

                        <p>
                            Categoría:
                            {{ $producto->categoria?->nombre ?? 'General' }}
                        </p>

                        <p>
                            Vendedor:
                            {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                        </p>

                        <p>
                            Existencias:
                            {{ (int) ($producto->inventario?->stock_fisico ?? 0)
                                - (int) ($producto->inventario?->stock_reservado ?? 0) }}
                        </p>

                        {{-- Acciones --}}
                        <div>
                            <a href="{{ route('productos.detalle', [
                                'id_producto' => $producto->id_producto
                            ]) }}">
                                Consultar producto
                            </a>

                            <button type="button" disabled>
                                Agregar al carrito
                            </button>
                        </div>
                    </article>
                @empty
                    <p>No se encontraron productos.</p>
                @endforelse
            </div>

            {{-- Paginación --}}
            {{ $this->productos->links() }}
        </section>
    </main>

    {{-- Pie de página --}}
    <footer>
        <p>KUBI</p>
        <p>© {{ date('Y') }} KUBI. Todos los derechos reservados.</p>
    </footer>
</div>
