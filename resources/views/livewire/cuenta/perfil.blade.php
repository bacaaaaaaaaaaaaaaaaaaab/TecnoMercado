<div>

    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-3 sm:flex-row">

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
                    class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                >
            </form>

            <div class="shrink-0">
                @auth
                    <a href="{{ route('cuenta.perfil') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-2.5 text-sm font-medium hover:bg-kubi-sky-soft">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-2.5 text-sm font-medium hover:bg-kubi-sky-soft">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
    <nav class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-2.5 text-sm font-medium whitespace-nowrap">

            {{-- SELECTOR DE CATEGORÍAS --}}
            <form action="{{ route('home') }}" method="GET" class="shrink-0">
                <select
                    name="categoriaSeleccionada"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-1.5 text-sm font-medium outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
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

    {{-- CONTENIDO DEL PERFIL --}}
    <main class="min-h-screen bg-kubi-background text-kubi-text">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

            {{-- ENCABEZADO DE LA SECCIÓN --}}
            <header class="mb-6 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-kubi-navy">
                        Mi perfil
                    </h1>

                    <p class="mt-0.5 text-sm text-kubi-muted">
                        Administra la información de tu cuenta y tus actividades en KUBI.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('home') }}"
                       class="rounded-lg border border-kubi-border-strong px-4 py-2 text-sm font-medium hover:bg-kubi-sky-soft">
                        ← Volver a TecnoMercado
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-kubi-navy px-4 py-2 text-sm font-semibold text-kubi-surface hover:bg-kubi-blue">
                            Cerrar sesión
                        </button>
                    </form>
                </div>

            </header>

            {{-- MENSAJE DE ÉXITO --}}
            @if (session('success'))
                <p class="mb-4 rounded-lg border border-kubi-success/30 bg-kubi-success-soft px-4 py-2.5 text-sm text-kubi-success" role="status">
                    {{ session('success') }}
                </p>
            @endif

            {{-- DISTRIBUCIÓN DEL PERFIL (2 TARJETAS IGUALES LADO A LADO) --}}
            <div class="grid grid-cols-4 gap-4">

                {{-- INFORMACIÓN PERSONAL (MITAD IZQUIERDA) --}}
                <section class="col-span-2 flex flex-col overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface">

                    <header class="flex items-center gap-4 border-b border-kubi-border bg-kubi-sky-soft p-5">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-slate-900 text-lg font-bold text-kubi-surface">
                            {{ $usuario->initials() }}
                        </div>

                        <div>
                            <h2 class="text-lg font-bold text-kubi-navy">
                                {{ $usuario->name }}
                            </h2>

                            <p class="text-xs text-kubi-muted">
                                Información de tu cuenta
                            </p>
                        </div>
                    </header>

                    <div class="flex flex-1 flex-col gap-4 p-5">
                        <div class="grid grid-cols-2 gap-4">

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Nombre
                                </p>
                                <p class="mt-1 text-sm font-medium text-kubi-navy">
                                    {{ $usuario->nombre }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Apellidos
                                </p>
                                <p class="mt-1 text-sm font-medium text-kubi-navy">
                                    {{ $usuario->apellidos }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Correo electrónico
                                </p>
                                <p class="mt-1 break-all text-sm font-medium text-kubi-navy">
                                    {{ $usuario->correo }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Estado de la cuenta
                                </p>

                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold
                                    {{ $usuario->activo ? 'bg-kubi-success-soft text-kubi-success' : 'bg-kubi-danger-soft text-kubi-danger' }}">
                                    {{ $usuario->activo ? 'Activa' : 'Inactiva' }}
                                </span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Tipo de cuenta
                                </p>

                                <p class="mt-1 text-sm font-medium text-kubi-navy">
                                    @if ($vendedor && $vendedor->exists)
                                        Comprador y vendedor
                                    @else
                                        Comprador
                                    @endif
                                </p>
                            </div>

                        </div>
                    </div>
                </section>

                {{-- ACCESO COMERCIAL (MITAD DERECHA) --}}
                <aside class="col-span-2 flex flex-col overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface">

                    @if ($vendedor && $vendedor->exists)
                        <header class="flex items-center gap-4 border-b border-kubi-border bg-kubi-sky-soft p-5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-kubi-surface text-2xl">
                                🏪
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-kubi-navy">
                                    Tu perfil de vendedor
                                </h2>

                                <p class="text-xs text-kubi-muted">
                                    Perfil comercial activo en KUBI
                                </p>
                            </div>
                        </header>

                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <p class="text-sm text-kubi-muted">
                                Ya tienes un perfil comercial registrado en KUBI.
                            </p>

                            <div class="space-y-3 rounded-lg bg-kubi-surface-soft p-3.5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                        Nombre comercial
                                    </p>
                                    <p class="mt-0.5 text-sm font-medium text-kubi-navy">
                                        {{ $vendedor->nombre_comercial }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                        Estado
                                    </p>
                                    <p class="mt-0.5 text-sm font-medium text-kubi-navy">
                                        {{ ucfirst($vendedor->estado) }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('vendedor.perfil') }}"
                               class="mt-auto block rounded-lg border border-kubi-border-strong px-3 py-2 text-center text-sm font-medium hover:bg-kubi-sky-soft">
                                Entrar a mi perfil de vendedor
                            </a>
                        </div>

                    @else
                        <header class="flex items-center gap-4 border-b border-kubi-border bg-kubi-sky-soft p-5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-kubi-surface text-2xl">
                                🛍️
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-kubi-navy">
                                    ¿Quieres vender en KUBI?
                                </h2>

                                <p class="text-xs text-kubi-muted">
                                    Crea tu perfil comercial
                                </p>
                            </div>
                        </header>

                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <p class="text-sm text-kubi-muted">
                                Crea tu perfil comercial y comienza a ofrecer tus productos a otros usuarios.
                            </p>

                            <ul class="space-y-2 text-sm text-kubi-muted">
                                <li class="flex gap-2">
                                    <span class="font-bold text-kubi-navy">✓</span>
                                    Conserva tu cuenta de comprador.
                                </li>

                                <li class="flex gap-2">
                                    <span class="font-bold text-kubi-navy">✓</span>
                                    Registra el nombre de tu tienda.
                                </li>

                                <li class="flex gap-2">
                                    <span class="font-bold text-kubi-navy">✓</span>
                                    Publica y administra tus productos.
                                </li>
                            </ul>

                            <a href="{{ route('vendedor.convertirse') }}"
                               class="mt-auto block rounded-lg border border-kubi-border-strong px-3 py-2 text-center text-sm font-medium hover:bg-kubi-sky-soft">
                                Convertirme en vendedor
                            </a>
                        </div>

                    @endif

                </aside>

            </div>
        </div>
    </main>
</div>
