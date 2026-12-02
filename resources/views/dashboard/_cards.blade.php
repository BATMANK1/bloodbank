{{-- Row of stat cards. Needs $cards: list of [label, value, icon, url]. --}}
<div class="row g-3 mb-4">
    @foreach ($cards as $card)
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card :label="$card['label']" :value="$card['value']" :icon="$card['icon']" :href="$card['url']" />
        </div>
    @endforeach
</div>
