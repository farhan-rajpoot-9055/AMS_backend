<?php

namespace App\Models\Journal;

use App\Models\Currency\Currency;
use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class JournalEntries extends BaseModel
{

    use SoftDeletes, HasFactory;

    protected $table = 'journal_entries';
    protected $fillable = [
        'type',
        'account_id',
        'tax_id',
        'tax_rate',
        'tax_amount',
        'currency_id',
        'sort_by',
        'amount',
        'journal_id',
        'module_type',
        'transaction_type',
        'description',
        'contact_id',
        'item_id',
        'organization_id',
        'created_by',
        'transaction_date',
        'display_entry'
    ];

    public static function store($data){
        $organization = Organization::where('id',$data['organization_id'])->first();
        $currency =  Currency::where('id', $organization->base_currency_id)->first();
        $i=0;
        $journalEntry = [];
        foreach ($data['accounts'] as $key=>$account){
            $payload = [
                'type' => $account['type'],
                'account_id' => $account['account_id'],
                'tax_id' => isset($data['tax_id']) ? $data['tax_id'] : null,
                'tax_rate' => isset($data['tax_rate']) ? $data['tax_rate'] : null,
                'tax_amount' => isset($data['tax_amount']) ? $data['tax_amount'] : null,
                'currency_id' => isset($data['currency_id']) ? $data['currency_id'] : $currency->id,
                'sort_by' => $i,
                'amount' => isset($account['amount']) ? abs($account['amount']) : 0,
                'journal_id' => isset($data['journal_id']) ? $data['journal_id'] : null,
                'module_type' => isset($data['module_type']) ? $data['module_type'] : null,
                'transaction_type' => isset($data['transaction_type']) ? $data['transaction_type'] : null,
                'description' => isset($data['description']) ? $data['description'] : null,
                'contact_id' => isset($data['contact_id']) ? $data['contact_id'] : null,
                'transaction_date' => $data['transaction_date'],
                'display_entry' => true,
                'item_id' => isset($data['item_id']) ? $data['item_id'] : null,
                'organization_id' => isset($data['organization_id']) ? $data['organization_id'] : request()->_current_user->current_organization_id,
                'created_by' => isset($data['created_by']) ? $data['created_by'] : request()->get('_current_user')->id,
            ];
            $journalEntry[] = JournalEntries::create($payload);
            $i++;
        }
        if($journalEntry){
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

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
}
