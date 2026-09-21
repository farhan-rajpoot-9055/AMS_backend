<?php


return [
    // Stripe key
    'stripe_key' => env('STRIPE_KEY',''),
    // settings
    'mode' => 'subscription',
    'quantity' => 1,
    'payment_method_types' => ['card'],
    // packages price id
    'basic-package-monthly'				=> env('BASIC_PACKAGE_MONTHLY'), // recurring package
    'basic-package-three-months'		=> env('BASIC_PACKAGE_THREE_MONTHS_ONETIME'), // one time payment package
    'basic-package-yearly'				=> env('BASIC_PACKAGE_YEARLY'), // recurring package
    'standard-package-monthly'			=> env('STANDARD_PACKAGE_MONTHLY'), // recurring package
    'standard-package-three-months'		=> env('STANDARD_PACKAGE_THREE_MONTHS_ONETIME'), // one time payment package
    'standard-package-yearly'			=> env('STANDARD_PACKAGE_YEARLY'),  // recurring package
    'professional-package-monthly'		=> env('PROFESSIONAL_PACKAGE_MONTHLY'),// recurring package
    'professional-package-three-months'	=> env('PROFESSIONAL_PACKAGE_THREE_MONTHS_ONETIME'),  // one time payment package
    'professional-package-yearly'		=> env('PROFESSIONAL_PACKAGE_YEARLY'), // recurring package

    // for uat or dev testing
    'one-day-recurring'                 => env('one-day-recurring'), // recurring package
    'one-day'                           => env('one-day-one-time') // one time payment package
];
