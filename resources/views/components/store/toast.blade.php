@props(['type' => 'success', 'link' => false])
<div {{ $attributes->class('pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-2xl bg-ink-900 px-4 py-3 text-sm text-white shadow-xl shadow-ink-950/20 transition data-[leaving]:translate-y-2 data-[leaving]:opacity-0') }} role="status">
    <x-icon :name="$type === 'error' ? 'circle-alert' : 'circle-check'" @class(['size-5', 'text-red-300' => $type === 'error', 'text-palm-100' => $type !== 'error']) />
    <span class="flex-1" data-toast-text>{{ $slot }}</span>
    @if ($link)
        <a href="{{ route('cart.show') }}" class="font-semibold text-ocean-200 hover:text-white" data-toast-link>Ver carrinho</a>
    @endif
    <button type="button" class="grid size-7 place-items-center rounded-lg text-ink-300 hover:bg-white/10 hover:text-white" data-toast-close aria-label="Fechar aviso"><x-icon name="x" class="size-4" /></button>
</div>
