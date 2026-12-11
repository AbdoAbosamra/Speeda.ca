{{-- Latest open requests: $requests. Needs partials.requests.styles. --}}
<section class="home-section so-scope" aria-labelledby="cr-latest">
    <div class="container">
        <div class="so-home-head">
            <div class="so-home-title">
                <h2 class="section-title mb-1" id="cr-latest">{{ __('requests.latest_title') }}</h2>
                <p class="section-subtitle mb-0">{{ __('requests.latest_subtitle') }}</p>
            </div>
            <a href="{{ route('requests.index') }}" class="so-btn so-btn-ghost">{{ __('requests.view_all') }}</a>
        </div>
        <div class="cr-list">
            @foreach($requests as $item)
                @include('partials.requests.card')
            @endforeach
        </div>
    </div>
</section>
