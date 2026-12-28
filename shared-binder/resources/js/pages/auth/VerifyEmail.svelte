<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { logout } from '@/routes';
    import { send } from '@/routes/verification';

    let { status = null }: { status?: string | null } = $props();
</script>

<AppHead title="Confirma tu correo" />

<AuthLayout
    title="Confirma tu correo"
    description="Te hemos enviado un enlace a {page.props.auth.user
        ?.email}. Ábrelo para confirmar que el correo es tuyo: los préstamos se firman desde él."
>
    {#if status === 'verification-link-sent'}
        <p class="mb-4 rounded-lg bg-brand-mist p-3 text-sm" role="status">
            Te hemos enviado un enlace nuevo.
        </p>
    {:else if status === 'verification-link-invalid'}
        <p class="mb-4 rounded-lg bg-brand-mist p-3 text-sm" role="status">
            Ese enlace ha caducado o no es válido. Pide otro con el botón.
        </p>
    {/if}

    <Form {...send.form()} class="flex flex-col gap-4">
        {#snippet children({ processing })}
            <button type="submit" class="btn-primary" disabled={processing}>
                Reenviar el enlace
            </button>
        {/snippet}
    </Form>

    <p class="mt-6 text-sm">
        ¿No es tu cuenta?
        <Link href={logout()} as="button" class="link">Cerrar sesión</Link>
    </p>
</AuthLayout>
