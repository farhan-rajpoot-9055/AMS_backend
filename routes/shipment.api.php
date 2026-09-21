<?php

/**
 * Routes for shipment.
**/
// get shipment create data
Route::get( 'shipments/create', 'Package\ShipmentController@create' )->middleware( 'role.check:Shipment@Create' );
// shipment create
Route::post( 'shipments', 'Package\ShipmentController@store' )->middleware( 'role.check:Shipment@Create' );
// get shipment list
Route::get( 'shipments/{packageId}', 'Package\ShipmentController@show' )->middleware( 'role.check:Shipment@View' );
Route::get( 'shipments/{packageId}/pdf', 'Package\ShipmentController@pdf' )->middleware( 'role.check:Shipment@View' );
Route::get( 'shipments/{packageId}/print', 'Package\ShipmentController@print' )->middleware( 'role.check:Shipment@View' );
// Ready mail
Route::get('shipments/{id}/mail','Package\ShipmentController@readyMail')->middleware( 'role.check:Shipment@View' );
// Send mail
Route::post('shipments/{id}/mail','Package\ShipmentController@sendMail')->middleware( 'role.check:Shipment@View' );
// shipment deliver
Route::put( 'shipments/{packageId}/deliver', 'Package\ShipmentController@deliver' )->middleware( 'role.check:Shipment@Edit' );
// shipment undeliver
Route::put( 'shipments/{packageId}/undeliver', 'Package\ShipmentController@undeliver' )->middleware( 'role.check:Shipment@Edit' );
// Delete package shipment
Route::delete( 'shipments/{packageId}', 'Package\ShipmentController@destroy' )->middleware( 'role.check:Shipment@Delete' );
