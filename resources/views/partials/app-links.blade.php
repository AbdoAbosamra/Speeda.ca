{{-- App Store / Google Play. A store without a link in config/services.php shows as "coming soon", never as a dead button. --}}
<div class="app-links">
    @foreach([['App Store', 'fa-apple', config('services.mobile_app.app_store')], ['Google Play', 'fa-google-play', config('services.mobile_app.google_play')]] as [$store, $icon, $url])
        @if($url)
            <a class="app-link" href="{{ $url }}" target="_blank" rel="noopener">
                <i class="fab {{ $icon }}" aria-hidden="true"></i><b>{{ $store }}</b>
            </a>
        @else
            <span class="app-link app-link--soon">
                <i class="fab {{ $icon }}" aria-hidden="true"></i><span><b>{{ $store }}</b><small>{{ __('home.app_soon') }}</small></span>
            </span>
        @endif
    @endforeach
</div>
