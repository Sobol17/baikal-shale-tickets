<x-guest-shell title="Проживание в Шале" :active="$stay->isArchived() ? 'archive' : 'bookings'" integrated>
    @include('guest.feedback')
    @include('guest.stay-terms')
</x-guest-shell>
