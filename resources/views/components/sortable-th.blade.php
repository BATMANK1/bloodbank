{{--
    Column header that sorts the list by a column. Keeps the other query
    parameters (search, filters) and toggles the direction on each click.
--}}
@props(['column', 'label'])
@php
    $current = request('sort');
    $direction = request('direction') === 'desc' ? 'desc' : 'asc';
    $isSorted = $current === $column;
    $nextDirection = $isSorted && $direction === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]);
@endphp
<th scope="col" @if ($isSorted) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="text-reset text-decoration-none d-inline-flex align-items-center gap-1">
        {{ $label }}
        @if ($isSorted)
            <i class="bi bi-sort-{{ $direction === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
        @else
            <i class="bi bi-arrow-down-up text-body-tertiary small" aria-hidden="true"></i>
        @endif
    </a>
</th>
