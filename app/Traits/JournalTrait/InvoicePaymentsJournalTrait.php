<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\AdminAccount;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Traits\JournalTrait\CreditNoteJournalTrait;
use App\Models\AdvancePayment\AdvancePayment;
use Illuminate\Support\Facades\DB;

trait InvoicePaymentsJournalTrait
{
    use CreditNoteJournalTrait;
    /**
     * check journal entry
     * @param integer $vendorId
     * @param integer $organizationId
     * @param integer $amount
     * @param string $invPaymentId
     * @param string $userId
     * @param string $time_zone
     * @param string $module_type
     * @param string $transaction_type
     *
     * @return array
     */
    function InvoicePaymentsStoreJournal($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data = null, $journalDataEntry = true)
    {
        // dd($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data, $journalDataEntry);
        $invDebitCreditAccounts = null;
        $invExtraDebitCreditAccounts = null;
        $paymentDebitCredit = null;
        $invDebitCreditAccountsReverseType = null;
        $invExtraDebitCreditAccountsReverseType = null;
        $paymentDebitCreditReverseType = null;
        $journalDetailsModuleType = null;
        $paymentNo = null;
        $advancePaymentId = $invPaymentId;

        if($journalDataEntry == false){
            $journalExist = Journal::where(['subject_id' => $invPaymentId, 'organization_id' => $organizationId, 'module_type' => 'payment-receipt'])->first();
            if(isset($journalExist) && $journalExist != null){
                $journalId = $journalExist->id;
                $transactionDate = $journalExist->transaction_date;
            }else{
                $journalDataEntry = true;
            }
        }
        if($module_type == 'payment-receipt' || $module_type == 'payment-receipt' && $data['advance_payment_id'] != null){
            $journalDetailsModuleType = 'invoice-payment';
            // $paymentNo = isset($data['payment_no']) ? $data['payment_no'] : null;
            // if(isset($paymentNo) && $paymentNo != null){
            //     $advancePaymentId = AdvancePayment::where(['payment_no' => $data['payment_no'], 'organization_id' => $organizationId])
            //         ->pluck('id')->first();
            // }
            $advancePaymentData = AdvancePayment::where(['id' => $advancePaymentId, 'organization_id' => $organizationId]);
            $advancePaymentDataRecord = $advancePaymentData->first();
            $advancePaymentAmount = $advancePaymentDataRecord->payment;
            $paymentInvoicesData = InvoicePaymentRecord::where(['advance_payment_id' => $advancePaymentId, 'organization_id' => $organizationId]);
            $paymentInvoices = $paymentInvoicesData->get();
            $usedAmount = $paymentInvoicesData->sum('payment_made');
            if($usedAmount > 0){
                if($usedAmount == $advancePaymentAmount){
                    $invDebitCreditAccounts = $this->getInvPaymentsDebitCreditAccount($advancePaymentAmount, $organizationId, $journalDetailsModuleType);
                    $invDebitCreditAccountsReverseType = $this->getInvPaymentsDebitCreditAccountReverseType($advancePaymentAmount, $organizationId, $paymentInvoices);
                    $accountDetails = $invDebitCreditAccounts;
                    $journalDetails = $invDebitCreditAccountsReverseType;
                }else{
                    $invExtraDebitCreditAccounts = $this->getInvExtraPaymentsDebitCreditAccount($advancePaymentAmount, $usedAmount, $organizationId, $journalDetailsModuleType);
                    $invExtraDebitCreditAccountsReverseType = $this->getInvExtraPaymentsDebitCreditAccountReverseType($advancePaymentAmount, $usedAmount, $organizationId, $paymentInvoices, $advancePaymentId);
                    $accountDetails = $invExtraDebitCreditAccounts;
                    $journalDetails = $invExtraDebitCreditAccountsReverseType;
                }
            }
            if(!isset($paymentInvoices) || $paymentInvoices == null || count($paymentInvoices) == 0){
                $paymentDebitCredit = $this->getPaymentsDebitCreditAccount($advancePaymentAmount, $organizationId, $usedAmount, $module_type);
                $paymentDebitCreditReverseType = $this->getPaymentsDebitCreditAccountReverseType($advancePaymentAmount, $organizationId, $usedAmount, $advancePaymentId, $module_type);
                $accountDetails = $paymentDebitCredit;
                $journalDetails = $paymentDebitCreditReverseType;
            }
    }
    if($module_type == 'invoice-payment-credits'){
        $InvoiceCreditPaymentDebitCredit = $this->getInvCreditPaymentsDebitCreditAccount($amount, $organizationId, $invPaymentId);
            $invCreditPaymentDebitCreditAccountsReverseType = $this->getInvCreditPaymentsDebitCreditAccountForJournalDetails($amount, $organizationId, $data['invoice_id']);
            $accountDetails = $InvoiceCreditPaymentDebitCredit;
            $journalDetails = $invCreditPaymentDebitCreditAccountsReverseType;
            // dd($accountDetails, $journalDetails);
    }

        if($module_type == 'invoice-payment'){
            $journalDetailsModuleType = 'invoice-payment';
            $invDebitCreditAccountsInvoicePayment = $this->getInvPaymentsDebitCreditAccount($amount, $organizationId, $journalDetailsModuleType);
            $invDebitCreditAccountsInvoicePaymentForJournalDetails = $this->getInvPaymentsDebitCreditAccountForJournalDetails($amount, $organizationId, $data['invoice_id'], $journalDetailsModuleType);
            $accountDetails = $invDebitCreditAccountsInvoicePayment;
            $journalDetails = $invDebitCreditAccountsInvoicePaymentForJournalDetails;
            // dd($accountDetails, $journalDetails);
        }
        if($module_type == 'payment-refund'){
            $journalDetailsModuleType = 'payment-refund';
            $DebitCreditAccountsPaymentRefund = $this->getPaymentRefundDebitCreditAccount($amount, $organizationId, $journalDetailsModuleType);
            $DebitCreditAccountsPaymentRefundForJournalDetails = $this->getPaymentRefundDebitCreditAccountForJournalDetails($amount, $organizationId, $data['advance_payment_id'], $journalDetailsModuleType);
            $accountDetails = $DebitCreditAccountsPaymentRefund;
            $journalDetails = $DebitCreditAccountsPaymentRefundForJournalDetails;
        }
//        dd($module_type,$journalDetails);
        DB::beginTransaction();
        if($journalDataEntry == true){
            // storing journal
            $journalData = [
                'subject_id' => $invPaymentId,
                'contact_id' => $vendorId,
                'module_type' => $module_type,
                'transaction_type' => $transaction_type,
                'organization_id' => $organizationId,
                'created_by' => $userId,
                'time_zone' => $time_zone,
                'added_by' => 'system'
            ];
            $journal = Journal::store($journalData);
            if($journal){
                $journalId = $journal['journal']->id;
                $transactionDate = $journal['journal']->transaction_date;
            }
        }
        if($journalId){
            // storing journal entries

            $journalEntryData = [
                'accounts' => $accountDetails,
                'contact_id' => $vendorId,
                'module_type' => $module_type,
                'transaction_type' => $transaction_type,
                'journal_id' => $journalId,
                'organization_id' => $organizationId,
                'transaction_date' => $transactionDate,
                'created_by' => $userId,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetailsData = [
                'accounts' => $journalDetails,
                'contact_id' => $vendorId,
                'journal_id' => $journalId,
                'transaction_type' => $transaction_type,
                'organization_id' => $organizationId,
                'transaction_date' => $transactionDate,
                'created_by' => $userId,
            ];
            $journalDetails = JournalDetails::storePaymentReceipt($journalDetailsData);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

    function getInvPaymentsDebitCreditAccount($amount,$organizationId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getPaymentRefundDebitCreditAccount($amount,$organizationId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getInvPaymentsDebitCreditAccountForJournalDetails($amount,$organizationId, $advancePaymentId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['subject_id'] = $advancePaymentId;
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['subject_id'] = $advancePaymentId;
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getPaymentRefundDebitCreditAccountForJournalDetails($amount,$organizationId, $advancePaymentId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['subject_id'] = $advancePaymentId;
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['subject_id'] = $advancePaymentId;
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getInvPaymentsDebitCreditAccountReverseType($amount, $organizationId, $invoices) {
        $accountDetails = [];
        foreach ($invoices as $invoice) {
            // Credit in Account receivable account and Credit in opening balance equity
            $credit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
            if ($credit) {
                $accountDetails[] = [
                    'account_id' => $credit->id,
                    'title' => $credit->title,
                    'amount' => $invoice['payment'],
                    'type' => 'credit',
                    'subject_id' => $invoice['invoice_id'],
                    'module_type' => 'invoice-payment'
                ];
            }
            // Debit in payments received account and Debit in opening balance equity
            $debit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
            if ($debit) {
                $accountDetails[] = [
                    'account_id' => $debit->id,
                    'title' => $debit->title,
                    'amount' => $invoice['payment'],
                    'type' => 'debit',
                    'subject_id' => $invoice['invoice_id'],
                    'module_type' => 'invoice-payment'
                ];
            }
        }
        return $accountDetails;
    }

    function getInvExtraPaymentsDebitCreditAccount($amount, $usedAmount, $organizationId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        $extraAmount = $amount - $usedAmount;
        // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $usedAmount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in payments received account and Debit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $extraCredit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($extraCredit){
            $extraCreditAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraCreditAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraCreditAccount[$extraCredit->id]['amount'] = $extraAmount;
            $extraCreditAccount[$extraCredit->id]['type'] = 'credit';
            $extraCreditAccount[$extraCredit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount, $extraCreditAccount);
        return $account_details;
    }

    function getInvExtraPaymentsViaCreditsAccount($accountReceivableAmount, $paymentReceivableAmount, $UnappliedAccountAmount, $organizationId){
        $creditAccount = [];
        $debitAccount = [];
        $extraCreditAccount = [];
        if($accountReceivableAmount > 0){
            // Credit in Account receivable account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $accountReceivableAmount;
            $creditAccount[$credit->id]['type'] = 'credit';
        }
    }
    if($paymentReceivableAmount > 0){
       // Debit in payments received account and Debit in opening balance equity
       $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
       if($debit){
           $debitAccount[$debit->id]['account_id'] = $debit->id;
           $debitAccount[$debit->id]['title'] = $debit->title;
           $debitAccount[$debit->id]['amount'] = $paymentReceivableAmount;
           $debitAccount[$debit->id]['type'] = 'debit';
       }
    }
    if($UnappliedAccountAmount > 0){
        // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $extraCredit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($extraCredit){
            $extraCreditAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraCreditAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraCreditAccount[$extraCredit->id]['amount'] = $UnappliedAccountAmount;
            $extraCreditAccount[$extraCredit->id]['type'] = 'credit';
        }
    }
        $account_details = array_merge($debitAccount,$creditAccount, $extraCreditAccount);
        return $account_details;
    }

    function getInvExtraPaymentsDebitCreditAccountReverseType($amount, $usedAmount, $organizationId, $invoices, $advancePaymentId){
        $creditAccount = [];
        $debitAccount = [];
        $extraAmount = $amount - $usedAmount;
        foreach ($invoices as $invoice) {
            // Credit in Account receivable account and Credit in opening balance equity
            $credit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
            if ($credit) {
                $accountDetails[] = [
                    'account_id' => $credit->id,
                    'title' => $credit->title,
                    'amount' => $invoice['payment_made'],
                    'type' => 'credit',
                    'subject_id' => $invoice['invoice_id'],
                    'module_type' => 'invoice-payment'
                ];
            }
            // Debit in payments received account and Debit in opening balance equity
            $debit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
            if ($debit) {
                $accountDetails[] = [
                    'account_id' => $debit->id,
                    'title' => $debit->title,
                    'amount' => $invoice['payment_made'],
                    'type' => 'debit',
                    'subject_id' => $invoice['invoice_id'],
                    'module_type' => 'invoice-payment'
                ];
            }
        }
        // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $extraCredit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($extraCredit){
            $extraCreditAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraCreditAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraCreditAccount[$extraCredit->id]['amount'] = $extraAmount;
            $extraCreditAccount[$extraCredit->id]['type'] = 'credit';
            $extraCreditAccount[$extraCredit->id]['subject_id'] = $advancePaymentId;
            $extraCreditAccount[$extraCredit->id]['module_type'] = 'payment-receipt';
        }
        if($extraCredit){
            $extraDebitAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraDebitAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraDebitAccount[$extraCredit->id]['amount'] = $extraAmount;
            $extraDebitAccount[$extraCredit->id]['type'] = 'debit';
            $extraDebitAccount[$extraCredit->id]['subject_id'] = $advancePaymentId;
            $extraDebitAccount[$extraCredit->id]['module_type'] = 'payment-receipt';
        }
        $account_details = array_merge($accountDetails, $extraCreditAccount, $extraDebitAccount);
        return $account_details;
    }

    function getInvExtraPaymentsDebitCreditAccountForJournalDetails($journalDetailsUpdatedInvoiceAmount, $journalEntryUpdatedUnappliedPaymentAccountAmount, $journalDetailsExistRemaining, $organizationId, $advancePaymentId, $invoiceId){
        $creditAccount = [];
        $debitAccount = [];
        $extraCreditAccount = [];
        $accountDetails = [];
        foreach ($journalDetailsExistRemaining as $invoice) {
            if($invoice['amount'] > 0){
                // Credit in Account receivable account and Credit in opening balance equity
                $credit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
                if ($credit) {
                    $accountDetails[] = [
                        'account_id' => $credit->id,
                        'title' => $credit->title,
                        'amount' => $invoice['amount'],
                        'type' => 'credit',
                        'subject_id' => $invoice['subject_id'],
                        'module_type' => $invoice['module_type']
                    ];
                }
                // Debit in payments received account and Debit in opening balance equity
                $debit = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
                if ($debit) {
                    $accountDetails[] = [
                        'account_id' => $debit->id,
                        'title' => $debit->title,
                        'amount' => $invoice['amount'],
                        'type' => 'debit',
                        'subject_id' => $invoice['subject_id'],
                        'module_type' => $invoice['module_type']
                    ];
                }
            }
        }
        if($journalDetailsUpdatedInvoiceAmount > 0){
            $creditInvoiceAccount = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
            if ($creditInvoiceAccount) {
                $accountDetails[] = [
                    'account_id' => $creditInvoiceAccount->id,
                    'title' => $creditInvoiceAccount->title,
                    'amount' => $journalDetailsUpdatedInvoiceAmount,
                    'type' => 'credit',
                    'subject_id' => $invoiceId,
                    'module_type' => 'invoice-payment'
                ];
            }
            // Debit in payments received account and Debit in opening balance equity
            $debitInvoiceAccount = $this->findInvPaymentsJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
            if ($debitInvoiceAccount) {
                $accountDetails[] = [
                    'account_id' => $debitInvoiceAccount->id,
                    'title' => $debitInvoiceAccount->title,
                    'amount' => $journalDetailsUpdatedInvoiceAmount,
                    'type' => 'debit',
                    'subject_id' => $invoiceId,
                    'module_type' => 'invoice-payment'
                ];
            }
        }
         if($journalEntryUpdatedUnappliedPaymentAccountAmount > 0){
               // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $extraCredit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($extraCredit){
            $extraCreditAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraCreditAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraCreditAccount[$extraCredit->id]['amount'] = $journalEntryUpdatedUnappliedPaymentAccountAmount;
            $extraCreditAccount[$extraCredit->id]['type'] = 'credit';
            $extraCreditAccount[$extraCredit->id]['subject_id'] = $advancePaymentId;
            $extraCreditAccount[$extraCredit->id]['module_type'] = 'payment-receipt';
        }
        if($extraCredit){
            $extraDebitAccount[$extraCredit->id]['account_id'] = $extraCredit->id;
            $extraDebitAccount[$extraCredit->id]['title'] = $extraCredit->title;
            $extraDebitAccount[$extraCredit->id]['amount'] = $journalEntryUpdatedUnappliedPaymentAccountAmount;
            $extraDebitAccount[$extraCredit->id]['type'] = 'debit';
            $extraDebitAccount[$extraCredit->id]['subject_id'] = $advancePaymentId;
            $extraDebitAccount[$extraCredit->id]['module_type'] = 'payment-receipt';
        }
    }
        $account_details = array_merge($accountDetails, $extraCreditAccount, $extraDebitAccount);
        return $account_details;
    }

    function getPaymentsDebitCreditAccount($amount,$organizationId, $usedAmount, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        $extraAmount = $amount - $usedAmount;
        // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        // Debit in Account receivable account and Credit in opening balance equity
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getPaymentsDebitCreditAccountReverseType($amount,$organizationId, $usedAmount, $advancePaymentId, $moduleType){
        $creditAccount = [];
        $debitAccount = [];
        $accountDetails = [];
        $extraAmount = $amount - $usedAmount;
        // Credit in Unapplied Cash Payment Income account and Credit in opening balance equity
        $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $extraAmount;
            $creditAccount[$credit->id]['type'] = 'credit';
            $creditAccount[$credit->id]['subject_id'] = $advancePaymentId;
            $creditAccount[$credit->id]['module_type'] = $moduleType;
        }
        $creditExtra = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        if($creditExtra){
            $extraDebitAccount[$creditExtra->id]['account_id'] = $creditExtra->id;
            $extraDebitAccount[$creditExtra->id]['title'] = $creditExtra->title;
            $extraDebitAccount[$creditExtra->id]['amount'] = $extraAmount;
            $extraDebitAccount[$creditExtra->id]['type'] = 'debit';
            $extraDebitAccount[$creditExtra->id]['subject_id'] = $advancePaymentId;
            $extraDebitAccount[$creditExtra->id]['module_type'] = $moduleType;
        }
        $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
            $debitAccount[$debit->id]['subject_id'] = $advancePaymentId;
            $debitAccount[$debit->id]['module_type'] = $moduleType;
        }
        $debitCredit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[1]);
        if($debitCredit){
            $debitCreditAccount[$debitCredit->id]['account_id'] = $debitCredit->id;
            $debitCreditAccount[$debitCredit->id]['title'] = $debitCredit->title;
            $debitCreditAccount[$debitCredit->id]['amount'] = $amount;
            $debitCreditAccount[$debitCredit->id]['type'] = 'credit';
            $debitCreditAccount[$debitCredit->id]['subject_id'] = $advancePaymentId;
            $debitCreditAccount[$debitCredit->id]['module_type'] = $moduleType;
        }
        $account_details = array_merge($debitCreditAccount, $debitAccount, $creditAccount, $extraDebitAccount);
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
            'Income' => [
                'Income' => [
                    'Unapplied Cash Payment Income' => [
                        ['name' => 'Unapplied Cash Payment Income', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
            ],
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

    function getInvCreditPaymentsDebitCreditAccount($amount, $organizationId, $subjectId){
        $creditAccount = [];
        $debitAccount = [];
        $debit = null;
        $credit = null;
        $finalAmount = 0;
//        dd($advancePaymentAmount, $creditPaymentAmount, $creditAppliedInvoicePaymentAmount);
        // Credit in Account receivable account and Credit in opening balance equity
        if($amount > 0 ){
            $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = $amount;
                $creditAccount[$credit->id]['type'] = 'credit';
                $creditAccount[$credit->id]['subject_id'] = $subjectId;
                $creditAccount[$credit->id]['module_type'] = 'invoice-payment-credits';
            }
        }


        // Debit in payments received account and Debit in opening balance equity
        if($amount > 0 ){
            $debit =  $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[3]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = $amount;
                $debitAccount[$debit->id]['type'] = 'debit';
                $debitAccount[$debit->id]['subject_id'] = $subjectId;
                $debitAccount[$debit->id]['module_type'] = 'invoice-payment-credits';
            }
        }
        // if($creditAppliedInvoicePaymentAmount > 0 ){
        //     $debit =  $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[3]);
        //     if($debit){
        //     $debitAccount[$debit->id]['account_id'] = $debit->id;
        //     $debitAccount[$debit->id]['title'] = $debit->title;
        //     $debitAccount[$debit->id]['amount'] = $creditAppliedInvoicePaymentAmount;
        //     $debitAccount[$debit->id]['type'] = 'debit';
        // }
        // }
        // if($advancePaymentAmount > 0){
        //     $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        //     if($debit){
        //         $debitAccount[$debit->id]['account_id'] = $debit->id;
        //         $debitAccount[$debit->id]['title'] = $debit->title;
        //         $debitAccount[$debit->id]['amount'] = $advancePaymentAmount;
        //         $debitAccount[$debit->id]['type'] = 'debit';
        //     }
        // }

        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function getInvCreditPaymentsDebitCreditAccountForJournalDetails($amount, $organizationId, $subjectId) {
        $creditAccount = [];
        $debitAccount = [];
        $debit = null;
        $credit = null;
    //    dd($advancePaymentAmount, $creditPaymentAmount, $creditAppliedInvoicePaymentAmount);
        // Credit in Account receivable account and Credit in opening balance equity
        if($amount > 0 ){
            $credit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[0]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = $amount;
                $creditAccount[$credit->id]['type'] = 'credit';
                $creditAccount[$credit->id]['subject_id'] = $subjectId;
                $creditAccount[$credit->id]['module_type'] = 'invoice-payment-credits';
            }
        }


        // Debit in payments received account and Debit in opening balance equity
        if($amount > 0 ){
            $debit =  $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[3]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = $amount;
                $debitAccount[$debit->id]['type'] = 'debit';
                $debitAccount[$debit->id]['subject_id'] = $subjectId;
                $debitAccount[$debit->id]['module_type'] = 'invoice-payment-credits';
            }
        }
        // if($creditAppliedInvoicePaymentAmount > 0 ){
        //     $debit =  $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[3]);
        //     if($debit){
        //     $debitAccount[$debit->id]['account_id'] = $debit->id;
        //     $debitAccount[$debit->id]['title'] = $debit->title;
        //     $debitAccount[$debit->id]['amount'] = $creditAppliedInvoicePaymentAmount;
        //     $debitAccount[$debit->id]['type'] = 'debit';
        //     $debitAccount[$debit->id]['subject_id'] = $subjectId;
        //     $debitAccount[$debit->id]['module_type'] = 'invoice-payment-credits';
        // }
        // }
        // if($advancePaymentAmount > 0){
        //     $debit = $this->findInvPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvPayments')[2]);
        //     if($debit){
        //         $debitAccount[$debit->id]['account_id'] = $debit->id;
        //         $debitAccount[$debit->id]['title'] = $debit->title;
        //         $debitAccount[$debit->id]['amount'] = $advancePaymentAmount;
        //         $debitAccount[$debit->id]['type'] = 'debit';
        //         $debitAccount[$debit->id]['subject_id'] = $subjectId;
        //         $debitAccount[$debit->id]['module_type'] = 'invoice-payment-credits';
        //     }
        // }

        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function InvoicePaymentsUpdateJournal($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data, $journalDataEntry){
        $this->InvoicePaymentDeleteJournal($invPaymentId, $module_type, $organizationId, $journalDataEntry);
        $updateJournal = $this->InvoicePaymentsStoreJournal($vendorId, $organizationId, $amount , $invPaymentId, $userId, $time_zone, $module_type, $transaction_type, $data, $journalDataEntry);
        return $updateJournal;
    }

    function InvoicePaymentDeleteJournal($invPaymentId,$moduleType,$organizationId, $journalDataEntry = true){
        Journal::deleteJournal($invPaymentId,$moduleType,$organizationId, $journalDataEntry);
    }
}
