<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';

    let {
        label,
        name,
        error,
        hint,
        ...rest
    }: HTMLInputAttributes & {
        label: string;
        name: string;
        error?: string;
        hint?: string;
    } = $props();

    const describedBy = $derived(
        [hint && `${name}-hint`, error && `${name}-error`]
            .filter(Boolean)
            .join(' ') || undefined,
    );
</script>

<div class="flex flex-col gap-1.5">
    <label for={name} class="font-semibold">{label}</label>
    <input
        id={name}
        {name}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={describedBy}
        class="field"
        {...rest}
    />
    {#if hint}
        <p id="{name}-hint" class="text-sm text-brand-muted">{hint}</p>
    {/if}
    {#if error}
        <p id="{name}-error" class="text-sm text-brand-red-dark">{error}</p>
    {/if}
</div>
