<?php

namespace App\Models\Expense;

use App\Models\Account\Account;
use App\Models\BaseModel;
use App\Models\Currency\Currency;
use App\Models\PaymentMode;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class Expense extends BaseModel
{
    use SoftDeletes;

    protected $table = 'expenses';

    protected $fillable = [
        'date',
        'vendor_id',
        'vendor_name',
        'total_amount',
        'ref_number',
        'billable',
        'claim_reimbursement',
        'tax_inclusive',
        'currency_id',
        'customer_id',
        'customer_name',
        'report_id',
        'paid_through_id',
        'itemize',
        'is_active',
        'sortorder',
        'created_by',
        'organization_id',
        'payment_mode_id',
        'platform_type',
        'description',
        'expense_account_id',
        'tax_id',
        'tax_value',
        'tax_type',
        'tax_amount',
        'amount'
    ];

    protected $casts = [
        'billable' => 'integer',
    ];
    protected $appends = ['expense_account_name'];

    /**
     * Find expense id for a specific organization
     *
     * @param  integer $expenseId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($expenseId, $organizationId)
    {
        return self::where('id', $expenseId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Find merchent for a specific organization
     *
     * @param string $merchant
     * @param integer $organizationId
     * @return mixed
     */
    public static function nameExists($merchant, $organizationId)
    {
        return self::where('merchant', $merchant)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    /**
     * Make relation with expenseDetails Model.
     */
    public function expenseDetails()
    {
        return $this->hasMany(ExpenseDetails::class);
    }

    /**
     * Make relation with currency Model.
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    /**
     * Make relation with Payment_Mode Model.
     */
    public function paymentMode()
    {
        return $this->belongsTo(PaymentMode::class, 'payment_mode_id');
    }
    public function expenseAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'expense_account_id');
    }
    public function paidThorughAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'paid_through_id');
    }
    public function  getExpenseAccountNameAttribute(){
        if($this->itemize == false){
            $accountId= $this->expense_account_id;
            if($accountId){
                $account = Account::where('id',$accountId)->first();
                if($account){
                    return $account->title;
                }
            }
        }
        return 'Itemized';

    }
}
