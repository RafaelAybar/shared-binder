<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { store } from '@/routes/password/confirm';
</script>

<AppHead title="Confirma tu contraseña" />

<AuthLayout
    title="Confirma tu contraseña"
    description="Por seguridad, escribe tu contraseña antes de seguir."
>
    <Form {...store.form()} resetOnSuccess class="flex flex-col gap-5">
        {#snippet children({ errors, processing })}
            <FormField
                label="Contraseña"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                error={errors.password}
            />
            <button type="submit" class="btn-primary" disabled={processing}>
                Confirmar
            </button>
        {/snippet}
    </Form>
</AuthLayout>
