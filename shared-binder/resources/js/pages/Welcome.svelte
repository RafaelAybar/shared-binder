<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import LogoMark from '@/components/LogoMark.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { register } from '@/routes';
    import { index as cardsIndex } from '@/routes/cards';

    const user = $derived(page.props.auth.user);

    const features = [
        {
            title: 'Tu carpeta',
            text: 'Registra tus cartas de cada juego con su edición, idioma, acabado y estado, y monta mazos con ellas. Es privada salvo que decidas hacerla pública.',
        },
        {
            title: 'Préstamos con testigo',
            text: 'Al prestar cartas se genera un PDF con cada carta, su estado y fotos de sus dos caras. Lo firmáis los dos y Shared Binder lo sella. Al devolverlas, igual.',
        },
        {
            title: 'El estado, sin discusiones',
            text: 'El estado de cada carta sigue la guía de condiciones de Cardmarket, así que «casi nueva» significa lo mismo para los dos.',
        },
    ];

    const steps = [
        {
            title: 'Quien presta registra el préstamo',
            text: 'Elige las cartas de su carpeta, indica su estado y sube fotos del anverso y del reverso. Shared Binder genera el PDF del préstamo.',
        },
        {
            title: 'Los dos lo firmáis',
            text: 'Cada uno recibe un enlace por correo y firma con un botón, después de iniciar sesión. Primero quien presta y después quien recibe.',
        },
        {
            title: 'Shared Binder lo sella',
            text: 'Cada firma queda sellada con el certificado de Shared Binder, y el PDF firmado os llega a los dos por correo.',
        },
        {
            title: 'La devolución, igual',
            text: 'Cuando vuelven las cartas, quien presta registra su estado con fotos nuevas, y los dos firmáis el PDF de la devolución.',
        },
    ];

    const games = [
        'Yu-Gi-Oh!',
        'Digimon Card Game',
        'Gundam',
        'One Piece',
        'Pokémon',
    ];
</script>

<AppHead title="Tu colección TCG, siempre en juego" />

<AppLayout>
    <section
        class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 sm:px-6 md:grid-cols-[3fr_2fr] md:py-20"
    >
        <div>
            <p
                class="text-sm font-semibold tracking-[0.2em] text-brand-muted uppercase"
            >
                Colección · Préstamos · TCG
            </p>
            <h1
                class="mt-4 text-4xl font-extrabold tracking-tight text-balance sm:text-5xl"
            >
                Tu colección TCG, siempre en juego.
            </h1>
            <p class="mt-5 max-w-xl text-lg text-brand-muted">
                Shared Binder guarda tu colección de cartas y deja constancia de
                los préstamos entre jugadores: qué cartas, en qué estado y con
                qué fotos, firmado por los dos.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                {#if user}
                    <Link href={cardsIndex()} class="btn-primary">
                        Ir al catálogo
                    </Link>
                {:else}
                    <Link href={register()} class="btn-primary">
                        Crear cuenta
                    </Link>
                    <Link href={cardsIndex()} class="btn-secondary">
                        Ver el catálogo
                    </Link>
                {/if}
            </div>
        </div>
        <div
            class="flex flex-col items-center gap-4 rounded-3xl bg-brand-navy px-6 py-12 text-white"
        >
            <LogoMark tone="dark" class="size-32 sm:size-40" />
            <p class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                Shared<span class="text-brand-red">Binder</span>
            </p>
        </div>
    </section>

    <section class="bg-brand-mist">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h2 class="text-3xl font-extrabold tracking-tight">
                Qué es Shared Binder
            </h2>
            <ul class="mt-8 grid gap-5 md:grid-cols-3">
                {#each features as feature (feature.title)}
                    <li
                        class="rounded-2xl border border-brand-line bg-white p-6"
                    >
                        <h3 class="text-xl font-semibold">{feature.title}</h3>
                        <p class="mt-2 text-brand-muted">{feature.text}</p>
                    </li>
                {/each}
            </ul>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <h2 class="text-3xl font-extrabold tracking-tight">
            Cómo funciona un préstamo
        </h2>
        <ol class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            {#each steps as step, index (step.title)}
                <li class="flex flex-col gap-2">
                    <span
                        class="flex size-10 items-center justify-center rounded-full bg-brand-navy font-extrabold text-white"
                        aria-hidden="true"
                    >
                        {index + 1}
                    </span>
                    <h3 class="text-lg font-semibold">{step.title}</h3>
                    <p class="text-brand-muted">{step.text}</p>
                </li>
            {/each}
        </ol>
        <p class="mt-8 max-w-3xl text-brand-muted">
            Hasta que firma quien recibe, quien presta puede corregir el
            préstamo o cancelarlo. Si quien recibe no lo firma en dos semanas,
            caduca.
        </p>
    </section>

    <section class="bg-brand-mist">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h2 class="text-3xl font-extrabold tracking-tight">Alcance</h2>
            <p class="mt-3 max-w-3xl text-lg text-brand-muted">
                Un préstamo es un pacto entre dos personas firmado por ellas.
                Shared Binder es su testigo imparcial.
            </p>
            <div class="mt-8 grid gap-5 md:grid-cols-2">
                <div class="rounded-2xl border border-brand-line bg-white p-6">
                    <h3 class="text-xl font-semibold">Qué hace</h3>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-brand-muted">
                        <li>
                            Deja constancia de qué cartas se prestan, en qué
                            estado, entre quién y cuándo se firma cada paso.
                        </li>
                        <li>
                            Genera el PDF del préstamo y el de la devolución,
                            con fotos de las dos caras de cada carta.
                        </li>
                        <li>
                            Sella cada firma, de modo que cualquier cambio
                            posterior en el PDF se detecta.
                        </li>
                        <li>
                            Envía el PDF firmado a los dos jugadores, que así
                            tienen su propia copia.
                        </li>
                    </ul>
                </div>
                <div class="rounded-2xl border border-brand-line bg-white p-6">
                    <h3 class="text-xl font-semibold">Qué no hace</h3>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-brand-muted">
                        <li>
                            No media entre jugadores. Si hay un desacuerdo, como
                            unas cartas que no vuelven, solo deja constancia; se
                            aclara fuera de la aplicación.
                        </li>
                        <li>
                            No tiene validez jurídica por sí mismo. Es una firma
                            electrónica simple, que sirve como prueba pero no
                            equivale a firmar con un certificado cualificado,
                            como el de la FNMT.
                        </li>
                        <li>
                            No enseña tu colección a nadie sin tu permiso: tu
                            carpeta es privada hasta que la haces pública.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section
        class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2"
    >
        <div>
            <h2 class="text-3xl font-extrabold tracking-tight">Juegos</h2>
            <p class="mt-4 text-lg">
                <strong class="font-semibold">Magic: The Gathering</strong>
                <span class="text-brand-muted">
                    ya tiene el catálogo, con todas las ediciones e idiomas de
                    Scryfall.
                </span>
            </p>
            <p class="mt-3 text-brand-muted">
                Más adelante: {games.join(', ')}.
            </p>
        </div>
        <div class="rounded-2xl border border-brand-line p-6">
            <h2 class="text-xl font-semibold">Estado del proyecto</h2>
            <p class="mt-2 text-brand-muted">
                Shared Binder está en desarrollo. Hoy puedes crear tu cuenta y
                buscar en el catálogo de Magic; las carpetas, los mazos y los
                préstamos llegan después.
            </p>
            <div class="mt-5">
                {#if user}
                    <Link href={cardsIndex()} class="btn-primary">
                        Ir al catálogo
                    </Link>
                {:else}
                    <Link href={register()} class="btn-primary">
                        Crear cuenta
                    </Link>
                {/if}
            </div>
        </div>
    </section>
</AppLayout>
