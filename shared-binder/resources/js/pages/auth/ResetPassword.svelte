<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { update } from '@/routes/password';

    let { email, token }: { email: string; token: string } = $props();
</script>

<AppHead title="Nueva contraseña" />

<AuthLayout
    title="Nueva contraseña"
    description="Elige la contraseña nueva de tu cuenta."
>
    <Form
        {...update.form()}
        resetOnSuccess={['password', 'password_confirmation']}
        class="flex flex-col gap-5"
    >
        {#snippet children({ errors, processing })}
            <input type="hidden" name="token" value={token} />
            <FormField
                label="Correo"
                name="email"
                type="email"
                autocomplete="email"
                value={email}
                readonly={email !== ''}
                required
                error={errors.email}
            />
            <FormField
                label="Contraseña nueva"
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
                Cambiar la contraseña
            </button>
        {/snippet}
    </Form>
</AuthLayout>
