<?php

namespace App\Services\SalesReturn;

use App\Models\Organization\Organization;
use App\Models\SalesReturn\CreditRefund;
use App\Services\ActivityLogService;
use App\Services\Invoice\InvoiceService;
use App\Services\PaymentModeService;
use App\Traits\JournalTrait\CreditNoteRefundJournalTrait;
use Illuminate\Support\Facades\DB;
use phpDocumentor\Reflection\Types\Integer;
use App\Models\SalesReturn\CreditNotes;

class CreditRefundService
{
    use CreditNoteRefundJournalTrait;
    private $activityLogService;
    private $invoiceService;
    private $creditUtilizeService;
    /**
     * CreditNotesService constractor
     */
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
        $this->invoiceService = new InvoiceService();
        $this->creditUtilizeService = new CreditNotesUtilizationService();
    }

    /**
     * logs the activity of credit refund
     *
     * @param CreditRefund $creditRefund
     * @param string $type
     * @param string $description
     */
    public function logActivity(CreditRefund $creditRefund, $type, $description)
    {
        $title = 'Credit Refund ' . $type;
        $subject_id = $creditRefund->id;
        $subject = 'credit_refund';
        $model_name = 'CreditRefund';
        $model_key = $creditRefund->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * credit refund listing
     *
     * @param integer $creditNoteId
     * @param string $sortBy
     * @param string $orderBy
     * @return mixed
     */
    public function list($creditNoteId,$sortBy,$orderBy)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $creditNote = CreditNotes::where(['id'=>$creditNoteId,'organization_id'=>$orgId])->first();
        if(!$creditNote){
            abort(422,'Credit Note not found');
        }
        $creditRefund = CreditRefund::where(['credit_note_id'=>$creditNoteId,'organization_id'=>$orgId]);
        if($sortBy == 'credit_note_no'){
            $creditRefund = $creditRefund->get()->toArray();
            $keys = array_column($creditRefund, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $creditRefund) :
                array_multisort($keys, SORT_ASC, $creditRefund);
        }else{
            $creditRefund = $creditRefund->orderBy($sortBy, $orderBy)->get();
        }

        $showButton = ($creditNote->balance > 0 && $creditNote->status != 'draft') ? true : false;
        return ['creditRefunds' => $creditRefund, 'showButton' => $showButton];
    }

    /**
     * get credit refund create data
     *
     * @param integer $creditNoteId
     * @return mixed
     */
    public function getCreateData($creditNoteId){
        $orgId = request()->get('_current_user')->current_organization_id;
        $creditNote = CreditNotes::where(['id'=>$creditNoteId,'organization_id'=>$orgId])->first();
        if(!$creditNote){
            abort(422,'Credit Note not found');
        }
        $organization = Organization::where('id',request()->get('_current_user')->current_organization_id)->with('baseCurrency')->first();
        $refunded_amount = CreditRefund::where(['credit_note_id'=>$creditNoteId,'organization_id'=>$orgId])->sum('refund_credits');
        $paymentMethods = (new PaymentModeService())->list();
        //return ['creditNote' => $creditNote, 'currency' => $organization->baseCurrency,];
        return ['refunded_amount' => $refunded_amount, 'transaction_no' => $creditNote->credit_note_no, 'paymentMethods' => $paymentMethods, 'currency' => $organization->baseCurrency];
    }

    /**
     * create Credit Note utilization from invoice
     *
     * @param array $data
     */
    public function store($data, $journalEntries = true)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $creditNote = CreditNotes::where('id', $data['credit_note_id'])->first();
        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        DB::beginTransaction();
        $creditPaymentRefund = CreditRefund::create([
            'credit_note_id' => $creditNote->id,
            'refund_credits' => $data['refund_credits'],
            'customer_id' => $creditNote->customer_id,
            'refund_date' => $data['refund_date'],
            'refund_mode' => $data['refund_mode'],
            'reference' => $data['reference'],
            'note' => $data['note'],
            'is_active' => 1,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' =>  request()->_current_user->id,
            'organization_id' => $orgId
        ]);
        $this->creditUtilizeService->changeCreditNoteStatus([$creditNote->id]);
        if($journalEntries == true){
            $this->handleJournalEntry($creditPaymentRefund->id,  request()->get('_current_user')->current_organization_id, $creditNote->customer_id,
            'store', $data['refund_credits'], request()->get('_current_user')->id, $data);
           }
        DB::commit();
    }
    /**
     * get credit refund details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $creditRefund = CreditRefund::where([
            'organization_id'=>$organizationId,
            'deleted_at'=>null,
            'id'=>$id
        ])->with('customer')->first();

        if (!$creditRefund) {
            abort(422, "Credit Refund not found.");
        }
        return $creditRefund;
    }

    /**
     * delete credit refund
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $creditRefund = CreditRefund::where(['id' => $id,'organization_id' => request()->_current_user->current_organization_id])->first();
        if (!$creditRefund) {
            abort(422, "Credit refund not found.");
        }
        $creditNoteId = $creditRefund->credit_note_id;
        DB::beginTransaction();
        $creditRefund->delete();
        $this->handleJournalEntry($id,  request()->get('_current_user')->current_organization_id, null,
            'delete', null, request()->get('_current_user')->id, null);
        $this->creditUtilizeService->changeCreditNoteStatus([$creditNoteId]);
        DB::commit();
        return true;
    }

    public function handleJournalEntry($creditPaymentRefundId, $organizationId, $customerId, $action, $amount, $userId, $data)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
        $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
        $time_zone = request()->get('_current_organization')->time_zone;
        if($accountsModulePermission == true){
            if($creditPaymentRefundId){
                if($action == 'store'){
                    $journalTrait = $this->CNRFStoreJournal($customerId, $organizationId, $amount , $creditPaymentRefundId, $userId, $time_zone,
                        'credit-refund', 'Credit Note Refund', $data);
                    if($journalTrait['status'] == false){
                        abort(422,$journalTrait['message']);
                    }
                }elseif($action == 'delete'){
                    $this->InvoicePaymentDeleteJournal($creditPaymentRefundId,'credit-refund',$organizationId);
                }
            }
        }
    }
  }

}
