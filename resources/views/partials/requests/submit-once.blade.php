{{-- One tap, one request: a slow connection must not send a form twice. --}}
@push('scripts')
<script>
    (function () {
        const buttons = (form) => form.querySelectorAll('[type=submit]');
        const forms = document.querySelectorAll('[data-cr-form]');
        forms.forEach((form) => form.addEventListener('submit', () => buttons(form).forEach((b) => { b.disabled = true; })));
        // Coming back with the Back button.
        window.addEventListener('pageshow', () => forms.forEach((form) => buttons(form).forEach((b) => { b.disabled = false; })));
    })();
</script>
@endpush
