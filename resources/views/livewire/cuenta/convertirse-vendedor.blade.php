
<div>
    <main>
        <a href="{{ route('cuenta.perfil') }}">
            Regresar a mi perfil
        </a>

        <header>
            <p>KUBI · Perfil comercial</p>

            <h1>Conviértete en vendedor</h1>

            <p>
                Completa los datos de tu tienda. Tu cuenta actual seguirá
                funcionando como comprador y también tendrá acceso a las
                funciones de vendedor.
            </p>
        </header>

        @error('conversion')
        <div>
            {{ $message }}
        </div>
        @enderror

        <form wire:submit="convertir">

            {{-- Datos personales --}}
            <section>
                <h2>Tus datos personales</h2>

                <p>
                    Estos datos se obtienen de tu cuenta y no necesitas
                    registrarlos nuevamente.
                </p>

                <div>
                    <label for="nombreUsuario">Nombre</label>
                    <input
                        id="nombreUsuario"
                        type="text"
                        value="{{ $usuario->nombre }}"
                        readonly
                    >
                </div>

                <div>
                    <label for="apellidosUsuario">Apellidos</label>
                    <input
                        id="apellidosUsuario"
                        type="text"
                        value="{{ $usuario->apellidos }}"
                        readonly
                    >
                </div>

                <div>
                    <label for="correoUsuario">Correo electrónico</label>
                    <input
                        id="correoUsuario"
                        type="email"
                        value="{{ $usuario->correo }}"
                        readonly
                    >
                </div>
            </section>

            {{-- Datos comerciales --}}
            <section>
                <h2>Información de tu tienda</h2>

                <p>
                    Estos datos identificarán tu perfil comercial
                    dentro de KUBI.
                </p>

                <div>
                    <label for="nombreComercial">
                        Nombre comercial *
                    </label>

                    <input
                        id="nombreComercial"
                        type="text"
                        wire:model="nombreComercial"
                        maxlength="150"
                        placeholder="Ej. Mi tienda KUBI"
                    >

                    @error('nombreComercial')
                    <p>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="descripcion">
                        Descripción de tu tienda
                    </label>

                    <textarea
                        id="descripcion"
                        wire:model="descripcion"
                        rows="4"
                        maxlength="1000"
                        placeholder="Cuéntales a los compradores qué productos ofrecerás..."
                    ></textarea>

                    @error('descripcion')
                    <p>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="telefonoContacto">
                        Teléfono de contacto
                    </label>

                    <input
                        id="telefonoContacto"
                        type="tel"
                        wire:model="telefonoContacto"
                        maxlength="20"
                        placeholder="Número de contacto"
                    >

                    @error('telefonoContacto')
                    <p>{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <aside>
                <strong>Importante:</strong>

                Al completar el registro no perderás tu cuenta de
                comprador. Se agregará tu perfil de vendedor a la misma cuenta.
            </aside>

            <div>
                <a href="{{ route('cuenta.perfil') }}">
                    Cancelar
                </a>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="convertir"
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
