@props(['pages'])
@if ($pages->hasPages())
    <nav class="club-pages" aria-label="Страницы">
        @if ($pages->previousPageUrl()) <a class="club-button" href="{{ $pages->previousPageUrl() }}">Назад</a> @endif
        <span class="club-muted">Страница {{ $pages->currentPage() }} из {{ $pages->lastPage() }}</span>
        @if ($pages->nextPageUrl()) <a class="club-button" href="{{ $pages->nextPageUrl() }}">Далее</a> @endif
    </nav>
@endif
