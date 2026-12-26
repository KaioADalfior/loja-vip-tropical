@props(['title', 'subtitle' => null, 'back' => null])
<header class="admin-page-header">
    <div>
        @if ($back)
            <a href="{{ $back }}" class="admin-back"><x-icon name="arrow-left" /> Voltar</a>
        @endif
        <h1 class="admin-page-header__title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="admin-page-header__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="admin-page-header__actions">{{ $actions }}</div>
    @endisset
</header>
