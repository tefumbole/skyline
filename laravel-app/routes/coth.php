<?php

Route::middleware('web')->group(function () {
    Route::get('/chill-on-the-hill/arrive/{token}', 'CothController@arrive')->name('coth.arrive');
    Route::get('/chill-on-the-hill/party', 'CothController@party')->name('coth.party');
});
