<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::post('accounts/income/stock', 'AccountsController@saveIncomeStock')->name('accounts.income.stock');
});
