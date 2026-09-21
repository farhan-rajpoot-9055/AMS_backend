<?php

/**routes for account**/

    Route::put('old_accounts/update', 'Account\OldAccountsMappingController@update');

    Route::get('old_accounts', 'Account\OldAccountsMappingController@create');

