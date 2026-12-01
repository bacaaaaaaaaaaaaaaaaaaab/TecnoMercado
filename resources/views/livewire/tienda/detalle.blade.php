<div>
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
            ->filter()
            ->map(fn ($imagen) => \Illuminate\Support\Facades\Storage::url($imagen))
            ->values();

        $stockDisponible = max(
            0,
            (int) ($producto->inventario?->stock_fisico ?? 0)
            - (int) ($producto->inventario?->stock_reservado ?? 0)
        );
    @endphp

    {{-- Encabezado --}}
    <header>
        <a href="{{ route('home') }}">KUBI</a>

        <a href="{{ route('home') }}">
            Volver al catálogo
        </a>
    </header>

    <main>
        {{-- Migas de pan --}}
        <nav aria-label="Navegación">
            <a href="{{ route('home') }}">Inicio</a>

            <span>/</span>

            <span>
                {{ $producto->categoria?->nombre ?? 'General' }}
            </span>

            <span>/</span>

            <span>Detalle del producto</span>
        </nav>

        <section>
            {{-- Galería --}}
            <div>
                <div x-data="{ imagenActual: @js($imagenes->first()) }">

                    {{-- Imagen principal --}}
                    <div>
                        @if ($imagenes->isNotEmpty())
                            <img
                                :src="imagenActual"
                                alt="{{ $producto->nombre }}"
                            >
                        @else
                            <p>Este producto no tiene imágenes.</p>
                        @endif
                    </div>

                    {{-- Miniaturas --}}
                    @if ($imagenes->count() > 1)
                        <div>
                            @foreach ($imagenes as $imagen)
                                <button
                                    type="button"
                                    wire:key="imagen-producto-{{ $loop->index }}"
                                    @click="imagenActual = @js($imagen)"
                                    :aria-label="'Ver imagen {{ $loop->iteration }}'"
                                >
                                    <img
                                        src="{{ $imagen }}"
                                        alt="Imagen {{ $loop->iteration }} de {{ $producto->nombre }}"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Video --}}
                @if ($producto->video)
                    <section>
                        <h2>Video del producto</h2>

                        <video controls preload="metadata">
                            <source
                                src="{{ \Illuminate\Support\Facades\Storage::url($producto->video) }}"
                            >

                            Tu navegador no puede reproducir este video.
                        </video>
                    </section>
                @endif
            </div>

            {{-- Información del producto --}}
            <div>
                <section>
                    <span>
                        {{ $producto->categoria?->nombre ?? 'General' }}
                    </span>

                    <h1>{{ $producto->nombre }}</h1>

                    <div>
                        <p>Precio</p>

                        <p>
                            ${{ number_format((float) $producto->precio, 2) }}
                            MXN
                        </p>
                    </div>

                    {{-- Disponibilidad --}}
                    <div>
                        @if ($stockDisponible > 0)
                            <p>Producto disponible</p>

                            <p>
                                {{ $stockDisponible }}
                                {{ $stockDisponible === 1
                                    ? 'unidad disponible'
                                    : 'unidades disponibles' }}
                            </p>
                        @else
                            <p>Producto agotado</p>

                            <p>
                                Actualmente no hay existencias disponibles.
                            </p>
                        @endif
                    </div>

                    {{-- Descripción --}}
                    <div>
                        <h2>Descripción</h2>

                        <p>
                            {{ $producto->descripcion ?: 'Este producto no cuenta con una descripción.' }}
                        </p>
                    </div>
                </section>

                {{-- Información del vendedor --}}
                <section>
                    <h2>Información del vendedor</h2>

                    <div>
                        <span>
                            {{ mb_strtoupper(mb_substr($producto->vendedor?->nombre_comercial ?? 'V', 0, 1)) }}
                        </span>

                        <p>
                            {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                        </p>

                        <p>Vendedor de KUBI</p>
                    </div>
                </section>

                {{-- Acciones --}}
                <section>
                    <a href="{{ route('home') }}">
                        Volver a los productos
                    </a>
                </section>
            </div>
        </section>
    </main>

    {{-- Pie de página --}}
    <footer>
        <p>KUBI</p>

        <p>
            © {{ date('Y') }} KUBI. Todos los derechos reservados.
        </p>
    </footer>
</div>
