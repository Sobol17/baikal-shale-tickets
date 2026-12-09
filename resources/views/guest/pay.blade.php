<form method="post" action="{{ route('guest.pay', $booking) }}">
    @csrf @if ($terms = $booking->stay?->held())
        <input type="hidden" name="terms_id" value="{{ $terms->id }}">
    @endif
    <button class="button button--primary">Внести {{ number_format($booking->amount_cents / 100, 2, ',', ' ') }} ₽ за
        экскурсию</button>
</form>
