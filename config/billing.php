<?php

return [
    'hst_rate'      => (float) env('HST_RATE', 0.13), 
    'tax_inclusive' => (bool) env('HST_TAX_INCLUSIVE', true),
    'issuer_line'   => env('INVOICE_ISSUER_LINE', 'Invoice issued by AssuredRent in the name and on behalf of Paramount Data Engineering Inc - 7033 Telford Way, Mississauga, ON L5S 1V4'),
];
