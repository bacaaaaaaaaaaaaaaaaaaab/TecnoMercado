
<div class="min-h-screen bg-kubi-background text-kubi-navy">
    <div>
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
                        class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                    >
                </form>

                <div class="shrink-0">
                    @auth
                        <a href="{{ route('cuenta.perfil') }}"
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-surface-soft">
                            Mi cuenta
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-surface-soft">
                            Iniciar sesiÃ³n
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- SEGUNDA BARRA DE NAVEGACIÃ“N --}}
        <nav class="border-b border-kubi-border bg-kubi-surface">
            <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

                {{-- SELECTOR DE CATEGORÃAS --}}
                <form action="{{ route('home') }}" method="GET" class="shrink-0">
                    <select
                        name="categoriaSeleccionada"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                    >
                        <option value="">CategorÃ­as</option>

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

                {{-- ENLACES DE NAVEGACIÃ“N --}}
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
    </div>

    {{-- CONTENIDO DEL FORMULARIO --}}
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <header>
                <p class="text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                    KUBI Â· Perfil comercial
                </p>

                <h1 class="mt-1 text-2xl font-bold tracking-tight text-kubi-navy sm:text-3xl">
                    ConviÃ©rtete en vendedor
                </h1>

                <p class="mt-2 max-w-3xl text-sm text-kubi-muted">
                    Completa los datos de tu tienda. Tu cuenta actual seguirÃ¡
                    funcionando como comprador y tambiÃ©n tendrÃ¡ acceso a las
                    funciones de vendedor.
                </p>
            </header>

            <a href="{{ route('cuenta.perfil') }}"
               class="inline-flex shrink-0 items-center text-sm font-medium text-kubi-muted hover:text-kubi-text">
                â† Regresar a mi perfil
            </a>
        </div>

        @error('conversion')
        <div class="mb-6 rounded-xl border border-kubi-danger bg-kubi-danger-soft px-4 py-3 text-sm font-medium text-kubi-danger">
            {{ $message }}
        </div>
        @enderror

        <form wire:submit="convertir" class="space-y-6">

            <div class="grid grid-cols-4 gap-6">

                {{-- Datos personales --}}
                <section class="col-span-4 flex flex-col overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface shadow-sm lg:col-span-2">
                    <header class="border-b border-kubi-border bg-kubi-surface-soft px-6 py-4">
                        <h2 class="text-lg font-bold text-kubi-navy">
                            Tus datos personales
                        </h2>

                        <p class="mt-1 text-xs text-kubi-muted">
                            Estos datos se obtienen de tu cuenta y no necesitas
                            registrarlos nuevamente.
                        </p>
                    </header>

                    <div class="flex flex-1 flex-col justify-between space-y-4 p-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nombreUsuario" class="block text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Nombre
                                </label>
                                <input
                                    id="nombreUsuario"
                                    type="text"
                                    value="{{ $usuario->nombre }}"
                                    readonly
                                    class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-kubi-border bg-kubi-background px-3.5 py-2.5 text-sm font-medium text-kubi-muted outline-none"
                                >
                            </div>

                            <div>
                                <label for="apellidosUsuario" class="block text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                    Apellidos
                                </label>
                                <input
                                    id="apellidosUsuario"
                                    type="text"
                                    value="{{ $usuario->apellidos }}"
                                    readonly
                                    class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-kubi-border bg-kubi-background px-3.5 py-2.5 text-sm font-medium text-kubi-muted outline-none"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="correoUsuario" class="block text-xs font-semibold uppercase tracking-wide text-kubi-muted">
                                Correo electrÃ³nico
                            </label>
                            <input
                                id="correoUsuario"
                                type="email"
                                value="{{ $usuario->correo }}"
                                readonly
                                class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-kubi-border bg-kubi-background px-3.5 py-2.5 text-sm font-medium text-kubi-muted outline-none"
                            >
                        </div>

                        <aside class="rounded-lg border border-kubi-border bg-kubi-background p-4 text-sm leading-6 text-kubi-muted">
                            <strong class="font-semibold text-kubi-navy">Importante:</strong>

                            Al completar el registro no perderÃ¡s tu cuenta de
                            comprador. Se agregarÃ¡ tu perfil de vendedor a la misma cuenta.
                        </aside>
                    </div>
                </section>

                {{-- Datos comerciales --}}
                <section class="col-span-4 flex flex-col overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface shadow-sm lg:col-span-2">
                    <header class="border-b border-kubi-border bg-kubi-surface-soft px-6 py-4">
                        <h2 class="text-lg font-bold text-kubi-navy">
                            InformaciÃ³n de tu tienda
                        </h2>

                        <p class="mt-1 text-xs text-kubi-muted">
                            Estos datos identificarÃ¡n tu perfil comercial
                            dentro de KUBI.
                        </p>
                    </header>

                    <div class="flex-1 space-y-4 p-6">
                        <div>
                            <label for="nombreComercial" class="block text-xs font-semibold uppercase tracking-wide text-kubi-navy">
                                Nombre comercial *
                            </label>

                            <input
                                id="nombreComercial"
                                type="text"
                                wire:model="nombreComercial"
                                maxlength="150"
                                placeholder="Ej. Mi tienda KUBI"
                                class="mt-1.5 w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-3.5 py-2.5 text-sm text-kubi-navy outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                            >

                            @error('nombreComercial')
                            <p class="mt-1 text-xs font-medium text-kubi-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="descripcion" class="block text-xs font-semibold uppercase tracking-wide text-kubi-navy">
                                DescripciÃ³n de tu tienda
                            </label>

                            <textarea
                                id="descripcion"
                                wire:model="descripcion"
                                rows="4"
                                maxlength="1000"
                                placeholder="CuÃ©ntales a los compradores quÃ© productos ofrecerÃ¡s..."
                                class="mt-1.5 w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-3.5 py-2.5 text-sm text-kubi-navy outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                            ></textarea>

                            @error('descripcion')
                            <p class="mt-1 text-xs font-medium text-kubi-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="telefonoContacto" class="block text-xs font-semibold uppercase tracking-wide text-kubi-navy">
                                TelÃ©fono de contacto
                            </label>

                            <input
                                id="telefonoContacto"
                                type="tel"
                                wire:model="telefonoContacto"
                                maxlength="20"
                                placeholder="NÃºmero de contacto"
                                class="mt-1.5 w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-3.5 py-2.5 text-sm text-kubi-navy outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                            >

                            @error('telefonoContacto')
                            <p class="mt-1 text-xs font-medium text-kubi-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

            </div>

            {{-- Botones de acciÃ³n --}}
            <div class="flex flex-wrap items-center justify-end gap-3 rounded-xl border border-kubi-border bg-kubi-surface px-6 py-4 shadow-sm">
                <a href="{{ route('cuenta.perfil') }}"
                   class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-5 py-2.5 text-sm font-medium text-kubi-navy transition hover:bg-kubi-surface-soft">
                    Cancelar
                </a>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="convertir"
                    class="cursor-pointer rounded-lg border border-kubi-border-strong bg-kubi-surface-soft px-6 py-2.5 text-sm font-semibold text-kubi-navy transition hover:bg-kubi-sky-soft disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="convertir">
                        Crear mi perfil de vendedor
                    </span>

                    <span wire:loading wire:target="convertir">
                        Creando perfil...
                    </span>
                </button>
            </div>
        </form>
    </main>
</div>
