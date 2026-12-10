<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::post('payments/visa-intent', 'PaymentController@visaIntent')->name('payment.visa-intent');
});
