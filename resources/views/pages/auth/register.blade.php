<x-layouts::auth :title="'Crear cuenta'">

    <div class="mb-7 text-center">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-kubi-sky-soft text-kubi-blue">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-kubi-navy">
            Crea tu cuenta
        </h1>

        <p class="mt-2 text-sm text-kubi-muted">
            Regístrate para comenzar a comprar y vender en TecnoMercado.
        </p>
    </div>

    <x-auth-session-status
        class="mb-4 text-center"
        :status="session('status')"
    />

    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
        @csrf

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <flux:input
                name="nombre"
                label="Nombre"
                :value="old('nombre')"
                type="text"
                required
                autofocus
                autocomplete="given-name"
                placeholder="Tu nombre"
            />

            <flux:input
                name="apellidos"
                label="Apellidos"
                :value="old('apellidos')"
                type="text"
                required
                autocomplete="family-name"
                placeholder="Tus apellidos"
            />
        </div>

        <flux:input
            name="correo"
            label="Correo electrónico institucional"
            :value="old('correo')"
            type="email"
            required
            autocomplete="email"
            placeholder="matricula@itsmotul.edu.mx"
        />

        <flux:input
            name="contrasena"
            label="Contraseña"
            type="password"
            required
            autocomplete="new-password"
            placeholder="Crea una contraseña"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />

        <flux:input
            name="contrasena_confirmation"
            label="Confirmar contraseña"
            type="password"
            required
            autocomplete="new-password"
            placeholder="Repite tu contraseña"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />

        <p class="text-xs leading-relaxed text-kubi-muted">
            Utiliza tu correo institucional para crear tu cuenta de TecnoMercado.
        </p>

        <flux:button
            type="submit"
            variant="primary"
            class="mt-2 w-full !bg-kubi-blue !text-white hover:!bg-kubi-navy"
            data-test="register-user-button"
        >
            Crear mi cuenta
        </flux:button>
    </form>

    <div class="mt-7 border-t border-kubi-border pt-6 text-center">
        <p class="text-sm text-kubi-muted">
            ¿Ya tienes una cuenta?

            <flux:link
                :href="route('login')"
                wire:navigate
                class="font-semibold !text-kubi-blue hover:!text-kubi-navy"
            >
                Iniciar sesión
            </flux:link>
        </p>
    </div>

</x-layouts::auth>