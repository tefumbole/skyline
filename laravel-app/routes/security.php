<?php

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::get('admin/security-incidents/{id}', 'SecurityIncidentController@show')
        ->where('id', 'sec-[0-9]{14}-[a-f0-9]{8}')
        ->name('security.incident');
});
