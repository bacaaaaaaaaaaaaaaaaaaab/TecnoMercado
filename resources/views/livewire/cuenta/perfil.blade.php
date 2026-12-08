<div>
    <div>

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

        <div>
            <a href="{{ route('home') }}">
                Volver a KUBI
            </a>

            <h1>Mi perfil</h1>

            <p>
                Administra la información de tu cuenta y tus actividades en KUBI.
            </p>
        </div>

        @if (session('success'))
            <div>
                {{ session('success') }}
            </div>
        @endif

        <div>
            {{-- Información personal --}}
            <section>
                <div>
                    <div>
                        {{ $usuario->initials() }}
                    </div>

                    <div>
                        <h2>{{ $usuario->name }}</h2>
                        <p>Información de tu cuenta</p>
                    </div>
                </div>

                <div>
                    <div>
                        <p>Nombre</p>
                        <p>{{ $usuario->nombre }}</p>
                    </div>

                    <div>
                        <p>Apellidos</p>
                        <p>{{ $usuario->apellidos }}</p>
                    </div>

                    <div>
                        <p>Correo electrónico</p>
                        <p>{{ $usuario->correo }}</p>
                    </div>

                    <div>
                        <p>Estado de la cuenta</p>
                        <span>
                            {{ $usuario->activo ? 'Activa' : 'Inactiva' }}
                        </span>
                    </div>

                    <div>
                        <p>Tipo de cuenta</p>

                        <p>
                            @if ($vendedor)
                                Comprador y vendedor
                            @else
                                Comprador
                            @endif
                        </p>
                    </div>
                </div>
            </section>

            {{-- Acceso comercial --}}
            <aside>
                @if ($vendedor)
                    <div>🏪</div>

                    <h2>Tu perfil de vendedor</h2>

                    <p>
                        Ya tienes un perfil comercial registrado en KUBI.
                    </p>

                    <div>
                        <p>Nombre comercial</p>
                        <p>{{ $vendedor->nombre_comercial }}</p>

                        <p>Estado</p>
                        <p>{{ ucfirst($vendedor->estado) }}</p>
                    </div>

                    <a href="{{ route('vendedor.perfil') }}">
                        Entrar a mi perfil de vendedor
                    </a>
                @else
                    <div>🛍️</div>

                    <h2>¿Quieres vender en KUBI?</h2>

                    <p>
                        Crea tu perfil comercial y comienza a ofrecer tus productos a otros usuarios.
                    </p>

                    <ul>
                        <li>Conserva tu cuenta de comprador.</li>
                        <li>Registra el nombre de tu tienda.</li>
                        <li>Publica y administra tus productos.</li>
                    </ul>

                    <a href="{{ route('vendedor.convertirse') }}">
                        Convertirme en vendedor
                    </a>
                @endif
            </aside>
        </div>
    </div>
</div>
