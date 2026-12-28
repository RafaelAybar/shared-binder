<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { login } from '@/routes';
    import { store } from '@/routes/register';
</script>

<AppHead title="Crear cuenta" />

<AuthLayout
    title="Crear cuenta"
    description="Tu nombre y apellidos aparecen en los documentos de los préstamos que firmes."
>
    <Form
        {...store.form()}
        resetOnSuccess={['password', 'password_confirmation']}
        class="flex flex-col gap-5"
    >
        {#snippet children({ errors, processing })}
            <div class="grid gap-5 sm:grid-cols-2">
                <FormField
                    label="Nombre"
                    name="nombre"
                    autocomplete="given-name"
                    required
                    error={errors.nombre}
                />
                <FormField
                    label="Apellidos"
                    name="apellidos"
                    autocomplete="family-name"
                    required
                    error={errors.apellidos}
                />
            </div>
            <FormField
                label="Nombre de usuario"
                name="nombre_usuario"
                autocomplete="username"
                required
                minlength={3}
                maxlength={30}
                hint="Con él te encuentran otros jugadores para pedirte un préstamo. Letras (con tilde o sin ella), números, guiones y guiones bajos."
                error={errors.nombre_usuario}
            />
            <FormField
                label="Correo"
                name="email"
                type="email"
                autocomplete="email"
                required
                hint="Te enviaremos un enlace para confirmarlo."
                error={errors.email}
            />
            <FormField
                label="Contraseña"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                error={errors.password}
            />
            <FormField
                label="Repite la contraseña"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
            <button type="submit" class="btn-primary" disabled={processing}>
                Crear cuenta
            </button>
        {/snippet}
    </Form>

    <p class="mt-6 text-sm">
        ¿Ya tienes cuenta?
        <Link href={login()} class="link">Inicia sesión</Link>
    </p>
</AuthLayout>
