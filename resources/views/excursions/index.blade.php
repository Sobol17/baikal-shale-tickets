@php
    $excursions = $excursionsBySeason->flatten(1)->values();
    $homeUrl = route('home', absolute: true);
    $description = $homePageSettings->text;
    $structuredData = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $homePageSettings->title,
            'url' => $homeUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('home', ['search' => '{search_term_string}'], absolute: true),
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Байкал Шале',
            'url' => $homeUrl,
            'email' => 'info@baikalvisa.ru',
            'telephone' => '+79397941808',
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Экскурсии',
                    'item' => $homeUrl,
                ],
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $homePageSettings->title,
            'itemListElement' => $excursions
                ->map(fn ($excursion, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'url' => route('excursions.show', $excursion, absolute: true),
                    'name' => $excursion->title,
                ])
                ->all(),
        ],
    ];
@endphp

<x-layouts.app
    :title="$homePageSettings->title"
    :description="$description"
    :canonical="$homeUrl"
    :image="$homePageSettings->background_image_url"
    :structured-data="$structuredData"
>
    <section class="catalog-intro">
        @if ($homePageSettings->background_image_url)
            <img
                class="catalog-intro__background"
                src="{{ $homePageSettings->background_image_url }}"
                alt=""
                aria-hidden="true"
            >
        @endif

        <div class="app-container catalog-intro__grid">
            <div>
                <h1 class="page-title">{{ $homePageSettings->title }}</h1>
                <p class="lead">{{ $homePageSettings->text }}</p>
                <a class="button button--primary catalog-intro__stay" href="https://baikal-shalet.baikalvisa.ru/#rooms">
                    Номера в «Байкал Шале» <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </section>

    <section class="app-container page-section">
        @php($hasResults = $excursionsBySeason->flatten(1)->isNotEmpty())

        @if (! $hasResults)
            <div class="empty-state">
                @if ($search)
                    По запросу «{{ $search }}» ничего не найдено.
                @else
                    Активных экскурсий пока нет.
                @endif
            </div>
        @endif

        @foreach ($seasons as $season)
            @php($seasonExcursions = $excursionsBySeason->get($season->value, collect()))

            @continue($seasonExcursions->isEmpty())

            <section class="season-section">
                <div class="season-heading">
                    <h2>{{ $season->label() }}</h2>
                    <span class="season-count">{{ $seasonExcursions->count() }} маршрутов</span>
                </div>

                <div class="excursion-grid">
                    @foreach ($seasonExcursions as $excursion)
                        <article class="excursion-card">
                            <a class="excursion-card__media-link" href="{{ route('excursions.show', $excursion) }}" aria-label="{{ $excursion->title }}">
                                @if ($excursion->cover_image_url)
                                    <img class="excursion-card__image" src="{{ $excursion->cover_image_url }}" alt="">
                                @else
                                    <div class="excursion-card__fallback" aria-hidden="true">
                                        <img class="excursion-card__fallback-logo" src="{{ asset('images/logo.webp') }}" alt="">
                                    </div>
                                @endif
                            </a>
                            <span class="excursion-duration">
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                </svg>
                                {{ $excursion->duration_hours_label }}
                            </span>

                            <div class="excursion-card__body">
                                <div class="excursion-copy">
                                    <h3>
                                        <a href="{{ route('excursions.show', $excursion) }}">{{ $excursion->title }}</a>
                                    </h3>
                                    <p>{{ $excursion->short_description }}</p>
                                </div>

                                <dl class="excursion-fares">
                                    <div>
                                        <dt>Взрослый</dt>
                                        <dd>{{ number_format($excursion->adult_price_cents / 100, 0, ',', ' ') }} ₽</dd>
                                    </div>
                                    <div>
                                        <dt>Детский</dt>
                                        <dd>{{ number_format($excursion->child_price_cents / 100, 0, ',', ' ') }} ₽</dd>
                                    </div>
                                </dl>

                                @include('excursions.partials.booking-form', ['excursion' => $excursion, 'detailsUrl' => route('excursions.show', $excursion)])
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </section>
</x-layouts.app>
