<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { login } from '@/routes';
    import { email } from '@/routes/password';

    let { status = null }: { status?: string | null } = $props();
</script>

<AppHead title="Recuperar la contraseña" />

<AuthLayout
    title="Recuperar la contraseña"
    description="Escribe tu correo y te enviaremos un enlace para elegir una contraseña nueva."
>
    {#if status}
        <p class="mb-4 rounded-lg bg-brand-mist p-3 text-sm" role="status">
            {status}
        </p>
    {/if}

    <Form {...email.form()} class="flex flex-col gap-5">
        {#snippet children({ errors, processing })}
            <FormField
                label="Correo"
                name="email"
                type="email"
                autocomplete="email"
                required
                error={errors.email}
            />
            <button type="submit" class="btn-primary" disabled={processing}>
                Enviar el enlace
            </button>
        {/snippet}
    </Form>

    <p class="mt-6 text-sm">
        <Link href={login()} class="link">Volver a iniciar sesión</Link>
    </p>
</AuthLayout>
