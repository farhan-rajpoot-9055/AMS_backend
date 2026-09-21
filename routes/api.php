<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//
//Route::middleware('auth:api')->get('/user', function (Request $request) {
//    return $request->user();
//});

/**
 * Routes for registration.
 **/
Route::group(['prefix' => 'v1'], function () {

    Route::post('register', 'Auth\RegisterController@store');
    Route::post('register/confirm', 'Auth\RegisterController@confirm');
    Route::post('register/reconfirm', 'Auth\RegisterController@reconfirm');
    Route::group(['middleware' => ['validate.token']], function () {
        Route::get('register/organization', 'OrganizationController@create');
        Route::post('register/organization', 'OrganizationController@store');
        Route::get( 'organizations/ims', 'OrganizationController@imsOrganizations' );
        Route::post( 'organizations/ims/share_all', 'OrganizationController@shareAllOrganizations' );
        Route::post( 'organizations/ims/un_share_all', 'OrganizationController@unshareAllOrganizations' );
        Route::post( 'organizations/ims/{id}', 'OrganizationController@shareOrganization' );
        Route::post( 'organizations/shared_organizations', 'OrganizationController@shareSpecificOrganizations' );
        Route::get('all_module_permissions', 'Modules\ModulesPermissionsController@index');
        Route::get('module_permissions', 'Modules\ModulesPermissionsController@show')->middleware('role.check:ModulePreference@View');
        Route::post('preference/module_permissions', 'Modules\ModulesPermissionsController@store')->middleware('role.check:ModulePreference@Edit');
        Route::post('module_permissions', 'Modules\ModulesPermissionsController@store');
        Route::get('general_modules', 'Modules\ModulesPermissionsController@generalModules');
        Route::get('general_categories', 'Category\CategoryController@getGeneralCategories');
        Route::post('import_categories', 'Category\CategoryController@importCategories');
    });


    /**
     * Routes for auth.
     */
    Route::post('auth/login', 'Auth\AuthenticateController@login');
    Route::post('auth/books_sso_login', 'Auth\AuthenticateController@sso_login');
    Route::post('books_info', 'Auth\AuthenticateController@ssoInfo')->middleware('nocache');
    Route::get('auth/user', 'Auth\AuthenticateController@user');
    Route::get('auth/logout', 'Auth\AuthenticateController@logout');
    Route::get('auth/books_sso_logout', 'Auth\AuthenticateController@sso_logout');
    Route::post('auth/accessToken', 'Auth\AuthenticateController@accessToken')->name('accessToken');

    /**
     * User Status by Active/ Deactive
     */
    Route::post('user/info/update', 'V1\UserController@userColumnsUpdate');

    /**
     * Routes for forgotten password.
     */
    Route::post('password/forget', 'Auth\PasswordController@forgetPassword');
    Route::post('password/forget/reset', 'Auth\PasswordController@forgetPasswordReset');
    Route::post('reset-password', 'Auth\PasswordController@PasswordReset');

    /**
     * Routes for Update password.
     */
    Route::post('password/current/check', 'Auth\PasswordController@checkCurrentPassword');
    Route::post('password/reset', 'Auth\PasswordController@PasswordReset');

    Route::get('test_package', 'PackagePlan\PaymentController@GetAccessToken');
    Route::get('agreement_transaction', 'PackagePlan\PaymentController@getAllTransactions');

    /**
     * Returns the current organization list
     */
    Route::get('deploymentTime', 'OrganizationController@deploymentTime' );
    //Route::get('organizations', 'OrganizationController@myOrganizations')->middleware('validate.token');
    Route::get('organizations', 'OrganizationController@myOrganizations')->middleware('validate.token');
    Route::get('userInfo', 'UserController@userInfo')->middleware('validate.token');

    /**
     * Routes for invite.
     */
    Route::post('invites/accept', 'InviteController@acceptInvite');
    Route::post('register/inviteduser', 'Auth\RegisterController@storeInvitedUser')->middleware('request.validation');

    /**
     * Vaildate payment status
     */
    Route::get('payment/paymentStatus', 'PackagePlan\PaymentController@getPaymentStatus');
    Route::get('payment/stripeResponse', 'PackagePlan\PaymentController@handleStripeResponse');

    /**
     * Routes for Business Type
     **/
    // Get all Business Types
    Route::get('businesstype', 'BusinessType\BusinessTypeController@index');

    Route::group(['middleware' => ['validate.token', 'validate.organization']], function () {
//    Route::group(['middleware' => ['oldAccount.check']], function () {
        /**
         * Routes for Invoice Term
         **/
        // Get invoice terms
        Route::get('invoiceterms', 'Invoice\InvoiceTermController@index');
        // Bulk update invoice terms
        Route::put('invoiceterms', 'Invoice\InvoiceTermController@update')->middleware('request.validation');

        /**
         * Route for check deployment time seeder
         **/
        Route::post('deploymentTime', 'OrganizationController@deploymentTimeLog');


        /**
         * Route for get dashboard preferences for show dashboard
         **/
        Route::get('dashboard/preferences', 'PreferenceController@getDashboardPreference');

        /**
         * Routes for Account, AccountGroup
         **/
        require base_path('routes/account.api.php');

        /**
         * Routes for Account, AccountMapping
         **/
        require base_path('routes/accountsMapping.api.php');

        /**
         * Routes for Advance Payment Refund
         **/
        require base_path('routes/advancePaymentRefund.api.php');

        /**
         * Routes for Advance Payment Records
         **/
        require base_path('routes/advancePayments.api.php');

        /**
         * Routes for Bill
         **/
        require base_path('routes/bill.api.php');

        /**
         * Routes for BillPaymentRecord
         **/
        require base_path('routes/billPaymentRecord.api.php');

        /**
         * Routes for BillPaymentReceive
         **/
        require base_path('routes/billPaymentReceive.api.php');

        /**
         * Routes for Category
         **/
        require base_path('routes/category.api.php');

        /**
         * Routes for Contact
         **/
         require base_path('routes/contact.api.php');

        /**
         * Routes for Customer
         **/
        require base_path('routes/customer.api.php');

        /**
         * Routes for Supplier
         **/
        require base_path('routes/supplier.api.php');

        /**
         * Routes for Currency
         **/
        require base_path('routes/currency.api.php');

        /**
         * Routes for Credit Note
         **/
        require base_path('routes/creditNote.api.php');

        /**
         * Routes for Credit Refund
         **/
        require base_path('routes/creditRefund.api.php');

        /**
         * Routes for Credit Utilize
         **/
        require base_path('routes/creditUtilize.api.php');

        /**
         * Routes for Estimates
         **/
        require base_path('routes/estimates.api.php');

        /**
         * Routes for Category
         **/
        require base_path('routes/expenseCategory.api.php');

        /**
         * Routes for expense
         **/
        require base_path('routes/expense.api.php');

        /**
         * Routes for Filter Preference
         **/
        require base_path('routes/filterPreferences.api.php');

        /**
         * Routes for Ims Organization Modules In Books
         **/
        require base_path('routes/imsOrganizationModulesInBooks.api.php');

        /**
         * Routes for Invite
         **/
        require base_path('routes/invite.api.php');

        /**
         * Routes for Invoice, InvoicePaymentRecord
         **/
        require base_path('routes/invoice.api.php');

        /**
         * Routes for Invoice, InvoicePaymentRecord
         **/

        require base_path('routes/invoiceTerm.api.php');

        /**
         * Routes for Item, ItemGroup, ItemAdjustment
         **/
        require base_path('routes/item.api.php');

        /**
         * Routes for item unit
         */
        require base_path('routes/itemUnit.api.php');

        /**
         * Routes for journal
         */
        require base_path('routes/journal.api.php');

        /**
         * Routes for numberPreferences
         */
        require base_path('routes/numberPreferences.api.php');

        /**
         * Routes for Organization, Organization Types
         **/
        require base_path('routes/organization.api.php');

        /**
         * Routes for Payment
         */
        require base_path('routes/payment.api.php');

        /**
         * Routes for Payment Mode, Payment Mode Types
         **/
        require base_path('routes/paymentMode.api.php');

        /**
         * Routes for Preference
         **/
        require base_path('routes/preference.api.php');

        /**
         * Routes for package
         **/
        require base_path('routes/package.api.php');
        /**
         * Routes for package
         **/
        require base_path('routes/packagePlan.api.php');

        /**
         * Routes for Purchase Order
         **/
        require base_path('routes/purchase.order.api.php');

        /**
         * Routes for Recurring Bills
         **/
        require base_path('routes/recurringBills.api.php');

        /**
         * Routes for Recurring Invoices
         **/
        require base_path('routes/recurringInvoices.api.php');

        /**
         * Routes for Receive
         **/
        require base_path('routes/receive.api.php');

        /**
         * Routes for report
         **/
        require base_path('routes/report.api.php');

        /**
         * Routes for returnReceive
         **/
        require base_path('routes/returnReceive.api.php');

        /**
         * Routes for Sales Order
         **/
        require base_path('routes/salesOrder.api.php');

        /**
         * Routes for Sales Return
         **/
        require base_path('routes/salesReturn.api.php');

        /**
         * Routes for shipment
         **/
        require base_path('routes/shipment.api.php');

        /**
         * Routes for tableSetting
         **/
        require base_path('routes/tableSetting.api.php');

        /**
         * Routes for Users
         **/
        require base_path('routes/user.api.php');

        /**
         * Routes for warehouse
         **/
        require base_path('routes/warehouse.api.php');

        /**
         * Routes for tag
         **/
        require base_path('routes/tag.api.php');

        /**
         * Routes for tax
         **/
        require base_path('routes/tax.api.php');

        /**
         * Routes for tax group
         **/
        require base_path('routes/taxgroup.api.php');

        /**
         * Routes for tax group
         **/
        require base_path('routes/modulesPermissions.api.php');

        /**
         * Routes for Role
         **/
        require base_path('routes/role.api.php');

        /**
         * Routes for oldAccountsMapping
         **/
        require base_path('routes/oldAccountsMapping.api.php');

        /**
         * Routes for trial balance
         **/
        require base_path('routes/trialBalance.api.php');

        /**
         * Routes for trial balance
         **/
        require base_path('routes/ledger.api.php');

        /**
         * Routes for dashboard
         **/
        require base_path('routes/dashboard.api.php');

        /**
         * Routes for reset password
         */
        require base_path('routes/resetPassword.api.php');

        require base_path('routes/rawItems.api.php');

        //    });
    });
});
