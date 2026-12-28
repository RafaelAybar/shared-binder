<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import { home, login, logout, register } from '@/routes';
    import { index as cardsIndex } from '@/routes/cards';
    import { notice } from '@/routes/verification';

    let { children }: { children: Snippet } = $props();

    const user = $derived(page.props.auth.user);
</script>

<div class="flex min-h-screen flex-col bg-white text-brand-navy">
    <header class="border-b border-brand-line">
        <div
            class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3 sm:px-6"
        >
            <Link
                href={home()}
                class="text-xl"
                aria-label="Shared Binder: inicio"
            >
                <AppLogo />
            </Link>
            <nav class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <Link href={cardsIndex()} class="link">Catálogo</Link>
                {#if user}
                    <span class="text-brand-muted">@{user.nombre_usuario}</span>
                    <Link href={logout()} as="button" class="btn-secondary">
                        Cerrar sesión
                    </Link>
                {:else}
                    <Link href={login()} class="link">Iniciar sesión</Link>
                    <Link href={register()} class="btn-primary">
                        Crear cuenta
                    </Link>
                {/if}
            </nav>
        </div>
    </header>

    {#if user && !user.email_verified_at}
        <div class="bg-brand-mist">
            <p class="mx-auto max-w-6xl px-4 py-2 text-sm sm:px-6">
                Aún no has confirmado tu correo, y lo necesitas para firmar
                préstamos.
                <Link href={notice()} class="link">Confirmar el correo</Link>
            </p>
        </div>
    {/if}

    <div class="flex-1">
        {@render children()}
    </div>

    <footer class="border-t border-brand-line bg-brand-mist">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-brand-muted sm:px-6"
        >
            <p>
                Los datos y las imágenes de las cartas de Magic: The Gathering
                son de
                <a href="https://scryfall.com" class="link">Scryfall</a>.
            </p>
            <p>
                Shared Binder no está afiliado ni respaldado por Wizards of the
                Coast ni por los editores de los demás juegos. Magic: The
                Gathering es una marca de Wizards of the Coast LLC.
            </p>
        </div>
    </footer>
</div>
