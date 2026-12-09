<x-guest-shell title="Проживание в Шале">
    <section class="account-detail"><a href="{{ route('guest.bookings') }}">← Мои бронирования</a>
        @include('guest.feedback') @include('guest.stay-terms')
    </section>
</x-guest-shell>
