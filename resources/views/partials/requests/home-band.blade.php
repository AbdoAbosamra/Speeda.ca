{{-- Home "Service requests" band. The two buttons are the two sides of one chat: the customer asks, the provider answers. --}}
<section class="home-section pb-0" aria-labelledby="home-requests-title">
    <div class="container">
        <div class="home-requests">
            <div>
                <p class="home-requests-label">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                    {{ __('requests.nav') }}
                    <span class="badge-new">{{ __('home.badge_new') }}</span>
                </p>
                <h2 id="home-requests-title">{{ __('home.requests_headline') }}</h2>
                <p class="home-requests-text">{{ __('home.requests_text') }}</p>
            </div>
            <div class="home-requests-sides">
                <div class="home-requests-side">
                    <b>{{ __('home.for_clients') }}</b>
                    <a href="{{ route('requests.create') }}" class="so-btn so-btn-primary">
                        <i class="fas fa-pen-to-square" aria-hidden="true"></i> {{ __('home.post_request') }}
                    </a>
                </div>
                <div class="home-requests-side home-requests-side--reply">
                    <b>{{ __('home.for_providers') }}</b>
                    <a href="{{ route('requests.index') }}" class="so-btn so-btn-ghost">
                        <i class="fas fa-list-ul" aria-hidden="true"></i> {{ __('home.browse_requests') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
