@props(['title', 'url', 'image', 'date', 'guests', 'status', 'paid' => false, 'total' => null])
<article class="trip-card">
    @if($image)
        <img src="{{ $image }}" alt="" loading="lazy" width="144" height="112">
    @endif
    <div class="trip-info">
        <p>{{ $date }} · {{ $guests }} чел.</p>
        <h2>{{ $title }}</h2>
        <div class="trip-summary">
            @if($total !== null)
                <strong class="trip-total">{{ number_format($total / 100, $total % 100 ? 2 : 0, ',', ' ') }} ₽</strong>
            @endif
            <span @class(['booking-state', 'is-paid' => $paid])>
                @if($paid)<span class="trip-paid-label">Предоплата внесена</span>@endif
                <span>{{ $status }}</span>
            </span>
        </div>
    </div>
    <div class="trip-actions">
        <a href="{{ $url }}" class="button button--ghost">Подробнее о брони</a>
        {{ $slot }}
    </div>
</article>
