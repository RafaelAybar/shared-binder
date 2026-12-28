<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { register } from '@/routes';
    import { store } from '@/routes/login';
    import { request } from '@/routes/password';

    let { status = null }: { status?: string | null } = $props();
</script>

<AppHead title="Iniciar sesión" />

<AuthLayout
    title="Iniciar sesión"
    description="Entra con tu correo y tu contraseña."
>
    {#if status}
        <p class="mb-4 rounded-lg bg-brand-mist p-3 text-sm" role="status">
            {status}
        </p>
    {/if}

    <Form
        {...store.form()}
        resetOnSuccess={['password']}
        class="flex flex-col gap-5"
    >
        {#snippet children({ errors, processing })}
            <FormField
                label="Correo"
                name="email"
                type="email"
                autocomplete="email"
                required
                error={errors.email}
            />
            <FormField
                label="Contraseña"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                error={errors.password}
            />
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" class="size-4" />
                Mantener la sesión iniciada
            </label>
            <button type="submit" class="btn-primary" disabled={processing}>
                Iniciar sesión
            </button>
        {/snippet}
    </Form>

    <div class="mt-6 flex flex-col gap-2 text-sm">
        <Link href={request()} class="link">¿Has olvidado la contraseña?</Link>
        <p>
            ¿No tienes cuenta?
            <Link href={register()} class="link">Crea una</Link>
        </p>
    </div>
</AuthLayout>
