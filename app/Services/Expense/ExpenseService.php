<?php

namespace App\Services\Expense;

use App\Models\Contact\Contact;
use App\Models\Expense\Expense;
use App\Models\Expense\ExpenseDetails;
use App\Models\ExpenseTags;
use App\Models\Tag\TagDetails;
use App\Models\Tax;
use App\Services\Account\AccountGroupService;
use App\Services\Account\AccountService;
use App\Services\ContactService;
use App\Services\CurrencyService;
use App\Services\Tag\TagService;
use App\Services\Tax\TaxService;
use App\Services\PaymentModeService;
use App\Services\PreferenceService;
use App\Traits\JournalTrait\ExpenseJournalTrait;
use Illuminate\Support\Facades\DB;
use App\Services\ActivityLogService;
use App\Traits\SearchContactTrait;
use App\Traits\TaxCalculations;

class ExpenseService
{
    use SearchContactTrait;
    use TaxCalculations;
    use ExpenseJournalTrait;

    private $activityLogService;
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * logs the activity of invoice
     *
     * @param Expense $expense
     * @param string $type
     * @param string $description
     */
    public function logActivity(Expense $expense, $type, $description)
    {
        $title = 'Expense ' . $type;
        $subject_id = $expense->id;
        $subject = 'Expense';
        $model_name = 'Expense';
        $model_key = $expense->id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * Get all Expenses
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @return mixed
     */
    public function listExpense($view,$page,$search)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $expenseData = Expense::where('organization_id', $organizationId)->where('is_active', 1)->orderBy('id')
            ->with('expenseDetails','expenseDetails.expenseCategory','currency')
            ->whereJsonContains('platform_type', config('app.platformtype_name'));
        if($search){
            $expenseData = $expenseData->where('id', 'like', '%' .$search. '%' )
                ->orderByRaw('CASE
               WHEN id LIKE "'.$search.'%" THEN 1
               WHEN id LIKE "%'.$search.'%" THEN 2
               ELSE 3
               END');
        }else{
            $expenseData = $expenseData->orderByRaw("CAST(id AS UNSIGNED), id ASC");
        }
        if($view){
            $expenseData = $expenseData->paginate($view);
            return ['expenses' => $expenseData];
        }
        $expenseData = $expenseData->get();
        return ['expenses' => $expenseData];
    }

    /**
     * Show the form for creating a new Expense.
     *
     * @return mixed
     */
    public function getCreateData($contactId=null)
    {
        return ([
            'expense_accounts'      => with(new AccountService())->getExpenseAccount(),
            'paid_through_accounts'      => with(new AccountService())->getPaidThroughAccount(),
            'taxes'                 => with(new TaxService())->list(),
            'base_currency'         => with(new CurrencyService())->getBaseCurrencyData(),
            'payment_mode'          => with(new PaymentModeService())->list(),
            'preference'            => with(new PreferenceService())->getCustomFieldPreference('expenses'),
            'tags'                  => with(new TagService())->listTags(),
        ]);
    }

    /**
     * Create a Expense
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $expenseDetails = [];
        $expenseTags = [];
        /**
         * store Expense Data.
         */
        DB::beginTransaction();
        $expense = Expense::create([
            'date'               => dateFormatReactToPhp($data['date']),
            'vendor_id'          => isset($data['vendor_id']) ? $data['vendor_id'] : null,
            'vendor_name'        => isset($data['vendor_id']) ? with(new ContactService())->show($data['vendor_id'])['display_name'] : null,
            'total_amount'       => isset($data['total_amount']) ? $data['total_amount'] : 0,
            'ref_number'         => isset($data['ref_number']) ? $data['ref_number'] : null,
            'billable'           => isset($data['billable']) ? $data['billable'] : 0,
            'claim_reimbursement'=> isset($data['claim_reimbursement']) ? $data['claim_reimbursement'] : 1,
            'tax_inclusive'      => isset($data['tax_inclusive']) ? $data['tax_inclusive'] : 1,
            'currency_id'        => isset($data['currency_id']) ? $data['currency_id'] : request()->get('_current_organization')->base_currency_id,
            'paid_through_id'    => isset($data['paid_through_id']) ? $data['paid_through_id'] : null,
            'customer_id'        => isset($data['customer_id']) ? $data['customer_id'] : null,
            'payment_mode_id'    => isset($data['payment_mode_id']) ? $data['payment_mode_id'] : null,
            //'description'        => isset($data['description']) ? $data['description'] : null,
            'customer_name'      => isset($data['customer_id']) ? with(new ContactService())->show($data['customer_id'])['display_name'] : null,
            'itemize'            => isset($data['itemize']) ? $data['itemize'] : 0,
            'is_active'          => isset($data['is_active']) ? $data['is_active'] : 1,
            'sortorder'          => isset($data['sortorder']) ? $data['sortorder'] : 0,
            'created_by'         => request()->get('_current_user')->id,
            'approved_by'        => request()->get('_current_user')->id,
            'organization_id'    => request()->_current_user->current_organization_id,
            'paid_through_id'    => isset($data['paid_through_id']) ? $data['paid_through_id'] : null,
            'platform_type'      => config('app.platform_type'),
        ]);

        if($data['itemize'] == false){
            // store expenseDetails and expenseTags when itemize is false
            $taxByTaxId = Tax::where('id', $data['tax_id'])->first();
            if(isset($data['tax_type']) && $data['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($data['tax_id'] , 1 , $data['total_amount']);
                $temp['tax_id'] = isset($data['tax_id']) ? $data['tax_id'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
            }else{
                $temp['tax_id'] = isset($data['tax_id']) ? $data['tax_id'] : null;
                $temp['tax_rate'] = isset($data['tax_id']) ? $taxByTaxId['rate'] : null;
                $temp['tax_amount'] = isset($data['tax_id']) ? ($data['total_amount'] * $temp['tax_rate']) / 100 : null;
            }
            $expense->update([
                'expense_account_id'=> isset($data['expense_account_id']) ? $data['expense_account_id'] : null,
                'description'       => isset($data['description']) ? $data['description'] : null,
                'amount'            => isset($data['total_amount']) ? $data['total_amount'] : 0,
                'tax_id'            => isset($data['tax_id']) ? $data['tax_id'] : null,
                'tax_value'         => isset($data['tax_id']) ? $temp['tax_rate'] : null,
                'tax_type'          => isset($data['tax_type']) ? $data['tax_type'] : null,
                'tax_amount'        => isset($data['tax_id']) ? $temp['tax_amount'] : null
            ]);
            $total_amount = $expense->amount + $expense->tax_amount;
            $expense->update(['total_amount' => $total_amount]);
        }else{

            // store expenseDetails and expenseTags when itemize is true
            $expenseUniqueTaxIds = array_unique(array_filter(collect($data['expense_details'])->pluck('tax_id')->toArray()));
            $taxListGroupedByTaxId = Tax::whereIn('id', $expenseUniqueTaxIds)->get()->groupBy('id')->toArray();
            /**
             * store Expense Details Data.
             */
            foreach ($data['expense_details'] as $value) {

                if(isset($value['tax_type']) && $value['tax_type'] == 'group'){
                    $taxGroup = $this->taxGroup($value['tax_id'] , 1 , $value['amount']);
                    $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                    $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                    $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
                }else{
                    $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                    $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                    $temp['tax_amount'] = isset($value['tax_id']) ? ($value['amount'] * $temp['tax_rate']) / 100 : null;
                }
                $expenseDetail = ExpenseDetails::create([
                    'expense_id'        => $expense->id,
//                    'category_id'       => $value['category_id'],
                    'expense_account_id'=> isset($value['expense_account_id']) ? $value['expense_account_id'] : null,
                    'date'              => $expense->date,
                    'description'       => isset($value['description']) ? $value['description'] : null,
                    'amount'            => $value['amount'],
                    'tax_id'            => isset($value['tax_id']) ? $value['tax_id'] : null,
                    'tax_value'         => isset($value['tax_id']) ? $temp['tax_rate'] : null,
                    'tax_type'          => isset($value['tax_type']) ? $temp['tax_type'] : null,
                    'tax_amount'        => isset($value['tax_id']) ? $temp['tax_amount'] : null,
                    'is_active'         => isset($value['is_active']) ? $value['is_active'] : 1,
                    'sortorder'         => isset($value['sortorder']) ? $value['sortorder'] : 0,
                    'created_by'        => request()->get('_current_user')->id,
                    'approved_by'       => request()->get('_current_user')->id,
                    'organization_id'   => request()->_current_user->current_organization_id,
                    'platform_type'     => config('app.platform_type'),
                ]);

                /**
                 * store ExpenseTags Data.
                 */
                if (isset($value['expense_tags']) && $value['expense_tags'] != null) {
                    foreach ($value['expense_tags'] as $values) {
                        $tagDetails = TagDetails::where('id',$values)->with('tag')->first();
                        $expenseTags[] = ExpenseTags::create([
                            'expense_id'        => $expense->id,
                            'expense_details_id'=> $expenseDetail->id,
                            'category_id'       => $expenseDetail->category_id,
                            'tag_id'            => $tagDetails['tag']->id,
                            'tag_name'          => $tagDetails['tag']->name,
                            'tag_details_id'    => $tagDetails->id,
                            'tag_details_name'  => $tagDetails->name,
                            'is_active'         => isset($values['is_active']) ? $values['is_active'] : 1,
                            'sortorder'         => isset($values['sortorder']) ? $values['sortorder'] : 0,
                            'created_by'        => request()->get('_current_user')->id,
                            'approved_by'       => request()->get('_current_user')->id,
                            'organization_id'   => request()->_current_user->current_organization_id,
                            'platform_type'     => config('app.platform_type'),
                        ]);
                    }
                }else{
                    $expenseTags = [];
                }
                $expenseDetails[] = $expenseDetail;
                $amount = collect($expenseDetails)->sum('amount');
                $tax_amount = collect($expenseDetails)->sum('tax_amount');
                $total_amount = $amount + $tax_amount;
                $expense->update(['total_amount' => $total_amount]);
            }
        }

        $this->logActivity($expense, 'Created', 'Expense '.$expense->id.' Created');
        $this->handleJournalEntry($expense->id, request()->get('_current_user')->current_organization_id, $expense,
            $expense->customer_id, request()->get('_current_user')->id,'store',$expense->vendor_id);
        DB::commit();
        /**
         * return store Data in single array.
         */

        return [
            'expense'           =>  $expense,
            'expense_details'   =>  $expenseDetails,
            'expense_tags'      =>  $expenseTags,
        ];
    }

    /**
     * Create a BulkExpense
     *
     * @param array $data
     * @return mixed
     */
    public function storeBulkExpense($data)
    {
        $bulkExpenses = [];
        $bulkExpenseDetails = [];
        $bulkExpenseTags = [];
        /**
         * store BulkExpense Data.
         */
        $expenseUniqueTaxIds = array_unique(array_filter(collect($data['bulk_expenses'])->pluck('tax_id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $expenseUniqueTaxIds)->get()->groupBy('id')->toArray();
        foreach ($data['bulk_expenses'] as $value) {
            DB::beginTransaction();
            if(isset($value['tax_type']) && $value['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($value['tax_id'] , 1 , $value['amount']);
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
            }else{
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? ($value['total_amount'] * $temp['tax_rate']) / 100 : null;
            }
            $value['itemize'] = 0;
            $bulkExpense = Expense::create([
                'date'               => dateFormatReactToPhp($value['date']),
                'vendor_id'          => isset($value['vendor_id']) ? $value['vendor_id'] : null,
                'vendor_name'        => isset($value['vendor_id']) ? with(new ContactService())->show($value['vendor_id'])['display_name'] : null,
                'total_amount'       => $value['total_amount'],
                'ref_number'         => isset($value['ref_number']) ? $value['ref_number'] : null,
                'billable'           => isset($value['billable']) ? $value['billable'] : 0,
                'claim_reimbursement'=> isset($value['claim_reimbursement']) ? $value['claim_reimbursement'] : 1,
                'tax_inclusive'      => isset($value['tax_inclusive']) ? $value['tax_inclusive'] : 1,
                'currency_id'        => isset($value['currency_id']) ? $value['currency_id'] : request()->get('_current_organization')->base_currency_id,
                'report_id'          => isset($value['report_id']) ? $value['report_id'] : null,
                'paid_through_id'    => isset($value['paid_through_id']) ? $value['paid_through_id'] : null,
                'payment_mode_id'    => isset($value['payment_mode_id']) ? $value['payment_mode_id'] : null,
                'customer_id'        => isset($value['customer_id']) ? $value['customer_id'] : null,
                'customer_name'      => isset($value['customer_id']) ? with(new ContactService())->show($value['customer_id'])['display_name'] : null,
                'itemize'            => isset($value['itemize']) ? $value['itemize'] : 0,
                'is_active'          => isset($value['is_active']) ? $value['is_active'] : 1,
                'sortorder'          => isset($value['sortorder']) ? $value['sortorder'] : 0,
                'created_by'         => request()->get('_current_user')->id,
                'approved_by'        => request()->get('_current_user')->id,
                'organization_id'    => request()->_current_user->current_organization_id,
                'platform_type'      => config('app.platform_type'),
            ]);

            /**
             * store BulkExpense Details Data.
             */
                $bulkExpenseDetail = ExpenseDetails::create([
                    'expense_id'        => $bulkExpense->id,
//                    'category_id'       => $value['category_id'],
                    'expense_account_id'=> isset($data['expense_account_id']) ? $data['expense_account_id'] : null,
                    'date'              => $bulkExpense->date,
                    'description'       => isset($value['description']) ? $value['description'] : null,
                    'amount'            => isset($value['amount']) ? $value['amount'] : $value['total_amount'],
                    'tax_id'            => isset($value['tax_id']) ? $value['tax_id'] : null,
                    'tax_value'         => isset($value['tax_id']) ? $temp['tax_rate'] : null,
                    'tax_type'          => isset($value['tax_type']) ? $temp['tax_type'] : null,
                    'tax_amount'        => isset($value['tax_id']) ? $temp['tax_amount'] : null,
                    'is_active'         => isset($value['is_active']) ? $value['is_active'] : 1,
                    'sortorder'         => isset($value['sortorder']) ? $value['sortorder'] : 0,
                    'created_by'        => request()->get('_current_user')->id,
                    'approved_by'       => request()->get('_current_user')->id,
                    'organization_id'   => request()->_current_user->current_organization_id,
                    'platform_type'     => config('app.platform_type'),
                ]);

            if($value['itemize'] == false){
                if(isset($value['tax_type']) && $value['tax_type'] == 'group'){
                    $taxGroup = $this->taxGroup($value['tax_id'] , 1 , $value['amount']);
                    $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                    $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                    $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
                }else{
                    $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                    $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                    $temp['tax_amount'] = isset($value['tax_id']) ? ($value['total_amount'] * $temp['tax_rate']) / 100 : null;
                }
                $bulkExpenseDetail->update([
                    'expense_account_id'=> isset($value['expense_account_id']) ? $value['expense_account_id'] : null,
                    'description'       => isset($value['description']) ? $value['description'] : null,
                    'amount'            => isset($value['total_amount']) ? $value['total_amount'] : 0,
                    'tax_id'            => isset($value['tax_id']) ? $value['tax_id'] : null,
                    'tax_value'         => isset($value['tax_id']) ? $temp['tax_rate'] : null,
                    'tax_type'          => isset($value['tax_type']) ? $value['tax_type'] : null,
                    'tax_amount'        => isset($value['tax_id']) ? $temp['tax_amount'] : null
                ]);
                $total_amount = $bulkExpenseDetail->amount + $bulkExpenseDetail->tax_amount;
                $bulkExpenseDetail->update(['total_amount' => $total_amount]);
            }else{
                /**
                 * store BulkExpenseTags Data.
                 */
                if (isset($value['expense_tags']) && $value['expense_tags'] != null) {
                    foreach ($value['expense_tags'] as $expenseTags) {
                        $tagDetails = TagDetails::where('id',$expenseTags)->with('tag')->first();
                        $bulkExpenseTags[] = ExpenseTags::create([
                            'expense_id'        => $bulkExpense->id,
                            'expense_details_id'=> $bulkExpenseDetail->id,
                            'category_id'       => $bulkExpenseDetail->category_id,
                            'tag_id'            => $tagDetails['tag']->id,
                            'tag_name'          => $tagDetails['tag']->name,
                            'tag_details_id'    => $tagDetails->id,
                            'tag_details_name'  => $tagDetails->name,
                            'is_active'         => isset($expenseTags['is_active']) ? $expenseTags['is_active'] : 1,
                            'sortorder'         => isset($expenseTags['sortorder']) ? $expenseTags['sortorder'] : 0,
                            'created_by'        => request()->get('_current_user')->id,
                            'approved_by'       => request()->get('_current_user')->id,
                            'organization_id'   => request()->_current_user->current_organization_id,
                            'platform_type'     => config('app.platform_type'),
                        ]);
                    }
                }else{
                    $bulkExpenseTags = [];
                }
                $bulkExpenseDetails[] = $bulkExpenseDetail;
            }


           /* $bulkExpenses[] = $bulkExpense;
            foreach ($bulkExpenseDetails as $expenseAmount){
                $amount = $expenseAmount->amount;
                $tax_amount = $expenseAmount->tax_amount;
                $total_amount = $amount + $tax_amount;
                $bulkExpense->update(['total_amount' => $total_amount]);
            }*/
            $this->logActivity($bulkExpense, 'Created', 'Expense '.$bulkExpense->id.' Created');
            $this->handleJournalEntry($bulkExpense->id, request()->get('_current_user')->current_organization_id, $bulkExpense,
                $bulkExpense->customer_id, request()->get('_current_user')->id,'store',$bulkExpense->vendor_id);
            DB::commit();
        }

        /**
         * return bulkstore Data in single array.
         *
         * @return mixed
         */
        return [
            'bulk_expense'              => $bulkExpenses,
            'bulk_expense_details'      => $bulkExpenseDetails,
            'bulk_expense_tags'         => $bulkExpenseTags
        ];
    }

    /**
     * Get a Expense
     *
     * @param integer $expenseId
     * @return mixed
     */
    public function show($expenseId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $expense =  Expense::where('id', $expenseId)->where('organization_id', $organizationId)
            ->whereJsonContains('platform_type', config('app.platformtype_name'));
        if($expense->first()->itemize == true){
            $expense = $expense->with('currency', 'paymentMode', 'paidThorughAccount', 'expenseDetails',  'expenseDetails.expenseCategory','expenseDetails.expenseTags',
                'expenseDetails.tax','expenseDetails.expenseAccount')->first();

            if ($expense && $expense->itemize) {
                unset($expense->expense_account_id);
                unset($expense->description);
                unset($expense->amount);
                unset($expense->tax_id);
                unset($expense->tax_value);
            }
        }else{
            $expense = $expense->with('currency', 'paymentMode',  'paidThorughAccount','expenseDetails','expenseAccount')->first();
        }
        if (!$expense) {
            abort(404, 'Expense ID not found.');
        }

        return $expense;
    }

    /**
     * Get a Expense for edit
     *
     * @param integer $expenseId
     * @return mixed
     */
    public function getEditData($expenseId,$contactId=null)
    {
        return
            [
                'expense'               => $this->show($expenseId),
                'expense_accounts'      => with(new AccountService())->getExpenseAccount(),
                'paid_through_accounts'      => with(new AccountService())->getPaidThroughAccount(),
                'taxes'                 => with(new TaxService())->list(),
                'base_currency'         => with(new CurrencyService())->getBaseCurrencyData(),
                'payment_mode'          => with(new PaymentModeService())->list(),
                'preference'            => with(new PreferenceService())->getCustomFieldPreference('expenses'),
                'tags'                  => with(new TagService())->listTags(),
            ];
    }


    /**
     * Update a Expense
     *
     * @param array $data
     * @param integer $expenseId
     * @return mixed
     */
    public function update($data, $expenseId)
    {
        $expense_details = [];
        $expense_tags = [];
        $organizationId = request()->_current_user->current_organization_id;

        if (!Expense::exists($expenseId, $organizationId)) {
            abort(404, 'Expense ID not found.');
        }

        /**
         * update Expense Data.
         */
        $update = [
            'date'               => dateFormatReactToPhp($data['date']),
            'vendor_id'          => isset($data['vendor_id']) ? $data['vendor_id'] : null,
            'vendor_name'        => isset($data['vendor_id']) ? with(new ContactService())->show($data['vendor_id'])['display_name'] : null,
            'total_amount'       => $data['total_amount'],
            'ref_number'         => isset($data['ref_number']) ? $data['ref_number'] : null,
            'billable'           => isset($data['billable']) ? $data['billable'] : 0,
            'claim_reimbursement'=> isset($data['claim_reimbursement']) ? $data['claim_reimbursement'] : 1,
            'tax_inclusive'      => isset($data['tax_inclusive']) ? $data['tax_inclusive'] : 1,
            'currency_id'        => isset($data['currency_id']) ? $data['currency_id'] : request()->get('_current_organization')->base_currency_id,
            'paid_through_id'    => isset($data['paid_through_id']) ? $data['paid_through_id'] : null,
            'customer_id'        => isset($data['customer_id']) ? $data['customer_id'] : null,
            'payment_mode_id'    => isset($data['payment_mode_id']) ? $data['payment_mode_id'] : null,
            //'description'        => isset($data['description']) ? $data['description'] : null,
            'customer_name'      => isset($data['customer_id']) ? with(new ContactService())->show($data['customer_id'])['display_name'] : null,
            'itemize'            => isset($data['itemize']) ? $data['itemize'] : 0,
            'is_active'          => isset($data['is_active']) ? $data['is_active'] : 1,
            'sortorder'          => isset($data['sortorder']) ? $data['sortorder'] : 0,
            'created_by'         => request()->get('_current_user')->id,
            'approved_by'        => request()->get('_current_user')->id,
            'organization_id'    => request()->_current_user->current_organization_id,
            'platform_type'      => config('app.platform_type'),
        ];

        $expense = Expense::where('id', $expenseId)->where('organization_id', $organizationId)->first();
        $expense->update($update);
        /**
         * Delete ExpenseDetails Data.
         */
        if($expense->itemize == 1){
            $expenseDetail = ExpenseDetails::where('expense_id', $expenseId)->get();
            foreach ($expenseDetail as $deleteExpenseDetails) {
                $deleteExpenseDetails->forceDelete();
            }
        }


        /**
         * Delete ExpenseTags Data.
         */
        $expenseTag = ExpenseTags::where('expense_id', $expenseId)->get();
        if(count($expenseTag) > 0){
            foreach ($expenseTag as $expenseTags) {
                $expenseTags->delete();
            }
        }

        if($data['itemize'] == false){
            // store expenseDetails and expenseTags when itemize is false
            $taxByTaxId = Tax::where('id', $data['tax_id'])->first();
            if(isset($data['tax_type']) && $data['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($data['tax_id'] , 1 , $data['total_amount']);
                $temp['tax_id'] = isset($data['tax_id']) ? $data['tax_id'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
            }else{
                $temp['tax_id'] = isset($data['tax_id']) ? $data['tax_id'] : null;
                $temp['tax_rate'] = isset($data['tax_id']) ? $taxByTaxId['rate'] : null;
                $temp['tax_amount'] = isset($data['tax_id']) ? ($data['total_amount'] * $temp['tax_rate']) / 100 : null;
            }
            $expense->update([
                'expense_account_id'=> isset($data['expense_account_id']) ? $data['expense_account_id'] : null,
                'description'       => isset($data['description']) ? $data['description'] : null,
                'amount'            => isset($data['total_amount']) ? $data['total_amount'] : 0,
                'tax_id'            => isset($data['tax_id']) ? $data['tax_id'] : null,
                'tax_value'         => isset($data['tax_id']) ? $temp['tax_rate'] : null,
                'tax_type'          => isset($data['tax_type']) ? $data['tax_type'] : null,
                'tax_amount'        => isset($data['tax_id']) ? $temp['tax_amount'] : null
            ]);
            $total_amount = $expense->amount + $expense->tax_amount;
            $expense->update(['total_amount' => $total_amount]);
        }else{
            // store expense when itemize is true
            $expenseUniqueTaxIds = array_unique(array_filter(collect($data['expense_details'])->pluck('tax_id')->toArray()));
            $taxListGroupedByTaxId = Tax::whereIn('id', $expenseUniqueTaxIds)->get()->groupBy('id')->toArray();
            /**
             * store ExpenseDetails Data.
             */
            foreach ($data['expense_details'] as $expenseDetail) {
                if(isset($expenseDetail['tax_type']) && $expenseDetail['tax_type'] == 'group'){
                    $taxGroup = $this->taxGroup($expenseDetail['tax_id'] , 1 , $expenseDetail['amount']);
                    $temp['tax_id'] = isset($expenseDetail['tax_id']) ? $expenseDetail['tax_id'] : null;
                    $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                    $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
                }else{
                    $temp['tax_id'] = isset($expenseDetail['tax_id']) ? $expenseDetail['tax_id'] : null;
                    $temp['tax_rate'] = isset($expenseDetail['tax_id']) ? $taxListGroupedByTaxId[$expenseDetail['tax_id']][0]['rate'] : null;
                    $temp['tax_amount'] = isset($expenseDetail['tax_id']) ? ($expenseDetail['amount'] * $temp['tax_rate']) / 100 : null;
                }
                $expenseDetails = ExpenseDetails::create([
                    'expense_id'        => $expenseId,
//                    'category_id'       => $expenseDetail['category_id'],
                    'expense_account_id'=> isset($expenseDetail['expense_account_id']) ? $expenseDetail['expense_account_id'] : null,
                    'date'              => $data['date'],
                    'description'       => isset($expenseDetail['description']) ? $expenseDetail['description'] : null,
                    'amount'            => $expenseDetail['amount'],
                    'tax_id'            => isset($expenseDetail['tax_id']) ? $expenseDetail['tax_id'] : null,
                    'tax_value'         => isset($expenseDetail['tax_id']) ? $temp['tax_rate'] : null,
                    'tax_type'          => isset($expenseDetail['tax_type']) ? $expenseDetail['tax_type'] : null,
                    'tax_amount'        => isset($expenseDetail['tax_id']) ? $temp['tax_amount'] : null,
                    'is_active'         => isset($expenseDetail['is_active']) ? $expenseDetail['is_active'] : 1,
                    'sortorder'         => isset($expenseDetail['sortorder']) ? $expenseDetail['sortorder'] : 0,
                    'created_by'        => request()->get('_current_user')->id,
                    'approved_by'       => request()->get('_current_user')->id,
                    'organization_id'   => request()->_current_user->current_organization_id,
                    'platform_type'     => config('app.platform_type'),
                ]);
                /**
                 * store ExpenseTags Data.
                 */
                if (isset($expenseDetail['expense_tags']) && $expenseDetail['expense_tags'] != null) {
                    foreach ($expenseDetail['expense_tags'] as $expense_tag) {
                        $tagDetails = TagDetails::where('id',$expense_tag)->with('tag')->first();
                        $expenseTags = ExpenseTags::create([
                            'expense_id'        => $expenseId,
                            'expense_details_id'=> $expenseDetails->id,
                            'category_id'       => $expenseDetails->category_id,
                            'tag_id'            => $tagDetails['tag']->id,
                            'tag_name'          => $tagDetails['tag']->name,
                            'tag_details_id'    => $tagDetails->id,
                            'tag_details_name'  => $tagDetails->name,
                            'is_active'         => isset($expense_tag['is_active']) ? $expense_tag['is_active'] : 1,
                            'sortorder'         => isset($expense_tag['sortorder']) ? $expense_tag['sortorder'] : 0,
                            'created_by'        => request()->get('_current_user')->id,
                            'approved_by'       => request()->get('_current_user')->id,
                            'organization_id'   => request()->_current_user->current_organization_id,
                            'platform_type'     => config('app.platform_type'),
                        ]);
                        $expense_tags[] = $expenseTags;
                    }
                }else{
                    $expense_tags = [];
                }
                $expense_details[] = $expenseDetails;
                $amount = collect($expense_details)->sum('amount');
                $tax_amount = collect($expense_details)->sum('tax_amount');
                $total_amount = $amount + $tax_amount;
                $expense->update(['total_amount' => $total_amount]);
            }
        }
        $this->handleJournalEntry($expenseId, request()->get('_current_user')->current_organization_id, $expense,
            $expense->customer_id, request()->get('_current_user')->id,'update',$expense->vendor_id);
        $this->logActivity($expense, 'Updated', 'Expense '.$expenseId.' Updated');

        /**
         * return update Data in single array.
         */
        return [
            'expense'              => $expense,
            'expense_details'      => $expense_details,
            'expense_tags'         => $expense_tags,
        ];
    }

    /**
     * Delete a Expense
     *
     * @param integer $expenseId
     * @return mixed
     */
    public function destroy($expenseId)
    {
        $expense = Expense::where('id', $expenseId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$expense) {
            abort(404, "Expense not found");
        }

        DB::beginTransaction();
        $this->handleJournalEntry($expenseId,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
        $expense->delete();
        $expenseDetails = ExpenseDetails::where('expense_id', $expenseId)->get();
        $expenseDetails->each(function ($expenseDetail) {
            $expenseDetail->delete();
        });
        $expenseTags = ExpenseTags::where('expense_id', $expenseId)->get();
        $expenseTags->each(function ($expenseTag) {
            $expenseTag->delete();
        });

        $this->logActivity($expense, 'Deleted', 'Expense '.$expenseId.' Deleted');

        DB::commit();
    }

    /**
     * expense bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        foreach ($data['ids'] as $id) {
            $expense = Expense::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            DB::beginTransaction();
            $this->handleJournalEntry($id,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
            $expense->delete();
            $expenseDetails = ExpenseDetails::where('expense_id', $id)->get();
            $expenseDetails->each(function ($expenseDetail) {
                $expenseDetail->delete();
            });
            $expenseTags = ExpenseTags::where('expense_id', $id)->get();
            $expenseTags->each(function ($expenseTag) {
                $expenseTag->delete();
            });
            DB::commit();
        }
        return ['message' => 'Successfully deleted all of your selected expenses.'];
    }

    /**
     * Get Edit Expense Data.
     *
     * @param integer $expenseId
     * @return mixed
     */
    private function getEditExpenseData($expenseId)
    {
        $tag = ExpenseTags::where('expense_id', $expenseId)->get();
        $organizationId = request()->_current_user->current_organization_id;

        if (!Expense::exists($expenseId, $organizationId)) {
            abort(404, 'Expense ID not found.');
        }

        $specificExpenseData = Expense::where('id', $expenseId)->where('organization_id', $organizationId)
            ->with(['currency',
            'paymentMode'
        ]);
        if($specificExpenseData->first()->itemize == true){
            $specificExpenseData->with([ 'expenseDetails', 'expenseDetails.expenseCategory', 'expenseDetails.expenseTags',
                    'expenseDetails.tax' ]);
        }
        $specificExpenseData = $specificExpenseData->first();
//        if ($specificExpenseData->itemize == 0) {
//            $i = 0;
////            $specificExpenseData->category_id = $specificExpenseData['expenseDetails'][$i]->category_id;
////            $specificExpenseData->category_name = $specificExpenseData['expenseDetails'][$i]['expenseCategory']->name;
//            $specificExpenseData->amount        = $specificExpenseData['expenseDetails'][$i]->amount;
//            $specificExpenseData->description   = $specificExpenseData['expenseDetails'][$i]->description;
//            $specificExpenseData->tax_id        = $specificExpenseData['expenseDetails'][$i]->tax_id;
////            $specificExpenseData->expense_tags = $tag;
//            unset($specificExpenseData['expenseDetails']);
//            return $specificExpenseData;
//        }
//
//        if ($specificExpenseData->itemize == 1) {
            return $specificExpenseData;
//        }
    }

    /**
     * Get contacts for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @param string $module
     * @return mixed
     */
    public function getDropDownCustomers($module,$view,$page,$search,$contactId){
        $orgId = request()->_current_user->current_organization_id;
        $contacts = $this->getContacts($view,$search,$contactId,2,$orgId,$module);
        $contacts = Contact::getPendingInvoices($contacts, $orgId);
        return $contacts;
    }

    /**
     * Get contacts for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @param string $module
     * @return mixed
     */
    public function getDropDownVendors($module,$view,$page,$search,$contactId){
        $orgId = request()->_current_user->current_organization_id;
        $contacts = $this->getContacts($view,$search,$contactId,1,$orgId,$module);
        $contacts = Contact::getPendingInvoices($contacts, $orgId);
        return $contacts;
    }

    public function handleJournalEntry($expenseId, $organizationId, $expense, $customerId, $createdBy, $action , $vendorId)
    {
        $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
        $time_zone = request()->get('_current_organization')->time_zone;
        if ($accountsModulePermission == true) {
            if ($action == 'store') {
                if ($expense->itemize == false) {
                    $expenseJournal = $this->ExpenseStoreJournal($expenseId, $organizationId, $expense, null, $customerId, $createdBy, $action, $vendorId, $time_zone);
                    if ($expenseJournal['status'] == false) {
                        abort(422, $expenseJournal['message']);
                    }
                } else {
                    $expenseDetails = ExpenseDetails::where('expense_id', $expenseId)->get();
                    $expenseJournal = $this->ExpenseStoreJournal($expenseId, $organizationId, $expense, $expenseDetails, $customerId, $createdBy, $action, $vendorId, $time_zone);
                    if ($expenseJournal['status'] == false) {
                        abort(422, $expenseJournal['message']);
                    }
                }
            } elseif ($action == 'update') {
                if ($expense->itemize == false) {
                    $expenseJournal = $this->expenseUpdateJournal($expenseId, $organizationId, $expense, null, $customerId, $createdBy, $action, $vendorId, $time_zone);
                    if ($expenseJournal['status'] == false) {
                        abort(422, $expenseJournal['message']);
                    }
                } else {
                    $expenseDetails = ExpenseDetails::where('expense_id', $expenseId)->get();
                    $expenseJournal = $this->expenseUpdateJournal($expenseId, $organizationId, $expense, $expenseDetails, $customerId, $createdBy, $action, $vendorId, $time_zone);
                    if ($expenseJournal['status'] == false) {
                        abort(422, $expenseJournal['message']);
                    }
                }
            }elseif ($action == 'delete') {
                $this->expenseDeletejournal($expenseId, 'expense', $organizationId);
            }
        }
    }
}
