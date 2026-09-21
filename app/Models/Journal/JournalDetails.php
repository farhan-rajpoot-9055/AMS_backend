<?php

namespace App\Models\Journal;

use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;
use App\Models\Item\Item;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalDetails extends BaseModel
{
    use SoftDeletes, HasFactory;
    protected $table = 'journal_details';
    protected $fillable = [
        "journal_id",
        "account_id",
        "account_type",
        "module_type",
        "transaction_type",
        "subject_id",
        "item_id",
        "quantity",
        "consumed_quantity",
        "credit_note_consumed_quantity",
        "amount",
        "type",
        "sort_by",
        "tax_id",
        "tax_rate",
        "tax_amount",
        "currency_id",
        "contact_id",
        "organization_id",
        "created_by",
        "description",
        'transaction_date',
        'display_entry'
    ];

    public function journal()
    {
        return $this->hasOne('App\Models\Journal\Journal', 'id', 'journal_id');
    }

    public function account()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'account_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    public static function storeBill($other_accounts, $createdBy, $billId, $organizationId, $bill_details, $taxAccount, $account_details, $journalEntries, $journal, $data){
        $organization = Organization::where('id',$organizationId)->first();

        $i = 1;
        foreach ($data as $key=>$item){
            // storing journal details
            if(isset($item['account_id']) && $item['account_id'] != null){
                $account_id = $item['account_id'];
            }else{
                $account_id = Item::where('id', $item->item_id)->pluck('sales_account_id')->first();
            }
            $journalDetailsData = [
                'journal_id' => $journal['journal']->id,
                'account_id' => isset($account_id) ? $account_id : null,
                'module_type' => 'bills',
                'transaction_type' => 'Bill',
                'subject_id' => $billId,
                'item_id' => $item->item_id,
                'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                'amount' => isset($item['rate']) ? abs($item['rate']) : null,
                'type' => 'debit',
                'sort_by' => $i,
                'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                'currency_id' => $organization->base_currency_id,
                'contact_id' => $bill_details->vendor_id,
                'description' => isset($item['description']) ? $item['description'] : null,
                'organization_id' => $organizationId,
                'created_by' => $createdBy,
                'transaction_date' => $journal['journal']->transaction_date,
                'display_entry' => true
            ];
            $i++;
            self::create($journalDetailsData);
        }

        $j = 1;
        foreach ($data as $key=>$item){
            // storing journal details
            if(isset($item['tax_id'])){
                if(isset($taxAccount) && $taxAccount != null){
                    if(isset($item["tax_rate"])){
                        $item_amount = $item["rate"];
                        $item_tax = $item["tax_rate"];
                        $item_tax_rate = $item_amount / $item_tax;
                    }
                    foreach($taxAccount as $key=>$tax){
                        $journalDetailsDatatax = [
                            'journal_id' => $journal['journal']->id,
                            'account_id' => $tax['account_id'],
                            'module_type' => 'bills',
                            'transaction_type' => 'Bill',
                            'subject_id' => $billId,
                            'item_id' => $item->item_id,
                            'quantity' =>  0,
                            'consumed_quantity' =>  0,
                            'amount' => isset($item_tax_rate) ? abs($item_tax_rate) : null,
                            'type' => $tax['type'],
                            'sort_by' => $j,
                            'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                            'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                            'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                            'currency_id' => $organization->base_currency_id,
                            'contact_id' => $bill_details->vendor_id,
                            'description' => isset($item['description']) ? $item['description'] : null,
                            'organization_id' => $organizationId,
                            'created_by' => $createdBy,
                            'transaction_date' => $journal['journal']->transaction_date,
                        ];
                        $j++;
                        self::create($journalDetailsDatatax);
                    }
                }
            }
        }
        $k = 1;
        foreach($other_accounts as $key=>$other){
            $journalDetailsDatatax = [
                'journal_id' => $journal['journal']->id,
                'account_id' => $other['account_id'],
                'module_type' => 'bills',
                'transaction_type' => 'Bill',
                'subject_id' => $billId,
                'item_id' => null,
                'quantity' => 0,
                'consumed_quantity' => 0,
                'amount' => isset($other['amount']) ? abs($other['amount']) : null,
                'type' => $other['type'],
                'sort_by' => $k,
                'tax_id' => null,
                'tax_rate' => null,
                'tax_amount' => null,
                'currency_id' => $organization->base_currency_id,
                'contact_id' => $bill_details->vendor_id,
                'description' => null,
                'organization_id' => $organizationId,
                'created_by' => $createdBy,
                'transaction_date' => $journal['journal']->transaction_date,
            ];
            $k++;
            self::create($journalDetailsDatatax);
        }

    }

    public static function store($data, $moduleType, $subjectId){
        $organization = Organization::where('id',$data['organization_id'])->first();
        $currencyId = $organization->base_currency_id;
        $i=1;
        $journalEntry = [];
        foreach ($data['accounts'] as $key=>$account){
            $payload = [
                'journal_id' => isset($data['journal_id']) ? $data['journal_id'] : null,
                'account_id' => $account['account_id'],
                'account_type' => isset($account['account_type']) ? $account['account_type'] : null,
                'subject_id' => isset($subjectId) ? $subjectId : null,
                'item_id' => isset($data['item_id']) ? $data['item_id'] : null,
                'module_type' => isset($moduleType) ? $moduleType : null,
                'transaction_type' => isset($data['transaction_type']) ? $data['transaction_type'] : null,
                'quantity' => 0,
                'consumed_quantity' => 0,
                'amount' => isset($account['amount']) ? abs($account['amount']) : null,
                'type' => $account['type'],
                'sort_by' => $i,
                'tax_id' => null,
                'tax_rate' => null,
                'tax_amount' => null,
                'currency_id' => isset($data['currency_id']) ? $data['currency_id'] : $currencyId,
                'contact_id' => isset($data['contact_id']) ? $data['contact_id'] : null,
                'description' => isset($data['description']) ? $data['description'] : null,
                'organization_id' => isset($data['organization_id']) ? $data['organization_id'] : request()->_current_user->current_organization_id,
                'created_by' => isset($data['created_by']) ? $data['created_by'] : request()->get('_current_user')->id,
                'transaction_date' => $data['transaction_date'],
            ];
            $journalEntry[] = JournalDetails::create($payload);
            $i++;
        }
        if($journalEntry){
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }
    public static function storeCN($itemAccountForJournalDetails, $taxAccount, $itemDisAccount,$receiveAccount, $createdBy, $CNId, $organizationId, $journal, $CN_items,$customerId){
        $organization = Organization::where('id',$organizationId)->first();
        
        $i = 1;
        foreach ($CN_items as $key=>$item){
            $item_amount = $item['rate'] * $item['quantity'];
            // storing journal details
            $product = Item::where('id', $item->item_id)->first();
            foreach ($itemAccountForJournalDetails as $itemAccount){
                $journalDetailsData = [
                    'journal_id' => $journal['journal']->id,
                    'account_id' => $itemAccount['account_id'],
                    'account_type' => isset($itemAccount['account_type']) ? $itemAccount['account_type'] : null,
                    'module_type' => 'credit-notes',
                    'transaction_type' => 'Credit Notes',
                    'subject_id' => $CNId,
                    'item_id' => $itemAccount['item_id'],
                    'quantity' => isset($item['quantity_processed']) ? $item['quantity_processed'] : 0,
                    'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                    'amount' => abs($itemAccount['amount']),
                    'type' => $itemAccount['type'],
                    'sort_by' => $i,
                    'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                    'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                    'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                    'currency_id' => $organization->base_currency_id,
                    'contact_id' => $customerId,
                    'description' => isset($item['description']) ? $item['description'] : null,
                    'organization_id' => $organizationId,
                    'created_by' => $createdBy,
                    'transaction_date' => $journal['journal']->transaction_date,
                ];
                self::create($journalDetailsData);
                $i++;
            }

            if(isset($receiveAccount) && $receiveAccount != null){
                foreach($receiveAccount as $recAccount){
                    $journalDetailsDataReceive = [
                        'journal_id' => $journal['journal']->id,
                        'account_id' => $recAccount['account_id'],
                        'account_type' => isset($recAccount['account_type']) ?$recAccount['account_type'] : null,
                        'module_type' => 'credit-notes',
                        'transaction_type' => 'Credit Notes',
                        'subject_id' => $CNId,
                        'item_id' => $item->item_id,
                        'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                        'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                        'amount' =>isset($recAccount['amount']) ? abs($recAccount['amount']) : null,
                        'type' => $recAccount['type'],
                        'sort_by' => $i,
                        'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                        'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                        'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                        'currency_id' => $organization->base_currency_id,
                        'contact_id' => $customerId,
                        'description' => isset($item['description']) ? $item['description'] : null,
                        'organization_id' => $organizationId,
                        'created_by' => $createdBy,
                        'transaction_date' => $journal['journal']->transaction_date,
                    ];
                    $i++;
                    self::create($journalDetailsDataReceive);
                }
            }

            if(isset($taxAccount) && $taxAccount != null){
                foreach($taxAccount as $tax){
                    $journalDetailsDatatax = [
                        'journal_id' => $journal['journal']->id,
                        'account_id' => $tax['account_id'],
                        'account_type' => isset($tax['account_type']) ?$tax['account_type'] : null,
                        'module_type' => 'credit-notes',
                        'transaction_type' => 'Credit Notes',
                        'subject_id' => $CNId,
                        'item_id' => $item->item_id,
                        'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                        'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                        'amount' =>isset($tax['amount']) ? abs($tax['amount']) : null,
                        'type' => $tax['type'],
                        'sort_by' => $i,
                        'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                        'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                        'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                        'currency_id' => $organization->base_currency_id,
                        'contact_id' => $customerId,
                        'description' => isset($item['description']) ? $item['description'] : null,
                        'organization_id' => $organizationId,
                        'created_by' => $createdBy,
                        'transaction_date' => $journal['journal']->transaction_date,
                    ];
                    $i++;
                    self::create($journalDetailsDatatax);
                }
            }

            if(isset($itemDisAccount) && $itemDisAccount != null) {

                foreach ($itemDisAccount as $discount) {
                    $journalDetailsDataDiscount = [
                        'journal_id' => $journal['journal']->id,
                        'account_id' => $discount['account_id'],
                        'account_type' => isset($discount['account_type']) ? $discount['account_type'] : null,
                        'module_type' => 'credit-notes',
                        'transaction_type' => 'Credit Notes',
                        'subject_id' => $CNId,
                        'item_id' => $item->item_id,
                        'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                        'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                        'amount' => isset($discount['amount']) ? abs($discount['amount']) : null,
                        'type' => $discount['type'],
                        'sort_by' => $i,
                        'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                        'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                        'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                        'currency_id' => $organization->base_currency_id,
                        'contact_id' => $customerId,
                        'description' => isset($item['description']) ? $item['description'] : null,
                        'organization_id' => $organizationId,
                        'created_by' => $createdBy,
                        'transaction_date' => $journal['journal']->transaction_date,
                    ];
                    $i++;
                    self::create($journalDetailsDataDiscount);
                }
            }

            break;
        }

    }

    public static function storeInvoice($getItemAccounts,$other_accounts, $createdBy, $invoiceId, $organizationId, $invoice_details, $taxAccount, $itemDisAccount, $account_details, $journalEntries, $journal, $data, $itemize_accounts,$customerId){
        $organization = Organization::where('id',$organizationId)->first();
        
        $i = 1;
        foreach ($data as $key=>$item){
            $item_amount = $item['rate'] * $item['quantity'];
            // storing journal details
            $product = Item::where('id', $item->item_id)->first();
            if($product->invemntory_type == 'noninventory'){
                self::JournalDetailsDataForNonInventoryItem($journal,$item,$invoiceId,$i,$invoice_details,$organizationId,$createdBy,$customerId);
                $i++;
            }else{
                foreach ($getItemAccounts as $itemAccount){
                    self::JournalDetailsDataForInventoryItem($journal,$item,$invoiceId,$i,$invoice_details,$organizationId,$createdBy,$itemAccount,$customerId);
                    $i++;
                }
            }
            break;
        }

        foreach ($data as $key=>$item){
            // storing journal details
            if(isset($item['tax_id'])){
                if(isset($taxAccount) && $taxAccount != null){
                    foreach($taxAccount as $key=>$tax){
                        $journalDetailsDatatax = [
                            'journal_id' => $journal['journal']->id,
                            'account_id' => $tax['account_id'],
                            'account_type' => isset($tax['account_type']) ?$tax['account_type'] : null,
                            'module_type' => 'invoice',
                            'transaction_type' => 'Invoice',
                            'subject_id' => $invoiceId,
                            'item_id' => $item->item_id,
                            'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                            'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                            'amount' => isset($item['tax_amount']) ? abs($item['tax_amount']) : null,
                            'type' => $tax['type'],
                            'sort_by' => $i,
                            'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                            'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                            'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                            'currency_id' => $organization->base_currency_id,
                            'contact_id' => $customerId,
                            'description' => isset($item['description']) ? $item['description'] : null,
                            'organization_id' => $organizationId,
                            'created_by' => $createdBy,
                            'transaction_date' => $journal['journal']->transaction_date,
                        ];
                        $i++;
                        self::create($journalDetailsDatatax);
                    }
                }
            }
        }

        foreach ($data as $key=>$item){
            // storing journal details

            if(isset($itemDisAccount) && $itemDisAccount != null){
                if($item->discount_item_level != 0 && $item->discount_item_level != null){
                    if ($item->discount_type && $item->discount_type == 'percent') {
                        $sum = 0;
                        $amount = ($item->discount_item_level * $item["rate"]) / 100;
                    }else{
                        $amount = $item->discount_item_level;
                    }
                    foreach($itemDisAccount as $key=>$discount){
                        $journalDetailsDataDiscount = [
                            'journal_id' => $journal['journal']->id,
                            'account_id' => $discount['account_id'],
                            'account_type' => isset($discount['account_type']) ?$discount['account_type'] : null,
                            'module_type' => 'invoice',
                            'transaction_type' => 'Invoice',
                            'subject_id' => $invoiceId,
                            'item_id' => $item->item_id,
                            'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
                            'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
                            'amount' => isset($amount) ? abs($amount) : null,
                            'type' => $discount['type'],
                            'sort_by' => $i,
                            'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
                            'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
                            'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
                            'currency_id' => $organization->base_currency_id,
                            'contact_id' => $customerId,
                            'description' => isset($item['description']) ? $item['description'] : null,
                            'organization_id' => $organizationId,
                            'created_by' => $createdBy,
                            'transaction_date' => $journal['journal']->transaction_date,
                        ];
                        $i++;
                        self::create($journalDetailsDataDiscount);
                    }
                }
            }
        }

        if(isset($other_accounts) && $other_accounts != null){

            foreach($other_accounts as $key=>$other){
                $journalDetailsDatatax = [
                    'journal_id' => $journal['journal']->id,
                    'account_id' => $other['account_id'],
                    'account_type' => isset($other['account_type']) ?$other['account_type'] : null,
                    'module_type' => 'invoice',
                    'transaction_type' => 'Invoice',
                    'subject_id' => $invoiceId,
                    'item_id' => null,
                    'quantity' => 0,
                    'consumed_quantity' => 0,
                    'amount' => isset($other['amount']) ? abs($other['amount']) : null,
                    'type' => $other['type'],
                    'sort_by' => $i,
                    'tax_id' => null,
                    'tax_rate' => null,
                    'tax_amount' => null,
                    'currency_id' => $organization->base_currency_id,
                    'contact_id' => $customerId,
                    'description' => null,
                    'organization_id' => $organizationId,
                    'created_by' => $createdBy,
                    'transaction_date' => $journal['journal']->transaction_date,
                ];
                self::create($journalDetailsDatatax);
                $i++;
            }
        }

    }

    public static function JournalDetailsDataForNonInventoryItem($journal,$item,$invoiceId,$i,$invoice_details,$organizationId,$createdBy,$customerId){
        $organization = Organization::where('id',$organizationId)->first();
        $journalDetailsData = [
            'journal_id' => $journal['journal']->id,
            'account_id' => $item->sales_account_id,
            'account_type' => isset($item->account_type) ? $item->account_type : null,
            'module_type' => 'invoice',
            'transaction_type' => 'Invoice',
            'subject_id' => $invoiceId,
            'item_id' => $item->item_id,
            'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
            'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
            'amount' => isset($item_amount) ? abs($item_amount) : 0,
            'type' => 'credit',
            'sort_by' => $i,
            'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
            'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
            'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
            'currency_id' => $organization->base_currency_id,
            'contact_id' => $customerId,
            'description' => isset($item['description']) ? $item['description'] : null,
            'organization_id' => $organizationId,
            'created_by' => $createdBy,
            'transaction_date' => $journal['journal']->transaction_date,
        ];

        self::create($journalDetailsData);
    }

    public static function JournalDetailsDataForInventoryItem($journal,$item,$invoiceId,$i,$invoice_details,$organizationId,$createdBy,$itemAccount,$customerId){
        $organization = Organization::where('id',$organizationId)->first();
        $journalDetailsData = [
            'journal_id' => $journal['journal']->id,
            'account_id' => $itemAccount['account_id'],
            'account_type' => isset($itemAccount['account_type']) ? $itemAccount['account_type'] : null,
            'module_type' => 'invoice',
            'transaction_type' => 'Invoice',
            'subject_id' => $invoiceId,
            'item_id' => $itemAccount['item_id'],
            'quantity' => isset($item['quantity']) ? $item['quantity'] : 0,
            'consumed_quantity' => isset($item['consumed_quantity']) ? $item['consumed_quantity'] : 0,
            'amount' => abs($itemAccount['amount']),
            'type' => $itemAccount['type'],
            'sort_by' => $i,
            'tax_id' => isset($item['tax_id']) ? $item['tax_id'] : null,
            'tax_rate' => isset($item['tax_rate']) ? $item['tax_rate'] : null,
            'tax_amount' => isset($item['tax_amount']) ? $item['tax_amount'] : null,
            'currency_id' => $organization->base_currency_id,
            'contact_id' => $customerId,
            'description' => isset($item['description']) ? $item['description'] : null,
            'organization_id' => $organizationId,
            'created_by' => $createdBy,
            'transaction_date' => $journal['journal']->transaction_date,
        ];
        self::create($journalDetailsData);
    }

    public static function storePaymentReceipt($data){
        $organization = Organization::where('id',$data['organization_id'])->first();
        $currencyId = $organization->base_currency_id;
        $i=0;
        $journalDetailsData = [];
        foreach ($data['accounts'] as $key=>$account){
            $journalDetailsData = [
                'journal_id' => $data['journal_id'],
                'account_id' => $account['account_id'],
                'module_type' => isset($account['module_type']) ? $account['module_type'] : null,
                'transaction_type' => isset($data['transaction_type']) ? $data['transaction_type'] : null,
                'subject_id' => $account['subject_id'],
                'item_id' => isset($data['item_id']) ? $data['item_id'] : null,
                'quantity' => isset($data['quantity']) ? $data['quantity'] : 0,
                'consumed_quantity' => isset($data['consumed_quantity']) ? $data['consumed_quantity'] : 0,
                'amount' => isset($account['amount']) ? abs($account['amount']) : 0,
                'type' => $account['type'],
                'sort_by' => $i,
                'tax_id' => isset($data['tax_id']) ? $data['tax_id'] : null,
                'tax_rate' => isset($data['tax_rate']) ? $data['tax_rate'] : null,
                'tax_amount' => isset($data['tax_amount']) ? $data['tax_amount'] : null,
                'currency_id' => isset($data['currency_id']) ? $data['currency_id'] : $currencyId,
                'contact_id' => isset($data['contact_id']) ? $data['contact_id'] : null,
                'description' => isset($data['description']) ? $data['description'] : null,
                'organization_id' => isset($data['organization_id']) ? $data['organization_id'] : request()->_current_user->current_organization_id,
                'created_by' => isset($data['created_by']) ? $data['created_by'] : request()->get('_current_user')->id,
                'transaction_date' => $data['transaction_date'],
            ];
            self::create($journalDetailsData);
            $i++;
        }
    }
}
