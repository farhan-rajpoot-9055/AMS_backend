<?php

/**
 * Route for check status of the payment
 **/


Route::post('payment/paypal_payment', 'PackagePlan\PaymentController@payWithPaypal');
Route::post('payment/stripe_payment', 'PackagePlan\PaymentController@payWithStripe');

