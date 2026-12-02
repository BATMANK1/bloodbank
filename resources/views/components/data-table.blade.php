{{--
    Responsive table wrapper with a caption (read by screen readers).
    Put the <thead> and <tbody> in the slot; use <th scope="col"> / <th scope="row">.
--}}
@props(['caption', 'captionVisible' => false])
<div class="table-responsive">
    <table {{ $attributes->class(['table table-hover align-middle mb-0']) }}>
        <caption @class(['visually-hidden' => ! $captionVisible, 'caption-top px-2' => $captionVisible])>{{ $caption }}</caption>
        {{ $slot }}
    </table>
</div>
