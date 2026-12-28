<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { index as cardsIndex } from '@/routes/cards';

    type Card = {
        id: string;
        name: string;
        printed_name: string | null;
        lang: string;
        collector_number: string;
        rarity: string;
        mana_cost: string | null;
        type_line: string | null;
        image_small_url: string | null;
        mtg_set: { id: string; code: string; name: string };
    };

    type Paginated<T> = {
        data: T[];
        current_page: number;
        last_page: number;
        total: number;
        last_page_url: string;
        prev_page_url: string | null;
        next_page_url: string | null;
    };

    type Option = { value: string; label: string };

    type Filters = {
        lang: string;
        name: string;
        set: string;
        mana_value: number | null;
        types: string[];
        rarity: string | null;
    };

    let {
        cards,
        filters,
        languages,
        cardTypes,
        rarities,
        sets,
    }: {
        cards: Paginated<Card>;
        filters: Filters;
        languages: Option[];
        cardTypes: Option[];
        rarities: Option[];
        sets: { code: string; name: string }[];
    } = $props();

    // No es el <Form> de Inertia: con GET mete los campos en la URL antes de
    // llamar a transform, así que no puede quitar los vacíos.
    function filter(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();
        const query = new URLSearchParams();
        for (const [key, value] of new FormData(event.currentTarget)) {
            if (typeof value === 'string' && value !== '') {
                query.append(key, value);
            }
        }
        router.get(`${cardsIndex.url()}?${query}`);
    }

    function label(options: Option[], value: string): string {
        return options.find((option) => option.value === value)?.label ?? value;
    }
</script>

<AppHead title="Catálogo" />

<AppLayout>
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <h1 class="mb-6 text-2xl font-semibold">
            Catálogo de Magic
            <span class="text-brand-muted">
                ({cards.total.toLocaleString('es-ES')})
            </span>
        </h1>

        <form
            onsubmit={filter}
            class="mb-8 flex flex-wrap items-end gap-4 text-sm"
        >
            <label class="flex flex-col gap-1">
                Nombre
                <input
                    type="search"
                    name="name"
                    value={filters.name}
                    class="field"
                />
            </label>
            <label class="flex flex-col gap-1">
                Expansión
                <input
                    name="set"
                    list="sets"
                    value={filters.set}
                    placeholder="Código o nombre"
                    class="field"
                />
                <datalist id="sets">
                    {#each sets as set (set.code)}
                        <option value={set.code}>{set.name}</option>
                    {/each}
                </datalist>
            </label>
            <label class="flex flex-col gap-1">
                Valor de maná
                <input
                    type="number"
                    name="mana_value"
                    min="0"
                    step="1"
                    value={filters.mana_value ?? ''}
                    class="field w-28"
                />
            </label>
            <label class="flex flex-col gap-1">
                Rareza
                <select name="rarity" class="field">
                    <option value="">Cualquiera</option>
                    {#each rarities as rarity (rarity.value)}
                        <option
                            value={rarity.value}
                            selected={rarity.value === filters.rarity}
                        >
                            {rarity.label}
                        </option>
                    {/each}
                </select>
            </label>
            <label class="flex flex-col gap-1">
                Idioma
                <select name="lang" class="field">
                    {#each languages as language (language.value)}
                        <option
                            value={language.value}
                            selected={language.value === filters.lang}
                        >
                            {language.label}
                        </option>
                    {/each}
                </select>
            </label>
            <fieldset class="flex basis-full flex-wrap gap-x-4 gap-y-1">
                <legend class="mb-1">
                    Tipo
                    <span class="text-brand-muted">
                        (cartas con todos los tipos marcados)
                    </span>
                </legend>
                {#each cardTypes as type (type.value)}
                    <label class="flex items-center gap-1">
                        <input
                            type="checkbox"
                            name="types[]"
                            value={type.value}
                            checked={filters.types.includes(type.value)}
                        />
                        {type.label}
                    </label>
                {/each}
            </fieldset>
            <div class="flex items-center gap-4">
                <button type="submit" class="btn-primary">Filtrar</button>
                <Link href={cardsIndex.url()} class="link">Limpiar</Link>
            </div>
        </form>

        <ul
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
        >
            {#each cards.data as card (card.id)}
                <li class="text-sm">
                    {#if card.image_small_url}
                        <img
                            src={card.image_small_url}
                            alt={card.printed_name ?? card.name}
                            loading="lazy"
                            class="aspect-[146/204] w-full rounded-md"
                        />
                    {/if}
                    <p class="mt-1 font-semibold">
                        {card.printed_name ?? card.name}
                    </p>
                    {#if card.mana_cost}
                        <p class="text-brand-muted">{card.mana_cost}</p>
                    {/if}
                    {#if card.type_line}
                        <p class="text-brand-muted">{card.type_line}</p>
                    {/if}
                    <p class="text-brand-muted">
                        {card.mtg_set.code.toUpperCase()} #{
                            card.collector_number
                        }
                        · {label(languages, card.lang)} ·
                        {label(rarities, card.rarity)}
                    </p>
                </li>
            {/each}
        </ul>

        {#if cards.total === 0}
            <p class="text-brand-muted">No hay cartas con estos filtros.</p>
        {:else if cards.data.length === 0}
            <p class="text-brand-muted">
                Esta página está más allá del final de los resultados.
                <Link href={cards.last_page_url} class="link">
                    Ir a la última página
                </Link>
            </p>
        {/if}

        <nav class="mt-8 flex items-center justify-between">
            {#if cards.prev_page_url}
                <Link href={cards.prev_page_url} class="link">← Anterior</Link>
            {:else}
                <span></span>
            {/if}
            <span>
                Página {cards.current_page.toLocaleString('es-ES')} de
                {cards.last_page.toLocaleString('es-ES')}
            </span>
            {#if cards.next_page_url}
                <Link href={cards.next_page_url} class="link">Siguiente →</Link>
            {:else}
                <span></span>
            {/if}
        </nav>
    </main>
</AppLayout>
