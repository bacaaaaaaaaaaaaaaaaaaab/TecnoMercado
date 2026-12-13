<x-layouts::auth :title="'Iniciar sesión'">

    <div class="mb-7 text-center">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-kubi-sky-soft text-kubi-blue">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM4 20a8 8 0 0 1 16 0H4Z"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-kubi-navy">
            Bienvenido de nuevo
        </h1>

        <p class="mt-2 text-sm text-kubi-muted">
            Inicia sesión para continuar en TecnoMercado.
        </p>
    </div>

    <x-auth-session-status
        class="mb-4 text-center"
        :status="session('status')"
    />

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
        @csrf

        <flux:input
            name="correo"
            label="Correo electrónico"
            :value="old('correo')"
            type="email"
            required
            autofocus
            autocomplete="email"
            placeholder="tucorreo@itsmotul.edu.mx"
        />

        <flux:input
            name="password"
            label="Contraseña"
            type="password"
            required
            autocomplete="current-password"
            placeholder="Ingresa tu contraseña"
            viewable
        />

        <flux:button
            variant="primary"
            type="submit"
            class="mt-2 w-full !bg-kubi-blue !text-white hover:!bg-kubi-navy"
            data-test="login-button"
        >
            Iniciar sesión
        </flux:button>
    </form>

    <div class="mt-7 border-t border-kubi-border pt-6 text-center">
        <p class="text-sm text-kubi-muted">
            ¿Todavía no tienes una cuenta?

            <flux:link
                :href="route('register')"
                wire:navigate
                class="font-semibold !text-kubi-blue hover:!text-kubi-navy"
            >
                Crear cuenta
            </flux:link>
        </p>
    </div>

</x-layouts::auth>