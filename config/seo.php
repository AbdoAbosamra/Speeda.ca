<?php

return [
    // Status of the redirects from old provider-list links (?category=…) to
    // /services/… links. 302 while a rollback is still possible, then 301.
    'listing_redirect_status' => (int) env('LISTING_REDIRECT_STATUS', 302),
];
