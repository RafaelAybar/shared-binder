<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import { home } from '@/routes';

    let {
        title,
        description = '',
        children,
    }: { title: string; description?: string; children: Snippet } = $props();
</script>

<div
    class="flex min-h-screen flex-col items-center justify-center bg-brand-mist px-4 py-10 text-brand-navy"
>
    <Link
        href={home()}
        class="mb-8 text-3xl"
        aria-label="Shared Binder: inicio"
    >
        <AppLogo />
    </Link>
    <main
        class="w-full max-w-md rounded-2xl border border-brand-line bg-white p-6 shadow-sm sm:p-8"
    >
        <h1 class="text-2xl font-extrabold tracking-tight">{title}</h1>
        {#if description}
            <p class="mt-2 text-brand-muted">{description}</p>
        {/if}
        <div class="mt-6">
            {@render children()}
        </div>
    </main>
</div>
