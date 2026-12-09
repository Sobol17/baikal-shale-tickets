<h1>{{ $heading }}</h1>
@foreach ($details as $key => $value)
    @if (filled($value))
        <p><strong>{{ $key }}</strong> — {{ $value }}</p>
    @endif
@endforeach
<p><a href="{{ $link }}">Открыть бронирование</a></p>
