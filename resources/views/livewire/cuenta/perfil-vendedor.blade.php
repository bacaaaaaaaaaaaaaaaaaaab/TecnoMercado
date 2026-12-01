<div>
    <header>
        <a href="{{ route('home') }}">KUBI</a>

        <a href="{{ route('cuenta.perfil') }}">
            Vista Comprador
        </a>
    </header>

    <main>
        <section>
            <h1>Panel del Vendedor</h1>
            <p>Bienvenido, {{ $vendedor->nombre_comercial }}.</p>
        </section>

        {{-- Información de la tienda --}}
        <section>
            <h2>Información de tu tienda</h2>

            <p>
                {{ $vendedor->descripcion ?: 'Aún no has agregado una descripción.' }}
            </p>

            <p>
                Estado:
                <span>{{ ucfirst($vendedor->estado) }}</span>
            </p>
        </section>

        {{-- Indicadores --}}
        <section>
            <h2>Resumen de tu tienda</h2>

            <article>
                <h3>Productos registrados</h3>
                <p>{{ $vendedor->productos_count }}</p>
            </article>

            <article>
                <h3>Pedidos recibidos</h3>
                <p>{{ $vendedor->pedidos_vendedor_count }}</p>
            </article>
        </section>

        {{-- Próximos módulos --}}
        <section>
            <h2>Administración de tu tienda</h2>

            <p>
                Desde este panel podrás administrar tus publicaciones,
                inventario y solicitudes de pedidos.
            </p>
        </section>
    </main>
</div>
