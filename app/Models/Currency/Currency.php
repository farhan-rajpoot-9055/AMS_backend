<?php

namespace App\Models\Currency;

use App\Models\BaseModel;

/*use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\SalesOrder\SalesOrder;*/

use App\Models\Invoice\Invoice;
use Illuminate\Database\Eloquent\SoftDeletes;
//use App\Models\Organization\Organization;
//use App\Models\Contact\Contact;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Currency extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'currencies';

    protected $fillable = [
        'name', 'currency_code', 'symbol', 'created_by', 'organization_id', 'exchange_rate', 'sortorder', 'platform_type'
    ];
    protected $appends = ['basic_currency_status','is_base_currency'];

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
    public function getExchangeRateAttribute($value)
    {
        return formatNumber($value, 'exchange_rate');
    }

    /**
     * Checks a currency code exists for a specific organization
     *
     * @param string $currencyCode
     * @param integer $organizationId
     * @return boolean
     */
    public static function currencyCodeExists($currencyCode, $organizationId)
    {
        return Currency::where('currency_code', $currencyCode)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Checks a currency exists for a specific organization
     *
     * @param integer $id
     * @param integer $organizationId
     * @return boolean
     */
    public static function doesCurrencyExist($id, $organizationId)
    {
        return Currency::where('id', $id)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Checks whether a currency is set as base currency or being used as a contact's currency
     *
     * @param integer $id
     * @return boolean
     */
    public static function isCurrencyInUse($id)
    {
        /*if (Organization::where('base_currency_id', $id)->first()
            || Contact::where('currency_id', $id)->first()
        ) {
            return true;
        }
        return false;*/

        // check if currency is used in any of this table
        /*if (
            Organization::where('base_currency_id', $id)->first() ||
            Contact::where('currency_id', $id)->first() ||
            PurchaseOrder::where('currency_id', $id)->first() ||
            SalesOrder::where('currency_id', $id)->first() ||
            Bill::where('currency_id', $id)->first() ||
            Invoice::where('currency_id', $id)->first() ||
            InvoicePaymentRecord::where('currency_id', $id)->first() ||
            BillPaymentRecord::where('currency_id', $id)->first()
        ) {
            return true;
        }*/
        return false;
    }

    /**
     * Returns organization base currency
     *
     * @return mixed
     */
    public static function getOrganizationBaseCurrency()
    {
        return Currency::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->where('id', request()->get('_current_organization')->base_currency_id)->first();
    }

        /**
     * @param $value
     * @return array|mixed
     */
//    public function getPlatformTypeAttribute($value)
//    {
//
//        if(!empty($value)) {
//            $decode_arr = json_decode($value);
//            $value = implode(",", $decode_arr);
//        }
//        return $value;
//    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getBasicCurrencyStatusAttribute()
    {
        $baseCurrencyId = isset(request()->get('_current_organization')->base_currency_id)?
            request()->get('_current_organization')->base_currency_id
            : null;

        $bCurrency = false;

        if($baseCurrencyId) {
            if ((int)$this->id == (int)$baseCurrencyId) {
                $bCurrency = true;
            }
        }
        return $bCurrency;
    }

    public static function defaultCurrency()
    {
        return [
            [
                'id' => 1,
                'name' => 'US Dollar',
                'currency_code' => 'USD',
                'symbol' => '$',
                'exchange_rate' => 80,
                'created_at' => '2017-11-11 03:44:25',
                'updated_at' => '2017-11-11 03:44:25',
                'deleted_at' => null
            ],
            [
                'id' => 2,
                'name' => 'Australian Dollar',
                'currency_code' => 'AUD',
                'symbol' => '$',
                'exchange_rate' => 70,
                'created_at' => '2017-12-11 03:44:25',
                'updated_at' => '2017-12-11 03:44:25',
                'deleted_at' => null
            ],
            [
                'id' => 3,
                'name' => 'Korean Won',
                'currency_code' => 'KRW',
                'symbol' => '₩',
                'exchange_rate' => 55,
                'created_at' => '2017-10-11 04:44:25',
                'updated_at' => '2017-10-11 04:44:25',
                'deleted_at' => null
            ]
        ];
    }

    /**
     * Returns currency
     *
     * @param int $id
     * @param int $orgId
     * @return mixed
     */
    public static function getCurrency($id,$orgId)
    {
        return Currency::where('id', $id)->where('organization_id',$orgId)->first();
    }

    public static function getOrganizationAllBaseCurrency()
    {
        $currencies = Currency::where('organization_id', request()->get('_current_organization')->id)->get();
        foreach ($currencies as $currency) {
            $currency->is_base_currency = request()->get('_current_organization')->base_currency_id === $currency->id;
            $invoice = Invoice::where('currency_id', $currency->id)->orderBy('created_at', 'desc')->first();
            if($invoice){
                $currency->previous_exchange_rate = $invoice->exchange_rate;
            }else{
                $currency->previous_exchange_rate = 0;
            }
        }
        return $currencies;
    }

    public function getIsBaseCurrencyAttribute()
    {
        if(request()->get('_current_organization') && request()->get('_current_organization') != null){
            if(request()->get('_current_organization')->base_currency_id == $this->id){
                return true;
            }
            return false;
        }
        return false;
    }
}
