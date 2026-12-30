{{--
    For pages with their own <head> that show the shared menu without app.css.
    'bootstrap' => true is for pages that do not load Bootstrap: the menu's
    notification window needs it. The layer lets the page's own styles win.
--}}
@if ($bootstrap ?? false)
    <style>@import url("https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css") layer(bootstrap); :where(h1, h2, h3, h4, h5, h6) { font-weight: bold; line-height: inherit; }</style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
@endif
@vite('resources/css/navigation.css')
