<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::post('products/bulk-price', 'ProductController@bulkPrice')->name('products.bulk-price');
});
