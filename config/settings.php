<?php

return [
    // Brand identity — Velantrio Ventures (velantrio.com)
    'brand_name' => env('BRAND_NAME', 'Velantrio CRM'),
    'brand_company' => env('BRAND_COMPANY', 'Velantrio Ventures'),
    'brand_short_name' => env('BRAND_SHORT_NAME', 'Velantrio'),
    'brand_tagline' => env('BRAND_TAGLINE', 'Your Extended Team, Your Growth Partner'),
    'brand_subtitle' => env('BRAND_SUBTITLE', 'IT, AI & Offshore Operations CRM'),
    'brand_domain' => env('BRAND_DOMAIN', 'velantrio.com'),
    'brand_url' => env('BRAND_URL', 'https://velantrio.com'),
    'brand_email' => env('BRAND_EMAIL', 'info@velantrio.com'),
    'brand_careers_email' => env('BRAND_CAREERS_EMAIL', 'careers@velantrio.com'),
    'brand_address' => env('BRAND_ADDRESS', 'Plot No. I-36, Sector 83, JLPL Industrial Area, SAS Nagar (Mohali), Punjab 140306, India'),
    'brand_location' => env('BRAND_LOCATION', 'Mohali (Punjab), India'),
    'assets_version' => env('ASSETS_VERSION', '2.1.0'),

    // Default format for displaying date and time throughout the application
    'clean_datetime_format' => 'Y-m-d H:i:s',

    // Phone numbers to bypass from being recorded as inbound leads
    'bypassed_phone_numbers' => explode(',', env('BYPASS_PHONE_NUMBERS', '9117442498,7889267713,7009485497,8533056030,9555613534,9501595324')),
];
