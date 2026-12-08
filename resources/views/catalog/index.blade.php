@extends('layouts.catalog')

@php
    $activeCategory = request('category') ? $categories->firstWhere('slug', request('category')) : null;
    $pageNumber = $figures->currentPage();
    $canonicalParams = array_filter(['category' => $activeCategory?->slug, 'page' => $pageNumber > 1 ? $pageNumber : null]);
    $title = ($activeCategory ? 'Figuras de '.$activeCategory->name.' | ' : 'Catálogo de macetas Funko Pop | ')
        .config('seo.site_name').($pageNumber > 1 ? ' - Página '.$pageNumber : '');
    $description = $activeCategory
        ? 'Macetas artesanales de '.$activeCategory->name.': figuras Funko Pop convertidas en macetas. Elige la tuya y pídela por WhatsApp.'
        : config('seo.description');
@endphp

@section('title', $title)
@section('description', $description)
@section('canonical', route('home', $canonicalParams))
@if (request()->filled('search'))
    @section('robots', 'noindex')
@endif

@push('jsonld')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/').'#organization',
                    'name' => config('seo.site_name'),
                    'url' => url('/'),
                    'logo' => asset('images/logo.png'),
                    'description' => config('seo.description'),
                    'sameAs' => \App\Models\SocialLink::active()->where('platform', '!=', 'whatsapp')->pluck('url')->filter()->values()->all(),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/').'#website',
                    'url' => url('/'),
                    'name' => config('seo.site_name'),
                    'inLanguage' => 'es-MX',
                    'publisher' => ['@id' => url('/').'#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/').'?search={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
    {{-- Aviso de la promoción vigente (panel → Promociones) --}}
    @if ($promotion = \App\Models\Promotion::current())
        <section class="mx-auto max-w-6xl px-4 pt-4">
            <a href="#catalogo" class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-2xl bg-berry-500 px-4 py-3 text-center font-bold text-white shadow transition hover:bg-berry-600">
                <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wide">{{ $promotion->name }}</span>
                <span>{{ $promotion->only_in_stock ? 'Figuras en existencia' : 'Todas las figuras' }} a <span class="font-display text-xl">${{ number_format((float) $promotion->price, 0) }}</span> c/u</span>
                <span aria-hidden="true">↓</span>
            </a>
        </section>
    @endif

    {{-- Hero --}}
    <section class="mx-auto max-w-6xl px-4 pt-6" data-welcome>
        <div data-parallax class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-leaf-500 to-leaf-700 px-6 py-8 text-white shadow-lg md:px-12 md:py-12">
            {{-- Círculos que se mueven dentro de la tarjeta (y siguen al cursor) --}}
            <div data-depth="26" class="absolute -right-10 -top-10"><div class="hero-blob h-56 w-56 rounded-full bg-white/10"></div></div>
            <div data-depth="40" class="absolute -bottom-16 right-24"><div class="hero-blob-slow h-40 w-40 rounded-full bg-sun-400/25"></div></div>
            <div data-depth="18" class="absolute left-[38%] top-4"><div class="hero-blob-slow h-16 w-16 rounded-full bg-white/10" style="animation-delay:-6s"></div></div>
            <div data-depth="32" class="absolute -left-8 bottom-6"><div class="hero-blob h-28 w-28 rounded-full bg-berry-500/20" style="animation-delay:-3s"></div></div>

            {{-- Burbujitas que suben --}}
            @foreach ([[8, '9s', '0s', 14, 0.45], [22, '11s', '-4s', 10, 0.35], [47, '8s', '-2s', 18, 0.5], [63, '12s', '-7s', 8, 0.4], [78, '10s', '-5s', 12, 0.45], [90, '9s', '-1s', 16, 0.35]] as [$left, $dur, $delay, $size, $op])
                <span class="hero-bubble absolute bottom-2 rounded-full border border-white/50 bg-white/20"
                    style="left: {{ $left }}%; width: {{ $size }}px; height: {{ $size }}px; --d: {{ $dur }}; --delay: {{ $delay }}; --o: {{ $op }}; --sway: {{ $size }}px"></span>
            @endforeach

            {{-- Hojitas que se mecen --}}
            <span class="hero-leaf pointer-events-none absolute right-8 bottom-6 text-3xl" style="--d:5s" aria-hidden="true">🌿</span>
            <span class="hero-leaf pointer-events-none absolute right-40 top-6 hidden text-2xl md:block" style="--d:7s;--delay:-2s" aria-hidden="true">🌱</span>
            <span class="hero-leaf pointer-events-none absolute left-[46%] bottom-4 hidden text-2xl md:block" style="--d:6s;--delay:-3s" aria-hidden="true">🌸</span>

            @if (\App\Support\Season::isChristmas())
                {{-- Arbolito navideño con esferas que parpadean (1 dic – 6 ene) --}}
                <svg class="xmas-tree pointer-events-none absolute bottom-0 right-2 h-28 w-24 md:right-10 md:h-56 md:w-48" viewBox="0 0 120 150" aria-hidden="true">
                    <rect x="52" y="124" width="16" height="16" rx="2" fill="#7a4a24"/>
                    <polygon points="60,22 98,70 22,70" fill="#2f8a3a"/>
                    <polygon points="60,44 106,100 14,100" fill="#287a33"/>
                    <polygon points="60,70 114,128 6,128" fill="#226b2c"/>
                    <path d="M30 64 Q60 76 90 60 M22 94 Q60 108 100 90 M14 122 Q60 136 108 118" fill="none" stroke="#f6d36b" stroke-width="2.5" stroke-linecap="round" opacity=".9"/>
                    <g class="xmas-orn">
                        <circle cx="48" cy="56" r="4.5" fill="#e8403a"/>
                        <circle cx="72" cy="62" r="4.5" fill="#3b8fe8"/>
                        <circle cx="36" cy="86" r="5" fill="#f5b92e"/>
                        <circle cx="62" cy="92" r="5" fill="#e8403a"/>
                        <circle cx="86" cy="84" r="5" fill="#f58fb3"/>
                        <circle cx="26" cy="116" r="5.5" fill="#3b8fe8"/>
                        <circle cx="52" cy="118" r="5.5" fill="#f5b92e"/>
                        <circle cx="80" cy="114" r="5.5" fill="#e8403a"/>
                        <circle cx="98" cy="120" r="5" fill="#7fc8f8"/>
                    </g>
                    <polygon class="xmas-star" points="60,4 64.7,15.5 77,16.2 67.5,24 70.6,36 60,29.4 49.4,36 52.5,24 43,16.2 55.3,15.5" fill="#ffd23f" stroke="#f5a623" stroke-width="1.2"/>
                    <rect x="16" y="130" width="22" height="18" rx="2" fill="#d93a35"/><rect x="25" y="130" width="4" height="18" fill="#ffd23f"/>
                    <rect x="82" y="134" width="20" height="14" rx="2" fill="#3b8fe8"/><rect x="90" y="134" width="4" height="14" fill="#fff"/>
                </svg>
            @endif

            <div class="relative flex flex-col items-center gap-6 text-center md:flex-row md:text-left {{ \App\Support\Season::isChristmas() ? 'pb-16 md:pb-0 md:pr-52' : '' }}">
                <div data-depth="-14">
                    <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="El Jardín de las Macetas" width="176" height="176" fetchpriority="high" data-confetti="big" title="¡Tócame!"
                        class="logo-bob h-36 w-36 shrink-0 rounded-full bg-cream-50 object-contain p-2 shadow-xl md:h-44 md:w-44">
                </div>
                <div>
                    @php($words = explode(' ', 'Tus personajes favoritos, ahora con plantitas'))
                    <h1 class="text-3xl font-semibold leading-tight md:text-5xl" aria-label="Tus personajes favoritos, ahora con plantitas">
                        @foreach ($words as $i => $word)
                            <span class="word" style="--i: {{ $i }}" aria-hidden="true">{{ $word }}</span>
                        @endforeach
                        <span class="word" style="--i: {{ count($words) }}" aria-hidden="true">🌱</span>
                    </h1>
                    <p class="mt-3 max-w-xl text-white/90 md:text-lg word" style="--i: {{ count($words) + 1 }}">Figuras Funko Pop convertidas en macetas artesanales. Elige la tuya y pídela por WhatsApp.</p>
                    <a href="#catalogo" data-confetti="big"
                        class="cta-pulse word mt-5 inline-flex min-h-11 items-center gap-2 rounded-full bg-sun-400 px-6 font-bold text-clay-800 shadow transition hover:-translate-y-0.5 hover:bg-white active:scale-95"
                        style="--i: {{ count($words) + 2 }}">Ver figuras <span class="cta-arrow" aria-hidden="true">↓</span></a>
                </div>
            </div>
        </div>
    </section>

    {{-- Destacadas --}}
    @if ($featured->isNotEmpty())
        <section class="mx-auto mt-10 max-w-6xl px-4">
            <h2 data-reveal class="mb-4 text-2xl font-semibold text-leaf-700">★ Destacadas</h2>
            <div class="hide-scrollbar -mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-2">
                @foreach ($featured as $figure)
                    <div class="w-44 shrink-0 snap-start sm:w-52" style="--i: {{ $loop->index }}">@include('catalog.partials.card')</div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Buscador y categorías --}}
    <section id="catalogo" class="sticky top-16 z-40 mt-10 border-y border-cream-200 bg-cream-50/95 py-3 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4">
            <form action="{{ route('home') }}" method="GET" class="flex gap-2">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <label class="sr-only" for="search">Buscar figuras</label>
                <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Buscar figuras…"
                    class="min-h-11 flex-1 rounded-full border border-cream-200 bg-white px-5 text-sm shadow-sm focus:border-leaf-500 focus:outline-none focus:ring-2 focus:ring-leaf-500/30">
                <button type="submit" class="min-h-11 rounded-full bg-leaf-500 px-6 text-sm font-bold text-white transition hover:bg-leaf-600">Buscar</button>
            </form>

            <nav class="hide-scrollbar -mx-4 mt-3 flex gap-2 overflow-x-auto px-4" aria-label="Categorías">
                @php($chip = 'shrink-0 rounded-full px-4 py-2 text-sm font-bold transition')
                <a href="{{ route('home', array_filter(['search' => request('search')])) }}"
                    class="{{ $chip }} active:scale-95 {{ request('category') ? 'bg-white text-clay-800 ring-1 ring-cream-200 hover:ring-leaf-500' : 'bg-leaf-500 text-white' }}">Todas</a>
                @foreach ($categories as $category)
                    <a href="{{ route('home', array_filter(['category' => $category->slug, 'search' => request('search')])) }}"
                        class="{{ $chip }} active:scale-95 {{ request('category') === $category->slug ? 'bg-leaf-500 text-white' : 'bg-white text-clay-800 ring-1 ring-cream-200 hover:ring-leaf-500' }}">{{ $category->name }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    {{-- Figuras --}}
    <section class="mx-auto max-w-6xl px-4 pt-6">
        <h2 class="sr-only">{{ $activeCategory ? 'Figuras de '.$activeCategory->name : 'Todas las figuras del catálogo' }}</h2>
        @if (request('search'))
            <p class="mb-4 text-sm text-clay-800/70">
                {{ $figures->total() }} resultado(s) para “{{ request('search') }}”
                <a href="{{ route('home', array_filter(['category' => request('category')])) }}" class="ml-2 font-bold text-leaf-600 underline">Limpiar</a>
            </p>
        @endif

        @if ($figures->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-5 lg:grid-cols-4">
                @foreach ($figures as $figure)
                    @include('catalog.partials.card')
                @endforeach
            </div>

            @if ($figures->hasPages())
                <div class="mt-8">{{ $figures->withQueryString()->links('pagination.catalog') }}</div>
            @endif
        @else
            <div class="rounded-3xl bg-cream-100 px-6 py-16 text-center">
                <img src="{{ asset('images/logo.png') }}" alt="" class="mx-auto mb-4 h-24 w-24 object-contain opacity-60">
                <h2 class="text-xl font-semibold">No encontramos figuras</h2>
                <p class="mt-1 text-sm text-clay-800/70">Prueba con otra palabra o categoría.</p>
                <a href="{{ route('home') }}" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-leaf-500 px-6 text-sm font-bold text-white hover:bg-leaf-600">Ver todas</a>
            </div>
        @endif
    </section>
@endsection
