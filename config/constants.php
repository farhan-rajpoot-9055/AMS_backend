<?php
/**
 * Created by PhpStorm.
 * User: SB
 * Date: 6/6/2023
 * Time: 2:39 PM
 */

return [
    // one time payment slugs or discount or coupon slugs
    'oneTimePaymentSlugs' => [
        'basic-package-three-months',
        'standard-package-three-months',
        'professional-package-three-months',
        'one-day'
    ],
    // slugs after one time payment expires or coupon expires
    'scheduledSlugs' =>[
        'basic-package-three-months'        => 'basic-package-monthly',
        'standard-package-three-months'     => 'standard-package-monthly',
        'professional-package-three-months' => 'professional-package-monthly',
        'one-day'                           => 'one-day-recurring',

    ],
    // paid packages slugs
    'paidPaymentSlugs' => [
        'basic-package-monthly',
        'standard-package-monthly',
        'professional-package-monthly',
        'basic-package-yearly',
        'standard-package-yearly',
        'professional-package-yearly',
        'basic-package-three-months',
        'standard-package-three-months',
        'professional-package-three-months'
    ],

    // types for mapping account slugs
    'typesOfMappingAccountSlugsForContacts' => [
        'opening-balance-equity-account',
        'accounts-receivable',
        'accounts-payable'
    ],
    'typesOfMappingAccountSlugsForBills' => [
        'accounts-payable',
        'purchase-adjustment',
        'purchase-discount',
        'purchase-tax'
    ],
    'typesOfMappingAccountSlugsForBillPayments' => [
        'accounts-payable',
        'bill-payments-account'
    ],
    'typesOfMappingAccountSlugsForInvPayments' => [
        'accounts-receivable',
        'payments-received-account',
        'Unapplied Cash Payment Income',
        'Sales Returns payable'
    ],
    'typesOfMappingAccountSlugsForAccounts' => [
        'opening-balance-equity-account',
    ],
    'typesOfMappingAccountSlugsForInvoice' => [
        'accounts-receivable',
        'sales-adjustment',
        'sales-discount',
        'sales-tax',
        'sales-shipping',
    ],
    'typesOfMappingAccountSlugsForCN' => [
        'accounts-receivable',
        'sales-adjustment',
        'sales-discount',
        'sales-tax',
        'sales-shipping',
        'Other Ordinary Income',
        'Sales Returns payable',
        'payments-received-account',
    ],
    'typesOfMappingAccountSlugsForItems' => [
        'opening-balance-equity-account'
    ],
    'typesOfMappingAccountSlugsForTitleAccounts' => [
        'Unapplied Cash Payment Income',
        'Sales Returns payable',
        'Other Ordinary Income',
    ],
    'AccountsNotForOldAccountMapping' => [
        'Sales shipping',
        'Accounts Receivable (A/R)',
        'Accounts Payable (A/P)',
        'Opening Balance Equity account',
        'Sales Tax',
        'Purchase Tax',
        'Discount account',
        'Rounding & adjustment',
        'Rounding & adjustment',
        'Discount account',
        'Bill Payments account',
        'Payments Received account'
    ],
    'typesOfMappingAccountSlugsForExpense' => [
        'paid-through-accounts',
        'expense-tax-accounts',
        'expense-account'
    ],
    'ACTION_COLUMN_WIDTH' => env('ACTION_COLUMN_WIDTH', '0px'),
    'SELECTION_COLUMN_WIDTH' => env('SELECTION_COLUMN_WIDTH', '50px'),
    'DEFAULT_COLUMN_WIDTH' => env('DEFAULT_COLUMN_WIDTH', 60),
    'MAXIMUM_ESTIMATE_AGE' => env('MAXIMUM_ESTIMATE_AGE', '1 WEEK'),
    'ESTIMATE_EXPIRY_AGE' => env('ESTIMATE_EXPIRY_AGE', '1 WEEK'),
    'DEFAULT_COLUMNS_ARRAY' => ['name','display_name','customer_name', 'vendor_name'],
    'CSV_CHUNK_RECORDS_LIMIT' => env('CSV_CHUNK_RECORDS_LIMIT', 100),
    'DEFAULT_LOGO_PDF' => env('DEFAULT_LOGO_PDF', 'media/default_pdf_logo.png'),
    // default true when books is merged with IMS, if books is stand alone project, then this variable will be false
    'MODULE_PERMISSION' => env('MODULE_PERMISSION', true),
    'LIMIT_ACCOUNT_LEVEL' => env('LIMIT_ACCOUNT_LEVEL', 5),
    'CRON_EMAILS' => env('CRON_EMAILS', 'munaim.spc.mateeb@gmail.com,basit.seebiz@gmail.com'),
    'DEPLOYMENT_TIME_LOG_EMAILS' => env('DEPLOYMENT_TIME_LOG_EMAILS', 'hookahg@gmail.com,globalimportsllc@yahoo.com'),
    'LOCK_TABLE_WIDTH_FOR_COLUMNS_LOCK' => env('LOCK_TABLE_WIDTH_FOR_COLUMNS_LOCK', 70),
    // set this value true until new accounts are not implemented
    'SHOW_OLD_ACCOUNTS' => env('SHOW_OLD_ACCOUNTS', true),
    'TOTAL_ATTACHMENTS_LIMIT' => env('TOTAL_ATTACHMENTS_LIMIT', 10),
    'AWS_S3_BUCKET_URL' => env('AWS_S3_BUCKET_URL','https://s3.us-west-2.amazonaws.com/bms.development/'),
    'AWS_S3_URL_IMS' => env('AWS_S3_URL_IMS','https://s3-us-west-2.amazonaws.com/ims-development/'),
    'IMS_DATA_EDIT' => env('IMS_DATA_EDIT',true),
    'JournalEntryItemsCount' => env('JournalEntryItemsCount',30),
    'AUTO_LOGOUT_USER_EMAIL_EXCEPTIONS' => env('AUTO_LOGOUT_USER_EMAIL_EXCEPTIONS', 'hookahg@gmail.com,hookahg7@gmail.com,munaim.spc@pk.see.biz,basit.dev+99@pk.see.biz'),
    'JSONBOOKS' => env('JSONBOOKS','["books"]'),
    'BOOKS' => env('BOOKS','books'),
    'EDIT_ITEM_UNIT_TAX_USER_EMAIL' => 'munaim.spc@pk.see.biz,basit.dev+99@pk.see.biz,vaporworld1313@gmail.com,atoznovelities@gmail.com,basit.dev+09@pk.see.biz',
    'EDIT_ITEM_UNIT_TAX_USER_ORG_ID' => '211,625,1618,382,316',
    // false = store all uploads (images/attachments/logo/etc.) on local disk instead of S3.
    // Default true preserves existing behavior for any environment that doesn't set this.
    'UPLOAD_TO_CLOUD' => env('UPLOAD_TO_CLOUD', true),
];
