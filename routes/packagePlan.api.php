<?php

/**
 * Route for package plans
 **/
Route::get('package_plan/{id}', 'PackagePlan\PackagePlanController@getPackagePlans');
Route::post('package_plan/package_page/{org_id}', 'PackagePlan\PackagePlanController@setPackagePageVisibility');
Route::post('package_plan/{org_id}/{pkg_id}', 'PackagePlan\PackagePlanController@setOrganizationPackage');

