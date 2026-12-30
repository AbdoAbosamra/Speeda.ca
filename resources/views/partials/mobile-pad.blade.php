{{--
    Spacing on phones. Every padding, margin and gap on the public site is
    multiplied by --pad, so this one number makes phones tighter or roomier.
    The admin panel and the provider dashboard keep their own spacing.
    Include it after Bootstrap: the rest scales Bootstrap's own spacing.
--}}
@php
    $pad = fn (string $size) => "calc({$size} * var(--pad, 1))";
    $sides = ['top' => ['y', 't'], 'bottom' => ['y', 'b'], 'left' => ['x', 's'], 'right' => ['x', 'e']];
@endphp
<style>
    @media (max-width: 767.98px) {
        body:not(.admin-route-active) { --pad: .7; }

        .card { --bs-card-spacer-y: {{ $pad('1rem') }}; --bs-card-spacer-x: {{ $pad('1rem') }}; --bs-card-cap-padding-y: {{ $pad('.5rem') }}; --bs-card-cap-padding-x: {{ $pad('1rem') }}; }
        .modal { --bs-modal-padding: {{ $pad('1rem') }}; --bs-modal-header-padding: {{ $pad('1rem') }}; }
        .alert { --bs-alert-padding-y: {{ $pad('1rem') }}; --bs-alert-padding-x: {{ $pad('1rem') }}; }

        /* Containers and rows share the gutter variable, so both shrink together and nothing hangs off the side. */
        .container, .container-fluid, .row { --bs-gutter-x: {{ $pad('1.5rem') }}; }
@foreach (['0rem', '.25rem', '.5rem', '1rem', '1.5rem', '3rem'] as $step => $size)
        .g-{{ $step }}, .gx-{{ $step }} { --bs-gutter-x: {{ $pad($size) }}; }
        .g-{{ $step }}, .gy-{{ $step }} { --bs-gutter-y: {{ $pad($size) }}; }
@continue($step < 2)
        .gap-{{ $step }} { gap: {{ $pad($size) }} !important; }
@foreach ($sides as $side => [$axis, $edge])
        :is(.p-{{ $step }}, .p{{ $axis }}-{{ $step }}, .p{{ $edge }}-{{ $step }}):where(:not(input, select, textarea)) { padding-{{ $side }}: {{ $pad($size) }} !important; }
        :is(.m-{{ $step }}, .m{{ $axis }}-{{ $step }}, .m{{ $edge }}-{{ $step }}) { margin-{{ $side }}: {{ $pad($size) }} !important; }
@endforeach
@endforeach
    }
</style>
