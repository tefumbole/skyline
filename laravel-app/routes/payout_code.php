<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::post('admin/payout/code', 'PayoutController@sendCode')->name('payout.code');
});
