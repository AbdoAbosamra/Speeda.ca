<?php

return [
    // Status of the redirects from old provider-list links (?category=…) to
    // /services/… links. 302 while a rollback is still possible, then 301.
    'listing_redirect_status' => (int) env('LISTING_REDIRECT_STATUS', 302),

    // Providers a /services/{category}/{city} page needs before Google may
    // index it on its own. An admin can override one page in Categories › SEO.
    'city_page_min_providers' => (int) env('CITY_PAGE_MIN_PROVIDERS', 2),
];
