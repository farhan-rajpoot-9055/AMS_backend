<?php

namespace App\Models\AdvancePayment;

use App\Models\BaseModel;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdvancePayment extends BaseModel
{
    use SoftDeletes;

    protected $table = 'advance_payments';

    protected $indexConfigurator = AdvancePaymentIndexConfigurator::class;

    protected $fillable = [ 
        'customer_id',
        'payment_no',
        'payment_date',
        'payment',
        'payment_mode',
        'reference',
        'note',
        'is_active',
        'status', // open, consumed
        'type', // invoice, bill
        'currency_id',
        'created_by',
        'organization_id',
        'platform_type',
        'terms_and_condition'
    ];

    public function toSearchableArray()
    {
        return [
            'payment_no' => strtolower($this->payment_no),
            'customer' => strtolower($this->customer['display_name']),
            'invoice_no' => strtolower($this->invoice_no),
            'reference' => strtolower($this->reference),
            'payment' => strtolower($this->payment),
            'unused_amount' => strtolower($this->unused_amount)
        ];
    }

    protected $mapping = [
        'properties' => [
            'id' => ['type' => 'integer'],
            'payment_no' => ['type' => 'integer'],
            'customer' => ['type' => 'text'],
            'invoice_no' => ['type' => 'text'],
            'reference' => ['type' => 'text'],
            'payment' => ['type' => 'integer'],
            'unused_amount' => ['type' => 'integer'],
            'organization_id' => ['type' => 'integer']
        ]
    ];

    protected $appends = ['unused_amount' , 'invoice_no' , 'payment_type', 'status', 'is_attachment_deletable'];

    public function  getNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getIsAttachmentDeletableAttribute($value)
    {
        $id = $this->id;
        if ($id == null){
            return false;
        }
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($this->platform_type == 'ims') {
                return false;
            }
        }
        return true;
    }

    public function getUnusedAmountAttribute(){
        $usedAmount = 0;
        $id = isset($this->advance_payment_id) ? $this->advance_payment_id : $this->id;
        $payment = isset($this->payment_made) ? $this->payment_made : $this->payment;
        if($id){
            if($this->type == 'invoice'){
                $payments = InvoicePaymentRecord::where('advance_payment_id',$id)->get();
                $refunds = PaymentRefund::where(['advance_payment_id'=>$id,'type'=>'invoice'])->get();
            }else {
                $payments = BillPaymentRecord::where('advance_payment_id',$id)->get();
                $refunds = PaymentRefund::where(['advance_payment_id'=>$id,'type'=>'bill'])->get();
            }
            foreach ($payments as $p){
                $usedAmount += $p->payment_made;
            }
            foreach ($refunds as $r){
                $usedAmount += $r->amount;
            }
            return formatNumber(($payment - $usedAmount),'price');
        }
        return 0;
    }
    public function getStatusAttribute(){
        $usedAmount = 0;
        $id = isset($this->advance_payment_id) ? $this->advance_payment_id : $this->id;
        $payment = isset($this->payment_made) ? $this->payment_made : $this->payment;
        if($id){
            if($this->type == 'invoice'){
                $payments = InvoicePaymentRecord::where('advance_payment_id',$id)->get();
                $refunds = PaymentRefund::where(['advance_payment_id'=>$id,'type'=>'invoice'])->get();
            }else {
                $payments = BillPaymentRecord::where('advance_payment_id',$id)->get();
                $refunds = PaymentRefund::where(['advance_payment_id'=>$id,'type'=>'bill'])->get();
            }
            foreach ($payments as $p){
                $usedAmount += $p->payment_made;
            }
            foreach ($refunds as $r){
                $usedAmount += $r->amount;

            }
            $remainAmount = round($payment-$usedAmount,2);
            if($remainAmount == 0){
                return  'applied';
            }
            if($remainAmount == $payment ){
                return  'unapplied';
            }
            if($remainAmount < $payment && $remainAmount > 0){
                return  'prtl-applied';
            }
        }else{
            return  'applied';
        }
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

    public function getInvoiceNoAttribute(){
        $no = null;
//        dd($this);
        if($this->type == 'invoice' || $this->type == 'bill'){
            $id = isset($this->advance_payment_id) ? $this->advance_payment_id : $this->id;
            if($id){
                if($this->type == 'invoice'){
                    $payments = InvoicePaymentRecord::where('advance_payment_id',$id)->with('invoice')->get();
                }else {
                    $payments = BillPaymentRecord::where('advance_payment_id',$id)->with('bill')->get();
                }
                if(count($payments) > 0){
                    foreach ($payments as $p){
                        if($this->type == 'invoice'){
                            if(isset($p->invoice->invoice_no)){
                                $no = ($no) ? $no.', '.$p->invoice->invoice_no : $p->invoice->invoice_no;
                            }
                        }else{
                            if(isset($p->bill->bill_no)) {
                                $no = ($no) ? $no . ', ' . $p->bill->bill_no : $p->bill->bill_no;
                            }
                        }
                    }
                    return $no;
                }
                return $no;
            }
        }
        if($this->type == 1){
          $module =  isset($this->invoice_id) ? 'invoice_payment' : 'bill_pyment';
          if($module == 'invoice_payment'){
            $payment = Invoice::where('id',$this->invoice_id)->first();
            return $payment->invoice_no;
          }else{
              $payment = Bill::where('id',$this->bill_id)->first();
              return $payment->bill_no;
          }
        }
        return $no;
    }

    public function getPaymentTypeAttribute(){
        if($this->type == 'invoice' || $this->type == 'bill'){
            return 'advance';
        }
        else if($this->type == 1){
            return isset($this->invoice_id) ? 'invoice_payment' : 'bill';
        }
        else{
            return 'advance';
        }
    }

    public function invoice_payments()
    {
        return $this->hasMany('App\Models\Invoice\InvoicePaymentRecord', 'advance_payment_id', 'id');
    }
 public function bill_payments()
    {
        return $this->hasMany('App\Models\Bill\BillPaymentRecord', 'advance_payment_id', 'id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getPaymentAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        );
    }

    public static function CustomerAccessPayments($orgId,$customerId){
        return AdvancePayment::whereIn('status', ['open'])->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->orderBy('payment_date', 'desc')->get();
    }

    public static function AllCustomerExcessPayments($orgId,$customerId){
        $allPayments = AdvancePayment::whereIn('status', ['open'])->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->get();
        $unusedAccessPayments = [];
        if(count($allPayments) > 0){
            foreach ($allPayments as $payment) {
                if($payment->unused_amount > 0){
                    $unusedAccessPayments[] = $payment;
                }
            }
        }
        return $unusedAccessPayments;
    }

    public static function getNextPaymentNo($orgId,$type){
        $advancePayment = AdvancePayment::where(['organization_id' => $orgId])->withTrashed()->where('type', $type)->count();
        if($type == 'invoice'){
            $payment = InvoicePaymentRecord::where(['organization_id' => $orgId])->withTrashed()->whereNull('advance_payment_id')->count();
        }else{
            $payment = BillPaymentRecord::where(['organization_id' => $orgId])->withTrashed()->whereNull('advance_payment_id')->count();
        }
        $finalBillNumber = ($advancePayment+$payment) + 1;
        while(AdvancePayment::checkPaymentNo($type,$finalBillNumber,$orgId) === true){
            $finalBillNumber = $finalBillNumber + 1;
            continue;
        }

        return $finalBillNumber;
    }

    public static function checkPaymentNo($type,$no,$orgId){
        if($type == 'invoice'){
            $payment = InvoicePaymentRecord::where(['organization_id' => $orgId,'payment_no'=>$no])->withTrashed()->whereNull('advance_payment_id')->exists();
        }else{
            $payment = BillPaymentRecord::where(['organization_id' => $orgId,'payment_no'=>$no])->withTrashed()->whereNull('advance_payment_id')->exists();
        }
        $advancePayment = AdvancePayment::where(['organization_id' => $orgId,'payment_no'=>$no])->withTrashed()->where('type', $type)->exists();
        return $payment || $advancePayment;
    }

}
