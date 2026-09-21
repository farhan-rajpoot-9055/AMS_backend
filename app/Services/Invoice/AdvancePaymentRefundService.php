<?php

namespace App\Services\Invoice;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Organization\Organization;
use App\Services\ActivityLogService;
use App\Services\PaymentModeService;
use App\Services\PaymentReceivedService;
use App\Traits\JournalTrait\InvoicePaymentsJournalTrait;
use Illuminate\Support\Facades\DB;
use phpDocumentor\Reflection\Types\Integer;

class AdvancePaymentRefundService
{
    use InvoicePaymentsJournalTrait;
    private $activityLogService;
    private $paymentReceivedService;

    /**
     * AdvancePaymentRefundService construct
     */
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
        $this->paymentReceivedService = new PaymentReceivedService();
    }

    /**
     * logs the activity of credit refund
     *
     * @param PaymentRefund $refund
     * @param string $type
     * @param string $description
     */
    public function logActivity(PaymentRefund $refund, $type, $description)
    {
        $title = 'Payment Refund ' . $type;
        $subject_id = $refund->id;
        $subject = 'payment_refund';
        $model_name = 'PaymentRefund';
        $model_key = $refund->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * advance payment refund listing
     *
     * @param integer $id
     * @return mixed
     */
    public function list($id)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $advancePayment = AdvancePayment::where(['id'=>$id,'organization_id'=>$orgId])->first();
        if(!$advancePayment){
            abort(422,'Received Payment Note not found');
        }
        $paymentRefunds = PaymentRefund::with(['currency' => function($currency){
            $currency->select('id', 'name', 'symbol');
        }])->where(['advance_payment_id'=>$advancePayment->id,'organization_id'=>$orgId])
            ->get();
        $showButton = ($advancePayment->unused_amount > 0) ? true : false;

        return ['refunds' => $paymentRefunds, 'showButton' => $showButton];
    }

    /**
     * get advance payment refund create data
     *
     * @param integer $id
     * @return mixed
     */
    public function getCreateData($id){
        $orgId = request()->get('_current_user')->current_organization_id;
        $advancePayment = AdvancePayment::where(['id'=>$id,'organization_id'=>$orgId])->first();
        if(!$advancePayment){
            abort(422,'payment Received not found');
        }
        $organization = Organization::where('id',request()->get('_current_user')->current_organization_id)->with('baseCurrency')->first();
        return [
            'advancePayment' => $advancePayment,
            'payment_methods' => with(new PaymentModeService())->list(false),
            'currency' => $organization->baseCurrency
        ];
    }

    /**
     * store payment refund
     *
     * @param array $data
     */
    public function store($data, $journalEntries = true)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $advancePayment = AdvancePayment::where('id', $data['advance_payment_id'])->first();
        if (!$advancePayment) {
            abort(422, "Payment Received not found.");
        }
        DB::beginTransaction();
        $advancePaymentRefund = PaymentRefund::create([
            'advance_payment_id' => $advancePayment->id,
            'amount' => $data['amount'],
            'customer_id' => $advancePayment->customer_id,
            'refund_date' => $data['refund_date'],
            'mode' => $data['mode'],
            'reference' => $data['reference'],
            'note' => $data['note'],
            'type' => (isset($data['type']) && $data['type']) ? $data['type'] : 'invoice',
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' =>  request()->_current_user->id,
            'organization_id' => $orgId,
            'platform_type' => config('app.platform_type')
        ]);
        if($advancePayment->unused_amount <= 0){
            $advancePayment->update(['status' => 'consumed']);
        }
        if($journalEntries == true){
            $this->handleJournalEntry($advancePaymentRefund->id,  request()->get('_current_user')->current_organization_id, $advancePayment->customer_id,
            'store', $data['amount'], request()->get('_current_user')->id, $data);
           }
        DB::commit();
    }

    /**
     * get advance payment refund details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $paymentRefund = PaymentRefund::where(['organization_id'=>$organizationId, 'id'=>$id])->with('customer')->first();

        if (!$paymentRefund) {
            abort(422, "Payment Refund not found.");
        }
        return $paymentRefund;
    }

    /**
     * delete advance payment refund
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $advancePaymentRefund = PaymentRefund::where(['id' => $id,'organization_id' => request()->_current_user->current_organization_id])->first();
        if (!$advancePaymentRefund) {
            abort(422, "Payment refund not found.");
        }
        $apID = $advancePaymentRefund->advance_payment_id;
        DB::beginTransaction();
        $advancePaymentRefund->delete();
        AdvancePayment::where(['id'=>$apID, 'organization_id'=>request()->_current_user->current_organization_id])
            ->first()->update(['status' => 'open']);
            $this->handleJournalEntry($advancePaymentRefund->id, request()->_current_user->current_organization_id, $advancePaymentRefund->customer_id, 'delete', $advancePaymentRefund->amount, request()->get('_current_user')->id, null);
        DB::commit();
        return true;
    }

    public function handleJournalEntry($advancePaymentRefundId, $organizationId, $customerId, $action, $amount, $userId, $data)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
        $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
        $time_zone = request()->get('_current_organization')->time_zone;
        if($accountsModulePermission == true){
            if($advancePaymentRefundId){
                if($action == 'store'){
                    $journalTrait = $this->InvoicePaymentsStoreJournal($customerId, $organizationId, $amount , $advancePaymentRefundId, $userId, $time_zone,
                        'payment-refund', 'Payment Refund', $data);
                    if($journalTrait['status'] == false){
                        abort(422,$journalTrait['message']);
                    }
                }elseif($action == 'delete'){
                    $this->InvoicePaymentDeleteJournal($advancePaymentRefundId,'payment-refund',$organizationId);
                }
            }
        }
    }
 }
}
