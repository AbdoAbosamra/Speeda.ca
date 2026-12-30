@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --primary-color: #4F46E5; /* Indigo */
            --primary-dark: #4338ca;
            --primary-light: #818cf8;
            --accent-color: #06b6d4; /* Cyan */
            --secondary-color: #64748b;
            --light-bg: #f8fafc;
            --surface-color: #ffffff;
            --dark-text: #1e293b;
            --muted-text: #64748b;
            --border-color: #e2e8f0;

            /* Modern Shadows */
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-hover: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);

            --radius-md: 12px;
            --radius-lg: 20px;
            --radius-xl: 30px;
        }

        /* Modal z-index fix */
        .modal {
            z-index: 10000 !important;
        }
        .modal-backdrop {
            z-index: 9999 !important;
        }

        /* Override some layout defaults for this page */
        main.py-4 {
            background-color: var(--light-bg);
            background-image:
                radial-gradient(at 0% 0%, hsla(253,16%,7%,0) 0, transparent 50%),
                radial-gradient(at 50% 0%, hsla(225,39%,30%,0) 0, transparent 50%),
                radial-gradient(at 100% 0%, hsla(339,49%,30%,0) 0, transparent 50%);
        }

        /* Navigation Adjustments */
        .navbar-brand img {
            width: 140px;
            height: auto;
        }

        /* Buttons Redesign */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: var(--radius-md);
            padding: calc(0.6rem * var(--pad, 1)) calc(1.8rem * var(--pad, 1));
            font-weight: 600;
            letter-spacing: 0.025em;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 14px 0 rgba(79, 70, 229, 0.39);
            position: relative;
            overflow: hidden;
            font-size: 0.95rem;
        }

        .btn-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(255,255,255,0.2), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.23);
            color: white;
        }
        .btn-primary:hover::after { opacity: 1; }

        .btn-outline-primary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
            border-radius: var(--radius-md);
            padding: calc(0.4rem * var(--pad, 1)) calc(1.4rem * var(--pad, 1));
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        }

        .btn-light {
            border-radius: var(--radius-md);
            font-weight: 600;
            padding: calc(0.6rem * var(--pad, 1)) calc(1.8rem * var(--pad, 1));
            color: var(--primary-dark);
            background: #fff;
            border: none;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .btn-light:hover {
            background: #f1f5f9;
            color: var(--primary-color);
            transform: translateY(-1px);
        }

        /* Breadcrumb */
        .breadcrumb {
            background: transparent;
            padding: calc(0.8rem * var(--pad, 1)) 0;
            font-size: 0.85rem;
        }
        .breadcrumb-item a {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .breadcrumb-item a:hover { color: var(--primary-color); }
        .breadcrumb-item.active {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Page Header */
        .page-header {
            padding: calc(1.8rem * var(--pad, 1)) 0 calc(0.8rem * var(--pad, 1)) 0;
            text-align: center;
        }
        .page-header h1 {
            font-weight: 800;
            font-size: 2.2rem;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: calc(0.4rem * var(--pad, 1));
            letter-spacing: -0.02em;
        }
        .page-header p {
            color: var(--muted-text);
            font-size: 1.05rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Search Hero Section */
        .search-section {
            background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);
            border-radius: var(--radius-lg);
            padding: 3rem 1.5rem;
            margin-bottom: 3.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255,255,255,0.5);
        }

        .search-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.1) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            z-index: 0;
        }
        .search-section::after {
            content: '';
            position: absolute;
            bottom: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.1) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            z-index: 0;
        }

        .search-content { position: relative; z-index: 1; }
        .search-section h3 {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--dark-text);
            margin-bottom: calc(0.5rem * var(--pad, 1));
        }
        .search-section p { font-size: 0.95rem; }

        .input-group-lg {
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }
        .input-group-lg:focus-within {
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            border-color: var(--primary-light);
        }
        .input-group-text {
            background: white;
            border: none;
            padding-left: calc(1.2rem * var(--pad, 1));
            color: var(--secondary-color);
        }
        .form-control {
            border: none;
            font-weight: 500;
            color: var(--dark-text);
            font-size: 0.95rem;
        }
        .form-control:focus { box-shadow: none; }

        /* Quick Navigation */
        .quick-nav {
            background: var(--surface-color);
            border-radius: var(--radius-lg);
            padding: 1.8rem;
            margin-bottom: calc(3.5rem * var(--pad, 1));
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        .quick-nav-title {
            font-weight: 700;
            font-size: 1.15rem;
            margin-bottom: calc(1.2rem * var(--pad, 1));
            color: var(--dark-text);
            text-align: center;
            position: relative;
        }
        .quick-nav-title::after {
            content: '';
            display: block;
            width: 40px;
            height: 3px;
            background: var(--primary-color);
            margin: calc(0.4rem * var(--pad, 1)) auto 0;
            border-radius: 2px;
        }

        .quick-nav-item {
            text-align: center;
            padding: calc(1.2rem * var(--pad, 1)) calc(0.8rem * var(--pad, 1));
            border-radius: var(--radius-md);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            color: inherit;
            display: block;
            height: 100%;
            border: 1px solid transparent;
        }
        .quick-nav-item:hover {
            background: #f8fafc;
            transform: translateY(-5px);
            border-color: rgba(79, 70, 229, 0.1);
            box-shadow: var(--shadow-md);
            text-decoration: none;
            color: var(--primary-color);
        }

        .quick-nav-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto calc(0.8rem * var(--pad, 1));
            font-size: 1.5rem;
            color: white;
            box-shadow: var(--shadow-md);
            transition: transform 0.3s ease;
        }
        .quick-nav-item:hover .quick-nav-icon { transform: scale(1.1) rotate(5deg); }

        .quick-nav .row {
            justify-content: center;
        }

        /* Section Grid Cards */
        .section-grid-card {
            background: var(--surface-color);
            position: relative;
            scroll-margin-top: 110px;
        }

        .section-grid-card:hover {
            transform: translateY(-8px) !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
        }

        .transition-icon {
            transition: transform 0.3s ease;
            transform-origin: center;
        }

        button[aria-expanded="true"] .transition-icon {
            transform: rotate(180deg);
        }

        .subcategory-link {
            transition: all 0.2s ease-in-out;
        }

        .subcategory-link:hover {
            color: var(--primary-color) !important;
            padding-inline-start: 4px;
        }

        [dir="rtl"] .rtl-flip {
            transform: scaleX(-1);
        }

        /* Statistics / Location Alert */
        .stat-card {
            background: white;
            border-radius: var(--radius-md);
            padding: calc(1.5rem * var(--pad, 1));
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
        .stat-number { font-size: 2rem; font-weight: 800; margin-bottom: calc(0.5rem * var(--pad, 1)); color: var(--primary-color); }

        .location-alert {
            border-radius: var(--radius-md);
            border: none;
            background: linear-gradient(135deg, #eff6ff, #fff);
            box-shadow: var(--shadow-sm);
            color: var(--dark-text);
            border-left: 4px solid var(--primary-color);
        }

        /* Empty State */
        .empty-state {
            padding: calc(3rem * var(--pad, 1)) calc(2rem * var(--pad, 1));
            text-align: center;
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px dashed var(--border-color);
        }
        .empty-state i { font-size: 3.5rem; color: #cbd5e1; margin-bottom: calc(1.5rem * var(--pad, 1)); display: block; }

        /* Modal Redesign */
        .modal-content { border: none; border-radius: var(--radius-lg); box-shadow: var(--shadow-hover); overflow: hidden; }
        .modal-header { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; border: none; padding: calc(1.2rem * var(--pad, 1)); }
        .modal-body { padding: calc(1.5rem * var(--pad, 1)); background: #f8fafc; }
        .modal-footer { border: none; padding: calc(1.2rem * var(--pad, 1)); background: white; }
        .form-control, .form-control:focus {
            background-color: #f8fafc;
            border: 1px solid var(--border-color);
            padding: calc(0.7rem * var(--pad, 1)) calc(1rem * var(--pad, 1));
            font-size: 0.95rem;
        }

        /* Scroll Animation Classes */
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
        .reveal.active { opacity: 1; transform: translateY(0); }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.8rem; }
            .search-section { padding: calc(2rem * var(--pad, 1)) calc(1.2rem * var(--pad, 1)); margin-bottom: calc(2.5rem * var(--pad, 1)); }
            .quick-nav { padding: calc(1.2rem * var(--pad, 1)); }
        }
    </style>
@endpush

@section('content')
    <div class="container mt-4">
        <!-- Breadcrumb Navigation -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb justify-content-center">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home me-1"></i>{{ __('general.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page"><i class="fas fa-tags me-1"></i>{{ __('general.categories') }}</li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="page-header reveal">
            <h1>
                @if($selectedCity)
                    {{ __('categories.professional_services_in', ['city' => $selectedCity->localized_name]) }}
                @else
                    {{ __('categories.browse_categories') }}
                @endif
            </h1>
            <p>
                @if($selectedCity)
                    {{ __('categories.find_trusted_in_city', ['city' => $selectedCity->localized_name]) }}
                @else
                    {{ __('categories.discover_professionals') }}
                @endif
            </p>
        </div>

        <!-- Search Section -->
        <div class="search-section reveal">
            <div class="search-content">
                <div class="row align-items-center">
                    <div class="col-lg-10 mx-auto text-center">
                        <h3 class="mb-2">{{ __('categories.find_right_professional_title') }}</h3>
                        <p class="mb-4 text-muted">{{ __('categories.find_right_professional_desc') }}</p>

                        <!-- Search Form -->
                        <form method="GET" action="{{ route('categories') }}" class="mt-4">
                            <div class="row g-2 align-items-center justify-content-center">
                                <div class="col-md-8">
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" name="search" class="form-control ps-0"
                                            placeholder="{{ __('categories.search_categories_placeholder') }}"
                                            value="{{ $search ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-grid gap-2">
                                        <x-ui.button type="submit" class="btn btn-primary btn-lg">
                                            {{ __('categories.search_button') }}
                                        </x-ui.button>
                                        @if($search)
                                            <x-ui.button :href="route('categories')" variant="secondary" size="sm" icon="fas fa-times" class="btn btn-light btn-sm mt-1">
                                                {{ __('categories.clear_search') }}
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if($selectedCity)
                                <input type="hidden" name="city_id" value="{{ request()->input('city_id') }}">
                            @endif
                        </form>

                        @if($search)
                            <div class="mt-3">
                                <span class="badge bg-white text-primary shadow-sm">
                                    <i class="fas fa-info-circle me-1"></i>
                                    {{ __('categories.search_results_for', ['query' => $search]) }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Navigation -->
        <div class="quick-nav reveal">
            <h4 class="quick-nav-title">{{ __('categories.quick_navigation') }}</h4>
            <div class="row g-3">
                @foreach($sections ?? [] as $section)
                    <div class="col-lg-2 col-md-4 col-6">
                        <a href="#{{ $section->anchor_id }}" class="quick-nav-item">
                            <div class="quick-nav-icon" style="background: linear-gradient(135deg, {{ $section->color ?? '#2563EB' }}, {{ $section->color ?? '#2563EB' }}cc);">
                                <i class="{{ $section->icon }}"></i>
                            </div>
                            <h6 class="mb-0 fw-bold">{{ $section->translated_name }}</h6>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Location Alert -->
        @if($selectedCity)
            <div class="alert location-alert d-flex align-items-center mb-5 reveal" role="alert">
                <i class="fas fa-map-marker-alt fa-2x me-3 text-primary"></i>
                <div class="flex-grow-1">
                    <strong>{{ __('categories.showing_services_in') }} {{ $selectedCity->localized_name }}</strong>
                </div>
                <a href="{{ route('categories') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    {{ __('categories.show_all_cities') }}
                </a>
            </div>
        @endif

        @php
            $sectionImages = [
                'home-property-services' => asset('images/sections/Home property .jpeg'),
                'automotive-services' => asset('images/sections/automotive services.jpeg'),
                'professional-business-services' => asset('images/sections/professional .jpeg'),
                'personal-lifestyle-services' => asset('images/sections/personal.jpeg'),
                'food-services' => asset('images/sections/Food Services .jpeg'),
                'grocery-supermarkets' => asset('images/sections/supermarket.jpeg'),
                'technical-repair-services' => asset('images/sections/Techincal.jpeg'),
                'construction-services' => asset('images/sections/construction.png'),
                'others' => asset('images/sections/other.jpeg')
            ];
            $fallbackImages = [
                'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=600&q=80',
                'https://images.unsplash.com/photo-1581093458791-9f3c3900df4b?w=600&q=80',
                'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=600&q=80',
                'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600&q=80'
            ];
        @endphp

        <!-- Categories Sections Grid -->
        <div class="row g-4 mb-5">
            @forelse($sections ?? [] as $section)
                @php
                    $coverImage = $sectionImages[$section->slug] ?? $fallbackImages[$loop->index % count($fallbackImages)];
                @endphp
                <div class="col-xl-4 col-lg-6 reveal" id="{{ $section->anchor_id }}">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden section-grid-card transition-all">

                        <!-- Expressive Cover Image -->
                        <div class="card-img-top position-relative" style="height: 220px;">
                            <img src="{{ $coverImage }}" class="w-100 h-100 object-fit-cover" alt="{{ $section->translated_name }}">
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.7) 100%);"></div>
                            <div class="position-absolute bottom-0 start-0 p-4 text-white">
                                <h3 class="fw-bold mb-1 fs-4 text-white">{{ $section->translated_name }}</h3>
                                <p class="mb-0 small text-white-50">{{ $section->translated_description ?: __('general.explore_services', ['name' => $section->translated_name]) }}</p>
                            </div>
                        </div>

                        <!-- Card Body with Categories -->
                        <div class="card-body d-flex flex-column p-4 bg-white">
                            <div class="category-list flex-grow-1">
                                @forelse($section->children as $category)
                                    <div class="category-item mb-3">
                                        @if($category->children->isNotEmpty())
                                            <!-- Subcategories Accordion Button -->
                                            <button class="btn btn-light w-100 text-start d-flex justify-content-between align-items-center rounded-3 p-3 fw-medium"
                                                    type="button" data-bs-toggle="collapse" data-bs-target="#collapseCategory{{ $category->id }}"
                                                    aria-expanded="false" aria-controls="collapseCategory{{ $category->id }}"
                                                    style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                                <span class="text-dark">{{ $category->translated_name }}</span>
                                                <i class="fas fa-chevron-down small text-muted transition-icon"></i>
                                            </button>

                                            <!-- Subcategories List -->
                                            <div class="collapse" id="collapseCategory{{ $category->id }}">
                                                <div class="pt-3 pb-2 ps-4 pe-4 bg-white border border-top-0 rounded-bottom-3 mt-n1 mb-2" style="border-color: #e2e8f0 !important;">
                                                    <ul class="list-unstyled mb-0">
                                                        @foreach($category->children as $child)
                                                            <li class="py-2 border-bottom border-light">
                                                                <a href="{{ \App\Support\ListingUrl::fromQuery(array_filter(['category' => $child->slug, 'location' => $selectedCity?->id])) }}" class="text-decoration-none text-secondary d-flex align-items-center subcategory-link transition-all hover-primary">
                                                                    <span class="me-2 text-primary" style="font-size: 0.6rem;">●</span> {{ $child->translated_name }}
                                                                </a>
                                                            </li>
                                                        @endforeach
                                                        <li class="py-2 mt-1">
                                                           <a href="{{ \App\Support\ListingUrl::fromQuery(array_filter(['category' => $category->slug, 'location' => $selectedCity?->id])) }}" class="text-primary fw-bold text-decoration-none d-flex align-items-center">
                                                                {{ __('general.view_all') ?? 'View All' }} <i class="fas fa-arrow-right ms-2 rtl-flip small"></i>
                                                           </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        @else
                                            <!-- Direct Link if no subcategories -->
                                            <a href="{{ \App\Support\ListingUrl::fromQuery(array_filter(['category' => $category->slug, 'location' => $selectedCity?->id])) }}"
                                               class="btn btn-light w-100 text-start d-flex justify-content-between align-items-center rounded-3 p-3 fw-medium text-decoration-none"
                                               style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                                <span class="text-dark">{{ $category->translated_name }}</span>
                                                <i class="fas fa-arrow-right small text-muted rtl-flip"></i>
                                            </a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-3">
                                        <i class="fas fa-folder-open mb-2 d-block fs-4 text-light"></i>
                                        <p class="small mb-0">{{ __('categories.none_available') }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <!-- Empty State -->
                <div class="col-12 reveal">
                    <x-public.empty-state
                        icon="fas fa-folder-open"
                        title="{{ __('categories.none_available') }}"
                        description="{{ __('categories.adding_categories_message') }}"
                    />
                </div>
            @endforelse
        </div>

        <!-- Call to Action Section -->
        @if(isset($sections) && count($sections) > 0)
            <div class="section-card text-center bg-white reveal mb-5 p-5 rounded-4 shadow-sm">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="mb-4 d-inline-block p-3 rounded-circle bg-light text-primary">
                            <i class="fas fa-hands-helping fa-2x"></i>
                        </div>
                        <h3 class="fw-bold mb-3">{{ __('categories.cant_find_what_you_need') }}</h3>
                        <p class="text-muted mb-4">{{ __('categories.help_you_find_message') }}</p>
                        <a href="#" class="btn btn-outline-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#suggestionModal">
                            <i class="fas fa-plus-circle me-2"></i> {{ __('categories.suggest_category') }}
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Suggestion Modal -->
    <div class="modal fade" id="suggestionModal" tabindex="-1" aria-labelledby="suggestionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="suggestionModalLabel">
                        <i class="fas fa-lightbulb me-2"></i>
                        {{ __('categories.suggest_new_category') }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="suggestionForm">
                        <div class="mb-4">
                            <label for="categoryName" class="form-label fw-bold text-dark">
                                {{ __('categories.category_name') }}
                                <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-tag text-muted"></i></span>
                                <input type="text" class="form-control border-start-0" id="categoryName"
                                    placeholder="{{ __('categories.category_name_placeholder') }}" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="categoryDescription" class="form-label fw-bold text-dark">
                                {{ __('categories.description') }}
                                <span class="text-muted small fw-normal">({{ __('general.optional') }})</span>
                            </label>
                            <textarea class="form-control" id="categoryDescription" rows="4"
                                placeholder="{{ __('categories.description_placeholder') }}"></textarea>
                        </div>
                        <div class="alert alert-light border border-info d-flex align-items-center">
                            <i class="fab fa-facebook-messenger fa-2x text-primary me-3"></i>
                            <div class="small text-muted">
                                <strong class="d-block text-dark">{{ __('categories.note') ?? 'Note' }}:</strong>
                                {{ __('categories.messenger_redirect_info') ?? 'You will be redirected to Messenger to send your suggestion.' }}
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light text-muted" data-bs-dismiss="modal">
                        {{ __('general.cancel') }}
                    </button>
                    <button type="button" class="btn btn-primary" onclick="submitSuggestion()">
                        <i class="fab fa-facebook-messenger me-2"></i>
                        {{ __('categories.send_via_messenger') ?? __('categories.submit_suggestion') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const requiredFieldsMessage = @json(__('validation.fill_required_fields'));
        const suggestionSuccessMessage = @json(__('categories.suggestion_success'));

        document.addEventListener('DOMContentLoaded', function () {
            // Scroll Reveal Animation using Intersection Observer
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            const revealElements = document.querySelectorAll('.reveal');
            revealElements.forEach(el => observer.observe(el));

            // Smooth scrolling for quick navigation
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;

                    const target = document.querySelector(targetId);
                    if (target) {
                        const headerOffset = 100;
                        const elementPosition = target.getBoundingClientRect().top;
                        const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                        window.scrollTo({
                            top: offsetPosition,
                            behavior: "smooth"
                        });
                    }
                });
            });
        });

        function submitSuggestion() {
            const categoryName = document.getElementById('categoryName').value;
            const categoryDescription = document.getElementById('categoryDescription').value;

            if (!categoryName) {
                alert(requiredFieldsMessage);
                return;
            }

            const message = `{{ __('categories.new_category_suggestion') ?? 'New Category Suggestion' }}:\n${categoryName}${categoryDescription ? '\n' + categoryDescription : ''}`;
            const messengerUrl = `https://m.me/61583422931690?text=${encodeURIComponent(message)}`;
            window.open(messengerUrl, '_blank');

            const modalElement = document.getElementById('suggestionModal');
            const modal = bootstrap.Modal.getInstance(modalElement) || new bootstrap.Modal(modalElement);
            modal.hide();

            document.getElementById('suggestionForm').reset();
        }
    </script>
@endpush
