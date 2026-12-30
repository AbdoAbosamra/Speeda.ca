@extends('layouts.app')

@push('styles')
    <style>
        .hero-subtitle-badge {
            display: inline-flex !important;
            align-items: center !important;
            padding: 0.6rem 1.4rem !important;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
            color: #ffffff !important;
            border-radius: 50px !important;
            font-weight: 700 !important;
            font-size: 0.95rem !important;
            box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.3) !important;
            margin-bottom: 2rem !important;
            letter-spacing: 0.01em !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        /* Toronto Expansion Card Styles */
        .expansion-banner-card {
            background: linear-gradient(135deg, #ffffff 0%, #f4f7ff 100%) !important;
            border: 1.5px solid rgba(37, 99, 235, 0.18) !important;
            border-radius: 24px !important;
            padding: 1.6rem 2.2rem !important;
            position: relative !important;
            overflow: hidden !important;
            box-shadow: 0 15px 35px -10px rgba(37, 99, 235, 0.08), 0 0 0 1px rgba(37, 99, 235, 0.02) !important;
            margin: 1.5rem 0 2.5rem 0 !important;
            display: flex !important;
            align-items: center !important;
            gap: 1.8rem !important;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .expansion-banner-card:hover {
            transform: translateY(-4px) !important;
            border-color: rgba(37, 99, 235, 0.35) !important;
            box-shadow: 0 25px 50px -12px rgba(37, 99, 235, 0.16), 0 0 25px rgba(37, 99, 235, 0.06) !important;
        }
        .expansion-banner-icon-container {
            width: 76px !important;
            height: 76px !important;
            border-radius: 50% !important;
            background: #ffffff !important;
            border: 1.5px solid rgba(37, 99, 235, 0.12) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.15) !important;
            flex-shrink: 0 !important;
            position: relative !important;
            z-index: 2 !important;
        }
        .expansion-banner-icon-container::before {
            content: "" !important;
            position: absolute !important;
            top: -5px !important;
            left: -5px !important;
            right: -5px !important;
            bottom: -5px !important;
            border: 2px solid rgba(37, 99, 235, 0.3) !important;
            border-radius: 50% !important;
            animation: pulse-ring 2s cubic-bezier(0.215, 0.610, 0.355, 1) infinite !important;
            pointer-events: none !important;
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 1; }
            100% { transform: scale(1.2); opacity: 0; }
        }
        @keyframes float-rocket {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-5px) rotate(3deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }
        .expansion-banner-icon-container i {
            font-size: 2.4rem !important;
            color: #2563eb !important;
            filter: drop-shadow(0 4px 8px rgba(37, 99, 235, 0.2)) !important;
            animation: float-rocket 3s ease-in-out infinite !important;
        }
        .expansion-banner-content {
            flex-grow: 1 !important;
            position: relative !important;
            z-index: 2 !important;
        }
        .expansion-banner-header {
            display: flex !important;
            align-items: center !important;
            gap: 1rem !important;
            flex-wrap: wrap !important;
            margin-bottom: 0.6rem !important;
        }
        .expansion-banner-title {
            font-size: 1.35rem !important;
            font-weight: 850 !important;
            color: #0f172a !important;
            margin: 0 !important;
            line-height: 1.4 !important;
            letter-spacing: -0.01em !important;
        }
        .expansion-banner-title span.blue-highlight {
            background: linear-gradient(135deg, #2563eb 0%, #6366f1 100%) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            display: inline-block !important;
            font-weight: 900 !important;
        }
        .expansion-banner-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            background: rgba(37, 99, 235, 0.08) !important;
            color: #2563eb !important;
            padding: 0.35rem 0.85rem !important;
            border-radius: 50px !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            letter-spacing: 0.02em !important;
            border: 1px solid rgba(37, 99, 235, 0.15) !important;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.05) !important;
        }
        .expansion-banner-badge::before {
            content: "" !important;
            width: 8px !important;
            height: 8px !important;
            background-color: #10b981 !important;
            border-radius: 50% !important;
            display: inline-block !important;
            box-shadow: 0 0 8px #10b981 !important;
            animation: live-dot 1.5s ease-in-out infinite alternate !important;
        }
        @keyframes live-dot {
            0% { opacity: 0.4; transform: scale(0.8); }
            100% { opacity: 1; transform: scale(1.2); }
        }
        .expansion-banner-desc { margin: 0 0 calc(.75rem * var(--pad, 1)); color: #475569; font-size: 1.05rem; }
        .expansion-banner-bullets {
            display: flex !important;
            align-items: center !important;
            gap: 1.5rem !important;
            flex-wrap: wrap !important;
            font-size: 0.95rem !important;
            color: #334155 !important;
            font-weight: 700 !important;
        }
        .expansion-banner-bullet {
            display: flex !important;
            align-items: center !important;
            gap: 0.55rem !important;
            transition: all 0.3s ease !important;
        }
        .expansion-banner-card:hover .expansion-banner-bullet {
            transform: translateX(2px) !important;
        }
        [dir="rtl"] .expansion-banner-card:hover .expansion-banner-bullet {
            transform: translateX(-2px) !important;
        }
        .expansion-banner-bullet i {
            color: #4f46e5 !important;
            font-size: 1.05rem !important;
        }
        .expansion-banner-bullet:not(:last-child)::after {
            content: "" !important;
            width: 1.5px !important;
            height: 15px !important;
            background-color: #cbd5e1 !important;
            margin-left: 1.5rem !important;
            display: inline-block !important;
        }
        .expansion-banner-skyline {
            position: absolute !important;
            right: 0 !important;
            bottom: -5px !important;
            height: 110% !important;
            pointer-events: none !important;
            opacity: 0.22 !important;
            z-index: 1 !important;
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .expansion-banner-card:hover .expansion-banner-skyline {
            opacity: 0.35 !important;
            transform: scale(1.05) !important;
        }
        [dir="rtl"] .expansion-banner-skyline {
            right: auto !important;
            left: 0 !important;
            transform: scaleX(-1) !important;
        }
        [dir="rtl"] .expansion-banner-card:hover .expansion-banner-skyline {
            transform: scaleX(-1) scale(1.05) !important;
        }
        [dir="rtl"] .expansion-banner-bullet:not(:last-child)::after {
            margin-left: 0 !important;
            margin-right: 1.5rem !important;
        }
        @media (max-width: 991.98px) {
            .expansion-banner-card {
                flex-direction: column !important;
                align-items: flex-start !important;
                padding: 1.6rem !important;
                gap: 1.2rem !important;
            }
            .expansion-banner-icon-container {
                width: 60px !important;
                height: 60px !important;
            }
            .expansion-banner-icon-container i {
                font-size: 1.9rem !important;
            }
            .expansion-banner-bullet:not(:last-child)::after {
                display: none !important;
            }
            .expansion-banner-bullets {
                gap: 0.85rem !important;
                flex-direction: column !important;
                align-items: flex-start !important;
            }
            .expansion-banner-skyline {
                opacity: 0.1 !important;
                height: 80% !important;
            }
        }

        .coverage-map-card {
            overflow: hidden !important;
            padding: 0 !important;
            border-radius: 24px !important;
            border: 1px solid rgba(37, 99, 235, 0.12) !important;
            box-shadow: 0 24px 55px -28px rgba(15, 23, 42, 0.38) !important;
            background: #ffffff !important;
        }

        .coverage-map-card img {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            object-fit: contain !important;
        }

        @media (max-width: 767.98px) {
            .coverage-map-card {
                border-radius: 18px !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $staticCategories = [
            ['name' => __('categories.plumbing'), 'icon' => 'faucet', 'slug' => 'plumbing'],
            ['name' => __('categories.real_estate_agents'), 'icon' => 'home', 'slug' => 'real-estate-agents'],
            ['name' => __('categories.hvac_services'), 'icon' => 'wind', 'slug' => 'hvac-services'],
            ['name' => __('categories.electrical_services'), 'icon' => 'bolt', 'slug' => 'electrical-services'],
            ['name' => __('categories.appliance_repair'), 'icon' => 'tools', 'slug' => 'appliance-repair'],
            ['name' => __('categories.insurance_brokers'), 'icon' => 'file-contract', 'slug' => 'insurance-brokers'],
            ['name' => __('categories.driving_lessons_schools'), 'icon' => 'car', 'slug' => 'driving-lessons-schools'],
            ['name' => __('categories.car_mechanics'), 'icon' => 'wrench', 'slug' => 'car-mechanics'],
            ['name' => __('categories.moving_services'), 'icon' => 'truck-moving', 'slug' => 'moving-services'],
            ['name' => __('categories.roadside_assistance'), 'icon' => 'car-battery', 'slug' => 'roadside-assistance'],
            ['name' => __('categories.handyman_services'), 'icon' => 'hammer', 'slug' => 'handyman-services'],
            ['name' => __('categories.landscaping_gardening'), 'icon' => 'leaf', 'slug' => 'landscaping-gardening'],
            ['name' => __('categories.auto_body_repair'), 'icon' => 'car-side', 'slug' => 'auto-body-repair'],
            ['name' => __('categories.tire_balancing_wheel_alignment'), 'icon' => 'compact-disc', 'slug' => 'tire-balancing-wheel-alignment'],
            ['name' => __('categories.car_dealers'), 'icon' => 'car-rear', 'slug' => 'car-dealers'],
            ['name' => __('categories.general_construction'), 'icon' => 'building', 'slug' => 'renovation-construction'],
        ];

        $featuredProviders = collect($featuredProviders ?? $topProviders ?? [])->take(12);
    @endphp

    <div class="home-page">
        <section class="hero-wrapper home-section home-hero-section">
            <div class="container">
                <div class="home-shell home-hero-panel">
                    <div class="row align-items-center g-5">
                        <div class="col-xl-6">
                            <div class="fade-in-up">


                                <h1 class="display-4 fw-bold mb-4 home-text-dark hero-title">
                                    {{ __('home.hero_title') }}
                                    <span class="hero-title-highlight">{{ __('home.hero_tagline') }}</span>
                                </h1>

                                <div class="hero-subtitle-badge fade-in-up">
                                    {{ __('home.hero_subtitle') }}
                                </div>
                            </div>
                            <form id="homeSearchForm" class="premium-search-bar home-search-panel fade-in-up"
                                action="{{ route('service-providers.index') }}" method="GET" aria-labelledby="homeSearchTitle">
                                <h2 class="home-search-title" id="homeSearchTitle">{{ __('home.find_provider') }}</h2>
                                <div class="premium-search-input">
                                    <i class="fas fa-map-marker-alt icon-left"></i>
                                    <select name="location" aria-label="{{ __('home.location') }}">
                                        <option value="">{{ __('home.all_locations') }}</option>
                                        @foreach($locationClusters as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <i class="fas fa-chevron-down icon-right"></i>
                                </div>

                                <div class="premium-search-input">
                                    <i class="fas fa-th-large icon-left"></i>
                                    <select name="category" aria-label="{{ __('home.category') }}">
                                        <option value="">{{ __('home.all_categories') }}</option>
                                        @forelse($categories as $category)
                                            <option value="{{ $category->id }}">
                                                {{ $category->translated_name ?? $category->name }}
                                            </option>
                                        @empty
                                            <option disabled>{{ __('home.all_categories') }}</option>
                                        @endforelse
                                    </select>
                                    <i class="fas fa-chevron-down icon-right"></i>
                                </div>

                                <button type="submit" class="premium-search-btn">
                                    <i class="fas fa-search"></i>
                                    {{ __('home.search_services') }}
                                </button>
                            </form>

                            <div class="d-flex align-items-center gap-3 flex-wrap popular-tags mt-4 fade-in-up">
                                <span class="fw-semibold home-text-muted">{{ __('home.popular') }}</span>
                                <a href="{{ route('service-providers.index', ['search' => __('home.plumbing')]) }}"
                                    class="premium-lang-badge text-decoration-none">
                                    <i class="fas fa-wrench"></i>
                                    {{ __('home.plumbing') }}
                                </a>
                                <a href="{{ route('service-providers.index', ['search' => __('home.electrical')]) }}"
                                    class="premium-lang-badge text-decoration-none">
                                    <i class="fas fa-lightbulb"></i>
                                    {{ __('home.electrical') }}
                                </a>
                                <a href="{{ route('service-providers.index', ['search' => __('home.renovation')]) }}"
                                    class="premium-lang-badge text-decoration-none">
                                    <i class="fas fa-hammer"></i>
                                    {{ __('home.renovation') }}
                                </a>
                            </div>


                        </div>

                        <div class="col-xl-6 mt-5 mt-xl-0">
                            <div class="home-hero-visual fade-in-up" style="position: relative; z-index: 1;">
                                <div class="home-hero-orb home-hero-orb-primary"></div>
                                <div class="home-hero-orb home-hero-orb-secondary"></div>
                                <img src="{{ asset('images/hero-banner-1280.webp') }}" alt="{{ __('home.banner_alt') }}"
                                    class="img-fluid home-hero-image hero-banner-custom" loading="eager"
                                    fetchpriority="high" decoding="async" width="1280" height="714"
                                    srcset="{{ asset('images/hero-banner-640.webp') }} 640w, {{ asset('images/hero-banner-1280.webp') }} 1280w"
                                    sizes="(max-width: 1199px) 100vw, 50vw">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @include('partials.requests.styles')
        @include('partials.requests.home-band')

        @if($featuredProviders->isNotEmpty())
            <section class="home-section">
                <div class="container">
                    <div class="home-shell home-section-panel fade-in-up">
                        <div class="home-section-head">
                            <div>
                                <h2 class="section-title mb-2">{{ __('home.discover_providers_title') }}</h2>
                                <p class="section-subtitle mb-0">{{ __('home.discover_providers_desc') }}</p>
                            </div>
                            <a href="{{ route('service-providers.index') }}" class="premium-btn-outline home-inline-action">
                                {{ __('home.view_all_providers') }}
                                <i class="fas fa-arrow-right home-inline-arrow"></i>
                            </a>
                        </div>

                        <div class="premium-marquee-wrapper">
                            <div class="premium-marquee-track">
                                @foreach($featuredProviders->concat($featuredProviders) as $provider)
                                    <a href="{{ route('service-providers.show', $provider) }}" class="premium-provider-card-link">
                                        <article class="premium-provider-card home-provider-card">
                                            <div class="premium-provider-img">
                                                <img src="{{ $provider->profile_image_url }}" onerror="this.onerror=null;this.src='{{ asset('images/user.png') }}';"
                                                    alt="{{ $provider->user->name ?? __('home.view_profile') }}" loading="lazy"
                                                    class="w-100 h-100 object-fit-cover provider-img">
                                            </div>

                                            <div class="premium-provider-body">
                                                <div class="home-provider-heading">
                                                    <h3 class="fw-bold mb-1 home-text-dark text-truncate provider-name">
                                                        {{ $provider->localized_company_name ?? $provider->user->name }}
                                                    </h3>

                                                </div>

                                                <p class="small home-text-muted mb-3 text-truncate provider-category">
                                                    {{ $provider->category->translated_name ?? $provider->category->name ?? __('home.providers_available') }}
                                                </p>

                                                <div class="d-flex align-items-center gap-2 mb-3">
                                                    <div class="premium-stars">
                                                        @if($provider->calculated_rating || $provider->rating)
                                                            @php $rating = $provider->calculated_rating ?? $provider->rating; @endphp
                                                            @for($j = 0; $j < floor($rating); $j++)
                                                                <i class="fas fa-star"></i>
                                                            @endfor
                                                            @if(($rating - floor($rating)) > 0)
                                                                <i class="fas fa-star-half-alt"></i>
                                                            @endif
                                                            <span class="text-dark fw-bold ms-1">{{ round($rating, 1) }}</span>
                                                        @else
                                                            <span class="text-muted small">0.0</span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="premium-provider-stats">
                                                    <div>
                                                        <span class="val">{{ $provider->reviews_count ?? 0 }}</span>
                                                        <span class="lbl">{{ __('home.reviews') }}</span>
                                                    </div>
                                                </div>

                                                @php
                                                    $locationHidden = $provider->location && ! $provider->location->is_active;
                                                    $canSeeLocation = ! $locationHidden || $provider->isOwner();
                                                @endphp
                                                @if($provider->location)
                                                    <p class="small home-text-muted mb-0 provider-location home-provider-location">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        @if($canSeeLocation)
                                                            {{ $provider->location->localized_name ?? __('home.location') }}
                                                        @else
                                                            {{ __('service_provider.available_all_areas') }}
                                                        @endif
                                                    </p>
                                                @endif
                                                <span class="home-provider-view">{{ __('home.view_profile') }}</span>
                                            </div>
                                        </article>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="home-section">
            <div class="container">
                <div class="home-shell home-section-panel fade-in-up">
                    <div class="home-section-head">
                        <div>
                            <h2 class="section-title mb-2">{{ __('home.explore_services') }}</h2>
                            <p class="section-subtitle mb-0">{{ __('home.explore_services_desc') }}</p>
                        </div>
                        <a href="{{ route('service-providers.index') }}" class="premium-btn-primary home-inline-action">
                            {{ __('home.view_all_categories') }}
                            <i class="fas fa-arrow-right home-inline-arrow"></i>
                        </a>
                    </div>

                    <div class="premium-category-slider-wrapper" id="categorySlider">
                        <button class="slider-nav-btn prev" aria-label="{{ __('pagination.previous') }}" onclick="document.getElementById('categorySliderTrack').scrollBy({left: document.documentElement.dir === 'rtl' ? 300 : -300, behavior: 'smooth'})">
                            <i class="fas fa-chevron-left"></i>
                        </button>

                        <div class="premium-category-slider-track" id="categorySliderTrack">
                            @foreach($staticCategories as $subcat)
                                <a href="{{ route('service-providers.index', ['category' => $subcat['slug']]) }}" class="home-category-card text-decoration-none" style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                    <div class="premium-subcat-icon">
                                        <i class="fas fa-{{ $subcat['icon'] }}"></i>
                                    </div>
                                    <h3 class="premium-subcat-title">{{ $subcat['name'] }}</h3>
                                </a>
                            @endforeach
                        </div>

                        <button class="slider-nav-btn next" aria-label="{{ __('pagination.next') }}" onclick="document.getElementById('categorySliderTrack').scrollBy({left: document.documentElement.dir === 'rtl' ? -300 : 300, behavior: 'smooth'})">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Local Offers (ads), directly below Explore Services. --}}
        @if($communityRequests->count() >= 6)
            @include('partials.requests.latest', ['requests' => $communityRequests])
        @endif

        @if(isset($homeOffers) && $homeOffers->isNotEmpty())
            @include('partials.offers.home-section')
        @endif

        <section class="home-section" id="app" aria-labelledby="app-title">
            <div class="container">
                <div class="home-shell home-section-panel home-app fade-in-up">
                    <div class="so-home-icon" aria-hidden="true"><i class="fas fa-bell"></i></div>
                    <div class="so-home-title">
                        <h2 class="section-title mb-1" id="app-title">{{ __('home.app_title') }} <span class="badge-new">{{ __('home.badge_new') }}</span></h2>
                        <p class="section-subtitle mb-0">{{ __('home.app_text') }}</p>
                    </div>
                    @include('partials.app-links')
                </div>
            </div>
        </section>

        {{-- Admin-managed video. $homeVideo is null unless the section is
             switched on AND has something playable, so the whole block —
             markup, styles and script — simply does not exist otherwise. --}}
        @if($homeVideo)
            @include('partials.home-video', ['homeVideo' => $homeVideo])
        @endif

        <section class="home-section">
            <div class="container">
                <div class="expansion-banner-card">
                    <!-- Rocket Circular Icon with Float Animation -->
                    <div class="expansion-banner-icon-container">
                        <i class="fas fa-rocket"></i>
                    </div>

                    <!-- Banner Content -->
                    <div class="expansion-banner-content">
                        <div class="expansion-banner-header">
                            <h2 class="expansion-banner-title">
                                {!! __('home.expansion_title') !!}
                            </h2>
                            <span class="expansion-banner-badge">{{ __('home.expansion_badge') }}</span>
                        </div>
                        <p class="expansion-banner-desc">{{ __('home.expansion_desc') }}</p>
                        <div class="expansion-banner-bullets">
                            <div class="expansion-banner-bullet">
                                <i class="fas fa-users"></i>
                                <span>{{ __('home.expansion_bullet1') }}</span>
                            </div>
                            <div class="expansion-banner-bullet">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>{{ __('home.expansion_bullet2') }}</span>
                            </div>
                            <div class="expansion-banner-bullet">
                                <i class="fas fa-user-check"></i>
                                <span>{{ __('home.expansion_bullet3') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Toronto Skyline Line Art Background -->
                    <svg class="expansion-banner-skyline" viewBox="0 0 350 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5,100 L25,100 L25,85 L45,85 L45,100 L55,100 L55,75 L75,75 L75,100 L85,100 L85,60 L105,60 L105,100 L115,100 L115,80 L135,80 L135,100 L150,100 L156,70 L156,40 L150,38 L150,33 L156,31 L156,10 L157,10 L157,31 L163,33 L163,38 L157,40 L157,70 L165,100 L180,100 L180,70 L195,70 L195,100 L210,100 L210,55 L230,55 L230,100 L245,100 L245,80 L265,80 L265,100 L280,100 L280,65 L300,65 L300,100 L320,100 L320,85 L345,85 L345,100" stroke="#2563eb" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="home-shell coverage-map-card fade-in-up">
                    <img src="{{ asset('images/speeda-coverage-map-1280.webp') }}"
                        srcset="{{ asset('images/speeda-coverage-map-640.webp') }} 640w, {{ asset('images/speeda-coverage-map-1280.webp') }} 1280w"
                        sizes="(max-width: 768px) 100vw, 1200px" width="1280" height="714" decoding="async"
                        alt="Speeda service coverage map for Ottawa, Gatineau, Montreal, Laval, and Toronto GTA"
                        loading="lazy">
                </div>
                <nav class="home-cities popular-tags" aria-label="{{ __('home.location') }}">
                    @foreach($locationClusters as $key => $label)
                        <a href="{{ route('service-providers.index', ['location' => $key]) }}" class="premium-lang-badge text-decoration-none">
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>

        @if(isset($siteTestimonials) && $siteTestimonials->isNotEmpty())
        <section class="home-section home-testimonials-section">
            <div class="container">
                <div class="home-testimonials-head fade-in-up">
                    <h2 class="home-testimonials-title">{{ __('home.testimonials_title') }}</h2>
                    <p class="home-testimonials-subtitle">{{ __('home.testimonials_subtitle') }}</p>
                </div>
                <div class="home-testimonials-grid home-testimonials-count-{{ $siteTestimonials->count() }}">
                    @foreach($siteTestimonials as $testimonial)
                        <article class="home-testimonial-card fade-in-up">
                            <span class="home-testimonial-quote-mark" aria-hidden="true">&ldquo;</span>

                            <div class="home-testimonial-stars"
                                 role="img"
                                 aria-label="{{ $testimonial->rating }} {{ __('home.testimonials_out_of_five') }}">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa{{ $i <= $testimonial->rating ? 's' : 'r' }} fa-star" aria-hidden="true"></i>
                                @endfor
                            </div>

                            <p class="home-testimonial-text" id="testimonial-{{ $testimonial->id }}">{{ $testimonial->testimonial_text }}</p>
                            <button type="button" class="btn btn-link p-0 align-self-start" data-expand-testimonial
                                aria-controls="testimonial-{{ $testimonial->id }}" aria-expanded="false"
                                data-more="{{ __('readiness.read_more') }}" data-less="{{ __('readiness.read_less') }}" hidden>{{ __('readiness.read_more') }}</button>

                            <footer class="home-testimonial-author">
                                @if($testimonial->display_photo)
                                    <img class="home-testimonial-avatar"
                                         src="{{ $testimonial->display_photo }}" onerror="this.onerror=null;this.src='{{ asset('images/user.png') }}';"
                                         alt="{{ $testimonial->display_name }}"
                                         width="52" height="52" loading="lazy">
                                @else
                                    <span class="home-testimonial-avatar home-testimonial-avatar-initial" aria-hidden="true">
                                        {{ $testimonial->display_initial }}
                                    </span>
                                @endif

                                <span class="home-testimonial-identity">
                                    <span class="home-testimonial-name">{{ $testimonial->display_name }}</span>
                                    @if($testimonial->display_city)
                                        <span class="home-testimonial-city">
                                            <i class="fas fa-location-dot" aria-hidden="true"></i>{{ $testimonial->display_city }}
                                        </span>
                                    @elseif($testimonial->display_title)
                                        <span class="home-testimonial-city">{{ $testimonial->display_title }}</span>
                                    @endif
                                </span>
                            </footer>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        @push('styles')
        <style>
            .home-testimonials-head { text-align: center; max-width: 640px; margin: 0 auto 2.5rem; }
            .home-testimonials-title { font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 800; color: #0F1F3D; margin-bottom: 0.5rem; }
            .home-testimonials-subtitle { color: #64748B; font-size: 1rem; }

            .home-testimonials-grid {
                display: grid;
                /*
                 * minmax(0, 1fr) — NOT 1fr. A bare `1fr` resolves to
                 * minmax(auto, 1fr), and `auto` refuses to shrink below the
                 * content's min-content width. A single long unbroken word in a
                 * testimonial then blew the column out and made the whole PAGE
                 * scroll sideways.
                 */
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 1.5rem;
                align-items: stretch;
            }

            .home-testimonials-grid.home-testimonials-count-1 {
                grid-template-columns: minmax(0, 1fr);
                max-width: 520px;
                margin-left: auto;
                margin-right: auto;
            }

            .home-testimonials-grid.home-testimonials-count-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                max-width: 860px;
                margin-left: auto;
                margin-right: auto;
            }

            .home-testimonial-card {
                position: relative;
                overflow: hidden;
                background: #ffffff;
                border: 1px solid #E9EDF5;
                border-radius: 20px;
                padding: 2.25rem 1.75rem 1.5rem;
                box-shadow: 0 4px 24px rgba(15, 31, 61, 0.06);
                display: flex;
                flex-direction: column;
                gap: 1rem;
                min-width: 0; /* let the grid actually shrink this track */
                transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            }
            .home-testimonial-card::before {
                content: '';
                position: absolute;
                inset: 0 0 auto 0;
                height: 4px;
                background: linear-gradient(90deg, #6366F1, #8B5CF6);
                opacity: 0;
                transition: opacity .2s ease;
            }
            .home-testimonial-card:hover {
                transform: translateY(-4px);
                border-color: #DDD6FE;
                box-shadow: 0 18px 40px -18px rgba(15, 31, 61, 0.28);
            }
            .home-testimonial-card:hover::before { opacity: 1; }

            .home-testimonial-quote-mark {
                position: absolute;
                top: -0.75rem;
                inset-inline-end: 1rem;
                font-size: 6rem;
                line-height: 1;
                font-family: Georgia, 'Times New Roman', serif;
                color: rgba(99, 102, 241, 0.10);
                pointer-events: none;
                user-select: none;
            }

            .home-testimonial-stars { color: #F59E0B; font-size: 0.95rem; letter-spacing: 2px; }

            .home-testimonial-text {
                color: #374151;
                font-size: 1rem;
                line-height: 1.75;
                margin: 0;
                flex: 1;
                /* Long unbroken strings must wrap instead of widening the card. */
                overflow-wrap: anywhere;
                word-break: break-word;
            }

            .home-testimonial-text.is-collapsed {
                /* Clamp only after the expansion control is available. */
                display: -webkit-box;
                -webkit-line-clamp: 6;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            .home-testimonial-author {
                display: flex;
                align-items: center;
                gap: 0.85rem;
                border-top: 1px solid #F1F5F9;
                min-width: 0;
                background: #ffffff;
                padding: 1rem 0 0;
            }
            .home-testimonial-avatar {
                width: 52px;
                height: 52px;
                border-radius: 50%;
                object-fit: cover;
                flex-shrink: 0;
                border: 2px solid #fff;
                box-shadow: 0 0 0 2px #EEF2FF;
                background: #EEF2FF;
            }
            .home-testimonial-avatar-initial {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                font-size: 1.25rem;
                color: #4F46E5;
            }
            .home-testimonial-identity { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
            .home-testimonial-name {
                font-weight: 700;
                color: #0F1F3D;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .home-testimonial-city {
                display: inline-flex;
                align-items: center;
                gap: 0.3rem;
                font-size: 0.85rem;
                color: #64748B;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .home-testimonial-city i { color: #94A3B8; font-size: 0.8rem; }

            @media (max-width: 992px) {
                .home-testimonials-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .home-testimonials-grid.home-testimonials-count-1 { grid-template-columns: minmax(0, 1fr); }
            }
            @media (max-width: 640px) {
                .home-testimonials-grid,
                .home-testimonials-grid.home-testimonials-count-2 {
                    grid-template-columns: minmax(0, 1fr);
                    max-width: 480px;
                    margin: 0 auto;
                }
            }
        </style>
        @endpush

        <section class="home-section home-section-muted" id="how-it-works" aria-labelledby="how-it-works-title">
            <div class="container">
                <div class="mb-4">
                    <h2 class="section-title mb-2" id="how-it-works-title">{{ __('home.how_it_works_title') }}</h2>
                    <p class="home-text-muted mb-0">{{ __('home.how_it_works_desc') }}</p>
                </div>
                <div class="row g-4 g-xl-5">
                    <div class="col-lg-6 fade-in-up">
                        <div class="home-shell home-benefit-panel benefits-split-left">
                            <h3 class="benefit-title home-benefit-heading home-benefit-heading-gold">
                                {{ __('home.for_clients') }}
                            </h3>
                            @include('partials.how-it-works', ['side' => 'client'])

                            <div class="benefit-item">
                                <div class="benefit-icon gold"><i class="fas fa-search"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.client_benefit1_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.client_benefit1_desc') }}</span>
                                </div>
                            </div>
                            <div class="benefit-item">
                                <div class="benefit-icon gold"><i class="fas fa-pen-to-square"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.client_benefit2_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.client_benefit2_desc') }}</span>
                                </div>
                            </div>
                            <div class="benefit-item">
                                <div class="benefit-icon gold"><i class="fas fa-tag"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.client_benefit3_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.client_benefit3_desc') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6 fade-in-up">
                        <div class="home-shell home-benefit-panel benefits-split-right">
                            <h3 class="benefit-title home-benefit-heading home-benefit-heading-green">
                                {{ __('home.for_providers') }}
                            </h3>
                            @include('partials.how-it-works', ['side' => 'provider'])

                            <div class="benefit-item">
                                <div class="benefit-icon green"><i class="fas fa-user-group"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.provider_benefit1_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.provider_benefit1_desc') }}</span>
                                </div>
                            </div>
                            <div class="benefit-item">
                                <div class="benefit-icon green"><i class="fas fa-comments"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.provider_benefit2_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.provider_benefit2_desc') }}</span>
                                </div>
                            </div>
                            <div class="benefit-item">
                                <div class="benefit-icon green"><i class="fas fa-chart-line"></i></div>
                                <div>
                                    <strong class="d-block home-text-dark">{{ __('home.provider_benefit5_title') }}</strong>
                                    <span class="home-text-muted">{{ __('home.provider_benefit5_desc') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if(isset($latestBlogPosts) && $latestBlogPosts->isNotEmpty())
            <section class="home-section">
                <div class="container">
                    <div class="home-shell home-section-panel fade-in-up">
                        <div class="home-section-head">
                            <div>
                                <h2 class="section-title mb-2">{{ __('home.latest_blogs_title') }}</h2>
                                <p class="section-subtitle mb-0">{{ __('home.latest_blogs_desc') }}</p>
                            </div>
                            <a href="{{ route('blogs.index') }}" class="premium-btn-outline home-inline-action">
                                {{ __('home.view_all_blogs') }}
                                <i class="fas fa-arrow-right home-inline-arrow"></i>
                            </a>
                        </div>

                        <div class="row g-4 home-blog-grid">
                            @foreach($latestBlogPosts as $post)
                                <div class="col-md-6 col-xl-4">
                                    <a href="{{ route('blogs.show', $post) }}" class="premium-blog-card-link">
                                        <article class="premium-blog-card home-blog-card">
                                            <div class="premium-blog-img">
                                                <img src="{{ $post->image_url }}" alt="{{ $post->localized_featured_image_alt }}"
                                                    class="w-100 h-100 object-fit-cover" loading="lazy">
                                                @if($post->category)
                                                    <div class="premium-blog-category">
                                                        {{ $post->category->translated_name ?? $post->category->name }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="premium-blog-body">
                                                <div class="home-blog-meta">
                                                    <span>{{ $post->published_date }}</span>
                                                    <span class="home-blog-dot"></span>
                                                    <span>
                                                        {{ max(1, (int) ($post->reading_time_minutes ?: ceil(str_word_count(strip_tags($post->localized_content)) / 200))) }}
                                                        {{ __('home.min_read') }}
                                                    </span>
                                                </div>
                                                <h3 class="fw-bold mb-2 home-text-dark home-blog-title">
                                                    {{ $post->localized_title }}
                                                </h3>
                                                <p class="small home-text-muted mb-0 excerpt-text">
                                                    {{ $post->localized_excerpt }}
                                                </p>
                                                <div class="home-blog-link">
                                                    <span class="small text-primary fw-bold">
                                                        {{ __('home.read_more') }}
                                                    </span>
                                                    <i class="fas fa-arrow-right home-inline-arrow"></i>
                                                </div>
                                            </div>
                                        </article>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="home-section">
            <div class="container">
                <div class="premium-cta-banner home-cta-panel fade-in-up">
                    <h2 class="display-5 fw-bold mb-3">{{ __('home.cta_title') }}</h2>
                    <p class="lead mb-4 opacity-75 mx-auto home-cta-copy">{{ __('home.cta_description') }}</p>

                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <a href="{{ route('service-providers.index') }}" class="premium-cta-btn-white">
                            <i class="fas fa-search"></i>
                            {{ __('home.find_provider') }}
                        </a>
                        <a href="{{ route('requests.create') }}" class="premium-cta-btn-white">
                            <i class="fas fa-pen-to-square"></i>
                            {{ __('home.post_request') }}
                        </a>
                        <a href="{{ route('register') }}" class="premium-cta-btn-outline">
                            <i class="fas fa-user-plus"></i>
                            {{ __('home.join_provider') }}
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
