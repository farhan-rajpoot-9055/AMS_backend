<?php

// Get Filter Preferences
Route::get('filter-preferences', 'FilterPreferences\FilterPreferencesController@index');
// Store  Filter Preferences
Route::post('filter-preferences', 'FilterPreferences\FilterPreferencesController@store')->middleware('request.validation');
// sorting Filter Preferences
Route::post('reorder', 'FilterPreferences\FilterPreferencesController@reorder');
// Update Filter Preferences
Route::put('filter-preferences/{id}', 'FilterPreferences\FilterPreferencesController@update');
// Delete Filter Preferences
Route::delete('filter-reset/{slug}', 'FilterPreferences\FilterPreferencesController@reset');
