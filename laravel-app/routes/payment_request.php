<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::post('payment/request-selection', 'PaymentController@requestSelection')->name('payment.request_selection');
    Route::post('sales/{id}/request-payment', 'PaymentController@requestSalePayment')->where('id', '[0-9]+')->name('sale.request_payment');
});
