<x-guest-shell title="Проживание в Шале" :active="$stay->isArchived() ? 'archive' : 'bookings'" detail>
    @include('guest.feedback')
    @include('guest.stay-terms')
</x-guest-shell>
