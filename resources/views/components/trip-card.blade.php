@props(['title', 'url', 'image', 'date', 'guests', 'status', 'paid' => false])
<article class="trip-card">
    @if($image)
        <img src="{{ $image }}" alt="" loading="lazy" width="144" height="112">
    @endif
    <div class="trip-info">
        <p>{{ $date }} · {{ $guests }} чел.</p>
        <h2>{{ $title }}</h2>
        <span @class(['booking-state', 'is-paid' => $paid])>{{ $status }}</span>
    </div>
    <div class="trip-actions">
        <a href="{{ $url }}" class="button button--ghost">Подробнее о брони</a>
        {{ $slot }}
    </div>
</article>
