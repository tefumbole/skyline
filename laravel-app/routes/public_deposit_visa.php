<?php

Route::middleware(['web', 'throttle:20,1'])->group(function () {
    Route::post('payments/deposit/visa-intent', 'PublicDonateController@visaIntent')->name('payments.deposit.visa');
});
