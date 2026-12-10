<?php

Route::middleware(['web', 'throttle:20,1'])->group(function () {
    Route::post('pay/invoice/{sale}/{token}/visa-intent', 'RestaurantPayController@visaIntent')->name('restaurant.pay.visa');
});
