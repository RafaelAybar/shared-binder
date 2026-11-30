<script lang="ts">
    import LogoMark from '@/components/LogoMark.svelte';
    import { cn } from '@/lib/utils';

    let {
        tone = 'light',
        class: className = '',
    }: { tone?: 'light' | 'dark'; class?: string } = $props();
</script>

<span
    class={cn(
        'inline-flex items-center gap-2 font-extrabold tracking-tight',
        tone === 'dark' ? 'text-white' : 'text-brand-navy',
        className,
    )}
>
    <LogoMark {tone} class="size-[1.6em] shrink-0" />
    <span>Shared<span class="text-brand-red">Binder</span></span>
</span>
