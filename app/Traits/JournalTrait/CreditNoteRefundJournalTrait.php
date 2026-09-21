<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\AdminAccount;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

trait CreditNoteRefundJournalTrait
{
    /**
     * check journal entry
     * @param integer $CNRFId
     * @param integer $organizationId
     * @param object $CN_details
     * @param object $CN_items
     * @param integer $customerId
     * @param integer $createdBy
     * @param string $time_zone
     *
     * @return array
     */
    function CNRFStoreJournal($customerId, $organizationId, $amount , $creditRefundId, $userId, $time_zone, $module_type, $transaction_type, $data = null)
    {
        // dd($customerId, $organizationId, $amount , $creditRefundId, $userId, $time_zone, $module_type, $transaction_type, $data);
            $DebitCreditAccountsCreditRefund = $this->getCreditRefundDebitCreditAccount($amount, $organizationId, $module_type, $creditRefundId);
            $DebitCreditAccountsCreditNoteRefundForJournalDetails = $this->getCreditNoteRefundDebitCreditAccountForJournalDetails($amount, $organizationId, $data['credit_note_id'], $module_type);
            $accountDetails = $DebitCreditAccountsCreditRefund;
            $journalDetails = $DebitCreditAccountsCreditNoteRefundForJournalDetails;
        // dd($accountDetails, $journalDetails);
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $creditRefundId,
            'contact_id' => $customerId,
            'module_type' => $module_type,
            'transaction_type' => $transaction_type,
            'organization_id' => $organizationId,
            'created_by' => $userId,
            'time_zone' => $time_zone,
            'added_by' => 'system'
        ];
        $journal = Journal::store($journalData);
        if($journal){
            // storing journal entries
            $journalId = $journal['journal']->id;
            $journalEntryData = [
                'accounts' => $accountDetails,
                'contact_id' => $customerId,
                'module_type' => $module_type,
                'transaction_type' => $transaction_type,
                'journal_id' => $journalId,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetailsData = [
                'accounts' => $journalDetails,
                'module_type' => $module_type,
                'transaction_type' => $transaction_type,
                'contact_id' => $customerId,
                'journal_id' => $journalId,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $journalDetails = JournalDetails::storePaymentReceipt($journalDetailsData);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

    function getCreditRefundDebitCreditAccount($amount,$organizationId, $module_type, $creditNotetId){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[7]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['subject_id'] = $creditNotetId;
            $creditAccount[$credit->id]['module_type'] = $module_type;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['subject_id'] = $creditNotetId;
            $debitAccount[$debit->id]['module_type'] = $module_type;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getCreditNoteRefundDebitCreditAccountForJournalDetails($amount,$organizationId, $creditNotetId, $module_type){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[7]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['subject_id'] = $creditNotetId;
            $creditAccount[$credit->id]['module_type'] = $module_type;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['subject_id'] = $creditNotetId;
            $debitAccount[$debit->id]['module_type'] = $module_type;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function findInvPaymentsJournalAccounts($organizationId,$slug)
    {
        $mappingTypes = TypeForAccountMapping::where('slug', $slug)->first();
        if($mappingTypes){
            $organizationAccountPivot = OrganizationAccountsMappingPivot::where('mapping_account_id', $mappingTypes->id)
            ->where('organization_id', $organizationId)->first();
        if ($organizationAccountPivot) {
            $account = Account::where('is_active', 1)->where('organization_id', $organizationId)->where('id', $organizationAccountPivot->account_id)->first();
            return $account;
        } else {
            $accounts = Account::where('is_active', 1)->where('organization_id', $organizationId);
            if ($mappingTypes->drop_building_category_id) {
                $accounts = $accounts->where('account_category_id', $mappingTypes->drop_building_category_id);
            }
            if ($mappingTypes->drop_building_type_id) {
                $accounts = $accounts->where('account_type_id', $mappingTypes->drop_building_type_id);
            }
            if ($mappingTypes->drop_building_subtype_id) {
                $accounts = $accounts->where('account_subtype_id', $mappingTypes->drop_building_subtype_id);
            }
            $account = $accounts->first();
            return $account;
        }
    }else{
        $account = Account::where('is_active', 1)->where(['organization_id' => $organizationId, 'title' => $slug])->first();
        if($account){
            return $account;
        }else{
            $adminAccount = AdminAccount::where('is_active', 1)->where(['account_title' => $slug])->first();
            if($adminAccount){
              $newAccount = $this->createAccount($adminAccount, $organizationId, $slug);
            }else{
            $newAdminAccount = $this->createAdminAccount();
            $newAccount = $this->createAccount($newAdminAccount, $organizationId, $slug);    
            if($newAccount){
                return $newAccount;
            }    
        
            }    
        }
    }
}

function createAccount($adminAccount, $organizationId, $slug){
    if($adminAccount){
        DB::beginTransaction();
        $createAccount = Account::create([
            'title' => $adminAccount->account_title,
            'opening_balance' => isset($adminAccount->opening_balance) ? $adminAccount->opening_balance : 0,
            'current_balance' => isset($adminAccount->current_balance) ? $adminAccount->current_balance : 0,
            'currency' => request()->get('_current_organization')->base_currency_id,
            'is_active' => $adminAccount->is_active,
            'admin_account_id' => $adminAccount->id,
            'account_category_id' => isset($adminAccount->account_category_id) ? $adminAccount->account_category_id : null,
            'account_type_id' => isset($adminAccount->account_type_id) ? $adminAccount->account_type_id : null,
            'account_subtype_id' => isset($adminAccount->account_subtype_id) ? $adminAccount->account_subtype_id : null,
            'account_no' => isset($adminAccount->account_no) ? $adminAccount->account_no : null,
            'description' => isset($adminAccount->description) ? $adminAccount->description : null,
            'bank_account_no' => isset($adminAccount->bank_account_no) ? $adminAccount->bank_account_no : null,
            'is_sub_account' => $adminAccount->is_sub_account,
            //'parent_account_id' => $parendAccountIdForAccounts,
            'tax_id' => null, // add organization_taxes if there any or it will be nullable
            'original_cost' => isset($adminAccount->original_cost) ? $adminAccount->original_cost : 0,
            'original_cost_date' => date('Y-m-d H:i:s'),
            'account_opening_date' => date('Y-m-d H:i:s'),
            'is_default' => isset($adminAccount->is_default) ? $adminAccount->is_default : 0,
            'can_rename' => isset($adminAccount->can_rename) ? $adminAccount->can_rename : 0,
            'can_change_type_subtype' => isset($adminAccount->can_change_type_subtype) ? $adminAccount->can_change_type_subtype : 0,
            'can_create_another_account' => isset($adminAccount->can_create_another_account) ? $adminAccount->can_create_another_account : 0,
            'can_be_deactivated' =>  isset($adminAccount->can_be_deactivated) ? $adminAccount->can_be_deactivated : 0,
            'is_depreciation_asset' => isset($adminAccount->is_depreciation_asset) ? $adminAccount->is_depreciation_asset : 0,
            'depreciation_amount' => isset($adminAccount->depreciation_amount) ? $adminAccount->depreciation_amount : 0,
            'depreciation_date' => date('Y-m-d H:i:s'),
            'balance' =>  isset($adminAccount->balance) ? $adminAccount->balance : 0,
            'balance_date' =>  date('Y-m-d H:i:s'),
            'account_date' => date('Y-m-d H:i:s'),
            'account_level' => $adminAccount->account_level,
            'organization_id' => request()->get('_current_organization')->id,
            'created_by' => request()->get('_current_organization')->owner_id,
            'deletable' => (isset($adminAccount->is_default) && $adminAccount->is_default == 1) ? 0 : 1,
            'platform_type' => config('app.platform_type'),
]);
DB::commit();
$newAccount = Account::where('is_active', 1)->where(['organization_id' => $organizationId, 'title' => $slug])->first();
if($newAccount){
    return $newAccount;
}
    }
}

function createAdminAccount(){
    $accounts = [
        'Liabilities' => [
            'Other Current Liabilities' => [
                'Other Current Liabilities' => [
                    ['name' => 'Sales Returns payable', 'is_default' => 1, 'rename' => 0],
                ],
            ],
        ],
    ];
    //if account title, account category name or account type name will be change in seeder, then we need to do same changes in above array accordingly
    $i = 0;
        foreach($accounts as $cat => $categories){
            $accountCategory = AccountCategory::where('name',$cat)->first();
            if($accountCategory) {
                foreach ($categories as $ty => $types) {
                    $accountType = AccountType::where('name', $ty)->first();
                    if ($accountType) {
                        foreach ($types as $sbty => $subTypes) {
                            $subType = AccountSubType::where('name', $sbty)->first();
                            if ($subType) {
                                foreach ($subTypes as $ac => $account) {
                                    $i++;
                                    $accountFound = AdminAccount::where(['account_category_id' => $accountCategory->id, 'account_type_id' => $accountType->id,
                                        'account_subtype_id' => $subType->id, 'account_title' => $account['name']])->first();
                                    if($accountFound){
                                    }else{
                                    $newAdminAccount = AdminAccount::create([
                                            'account_category_id' => $accountCategory->id,
                                            'account_type_id' => $accountType->id,
                                            'account_subtype_id' => $subType->id,
                                            'account_title' => $account['name'],
                                            'description' => isset($account['description']) ? $account['description'] : null,
                                            'is_default' => isset($account['is_default']) ? $account['is_default'] : true,
                                            'can_rename' => isset($account['rename']) ? $account['rename'] : false,
                                            'is_sub_account' => isset($account['is_sub_account']) ? $account['is_sub_account'] : false,
                                            'parent_account_id' => isset($account['parent_account_id']) ? $account['parent_account_id'] : null,
                                            'common_account' => isset($account['common_account']) ? $account['common_account'] : true,
                                            'account_level' => isset($account['account_level']) ? $account['account_level'] : 1,
                                            'is_active' => true,
                                            'created_by' => 1,
                                            'is_deleteable' => 0,
                                        ]);
                                        return $newAdminAccount;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
}

function getInvCreditPaymentsDebitCreditAccount($amount,$organizationId){
    $creditAccount = [];
    $debitAccount = [];
    // Credit in Account receivable account and Credit in opening balance equity
    $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
    if($credit){
        $creditAccount[$credit->id]['account_id'] = $credit->id;
        $creditAccount[$credit->id]['title'] = $credit->title;
        $creditAccount[$credit->id]['amount'] = $amount;
        $creditAccount[$credit->id]['type'] = 'debit';
    }
    // Debit in payments received account and Debit in opening balance equity
    $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
    if($debit){
        $debitAccount[$debit->id]['account_id'] = $debit->id;
        $debitAccount[$debit->id]['title'] = $debit->title;
        $debitAccount[$debit->id]['amount'] = $amount;
        $debitAccount[$debit->id]['type'] = 'credit';
    }
    $account_details = array_merge($debitAccount,$creditAccount);
    return $account_details;
}

function getInvCreditPaymentsDebitCreditAccountReverseType($amount, $organizationId, $credits) {
    $accountDetails = [];
    foreach ($credits as $cred) {
        if(isset($cred['credit_note_id']) && $cred['credit_note_id'] != null){
            $subjectId = $cred['credit_note_id'];
        }elseif(isset($cred['advance_payment_id']) && $cred['advance_payment_id'] != null){
            $subjectId = $cred['advance_payment_id'];
        }
        if(isset($cred['used_credits']) && $cred['used_credits'] != null && $cred['used_credits'] > 0){
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if ($debit) {
            $accountDetails[] = [
                'account_id' => $debit->id,
                'title' => $debit->title,
                'amount' => $cred['used_credits'],
                'type' => 'debit',
                'subject_id' => $subjectId
            ];
        }
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
        if ($credit) {
            $accountDetails[] = [
                'account_id' => $credit->id,
                'title' => $credit->title,
                'amount' => $cred['used_credits'],
                'type' => 'credit',
                'subject_id' => $subjectId
            ];
        }
    }
}
    return $accountDetails;
}

    function InvoicePaymentsUpdateJournal($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data){
        $this->InvoicePaymentDeleteJournal($invPaymentId, $module_type, $organizationId);
        $updateJournal = $this->InvoicePaymentsStoreJournal($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data);
        return $updateJournal;
    }

    function InvoicePaymentDeleteJournal($invPaymentId,$moduleType,$organizationId){
        Journal::deleteJournal($invPaymentId,$moduleType,$organizationId);
    }
}