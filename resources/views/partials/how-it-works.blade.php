{{-- The three steps of one side: $side is "client" or "provider". --}}
<ol class="home-how home-how--{{ $side }}">
    @for($step = 1; $step <= 3; $step++)
        <li>{{ __("home.{$side}_step{$step}") }}</li>
    @endfor
</ol>
