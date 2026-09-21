<?php

namespace App\Models\Journal;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Organization\Organization;
use App\Models\SalesReturn\CreditNotes;
use App\Services\NumberPreferenceService;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Journal extends BaseModel
{

    use SoftDeletes, HasFactory;

    protected $table = 'journal';
    protected $appends = ['total_debit', 'total_credit', 'symbol', 'display_name', 'subject'];
    protected $fillable = ['module_type', 'subject_id', 'contact_id', 'notes', 'reference', 'journal_no', 'is_active', 'journal_type',
        'transaction_type', 'cash_type', 'organization_id', 'created_by', 'added_by', 'transaction_date','display_entry'
    ];

    public static function store($data){
        $model = new Journal();
        $payload = [
            'module_type' => isset($data['module_type']) ? $data['module_type'] : null,
            'subject_id' => isset($data['subject_id']) ? $data['subject_id'] : null,
            'contact_id' => isset($data['contact_id']) ? $data['contact_id'] : null,
            'notes' => isset($data['notes']) ? $data['notes'] : 'System Generated Entries',
            'reference' => isset($data['reference']) ? $data['reference'] : null,
            'journal_no' => $model->getNextJournalNo($data['organization_id']),
            'is_active' => isset($data['is_active']) ? $data['is_active'] : true,
            'journal_type' => isset($data['journal_type']) ? $data['journal_type'] : null,
            'transaction_type' => isset($data['transaction_type']) ? $data['transaction_type'] : null,
            'cash_type' => isset($data['cash_type']) ? $data['cash_type'] : false,
            'organization_id' => isset($data['organization_id']) ? $data['organization_id'] : request()->_current_user->current_organization_id,
            'created_by' => isset($data['created_by']) ? $data['created_by'] : request()->get('_current_user')->id,
            'added_by' => isset($data['added_by']) ? $data['added_by'] : null,
            'transaction_date' => convertTimeToUserZone(date('Y-m-d H:i:s'), $data['time_zone']),
            'display_entry' => true
        ];
        $journal = Journal::create($payload);
           if($journal){
               return ['status' => true, 'message' => 'Journal created successfully','journal' => $journal];
           }else{
               return ['status' => false, 'message' => 'something went wrong'];
           }

    }

    public static function deleteJournal($subjectId,$moduleType,$organizationId, $journalDataEntry = true){

        $journal = Journal::where('subject_id', $subjectId)->where('module_type',$moduleType)
            ->where('organization_id',$organizationId)->where('display_entry', true)->first();
        if($journal){
            // delete journal entries
            JournalEntries::where('journal_id',$journal->id)->delete();
            // delete journal details
            JournalDetails::where('journal_id',$journal->id)->delete();
            if($journalDataEntry == true){
                $journal->delete();
            }
        }
    }

    public static function deleteAccountJournal($subjectId,$moduleType,$organizationId){

        $journals = Journal::where('subject_id', $subjectId)->where('module_type',$moduleType)
            ->where('organization_id',$organizationId)->where('display_entry', true)->get();
        if(count($journals) > 0){
            foreach ($journals as $journal){
                // delete journal entries
                JournalEntries::where('journal_id',$journal->id)->delete();
                // delete journal details
                JournalDetails::where('journal_id',$journal->id)->delete();
                $journal->delete();
            }
        }
    }

    public static function deletePaymentJournal($subjectId,$moduleType,$organizationId){

        $journalDetails = JournalDetails::where('subject_id', $subjectId)
            ->where('display_entry', true)
            ->where('module_type',$moduleType)
            ->where('organization_id',$organizationId)->get();
        if(count($journalDetails) > 0){
            foreach ($journalDetails as $journalDetail){
//                dd($journalDetail->journal_id);
                $journalEntry = JournalEntries::where('journal_id',$journalDetail->journal_id)
                    ->where('account_id',$journalDetail->account_id)
                    ->where('type',$journalDetail->type)
                    ->where('organization_id',$organizationId)
                    ->where('display_entry', true)
                    ->first();
//                dd($journalEntry);
                $remainAmount = $journalEntry->amount - $journalDetail->amount;
                if($remainAmount == 0.0 ||$remainAmount==0){
                    $journalEntry->delete();
                }else{
                    $journalEntry->update(['amount' => $remainAmount]);
                }
                $jourEntry =  $journalEntry = JournalEntries::where('journal_id',$journalDetail->journal_id)
                    ->where('organization_id',$organizationId)
                    ->where('display_entry', true)
                    ->get();
                if(count($jourEntry) == 0){
                    Journal::where('id',$journalDetail->journal_id)->delete();
                }
            }
        }
//        if($journal){
//            // delete journal entries
//            JournalEntries::where('journal_id',$journal->id)->delete();
//            // delete journal details
//            JournalDetails::where('journal_id',$journal->id)->delete();
//            $journal->delete();
//        }
    }

    public static function getNextJournalNo($orgId){
        $journalFormat = with(new NumberPreferenceService())->getJournalPreference($orgId)->preferences->journalFormat;
        $journalNO = Journal::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $journalNO = str_pad($journalNO, 6, '0', STR_PAD_LEFT);
        $finalJournalNumber = $journalFormat.'-'.$journalNO;
        while(Journal::getCheckJournalNo($finalJournalNumber,$orgId) === true){
            $journalNO = $journalNO + 1;
            $journalNO = str_pad($journalNO, 6, '0', STR_PAD_LEFT);
            $finalJournalNumber = $journalFormat.'-'.$journalNO;
            continue;
        }
        return $finalJournalNumber;
    }

    public function getNotesAttribute($value){
        if($value != null ){
            return $value;
        }
        return 'System Generated Entries';
    }

    public function getModuleTypeAttribute($value){
        if($value == 'contact'){
            $type = 'supplier';
            $contact = Contact::where('id', $this->contact_id)->first();
            if($contact){
                return ($contact->contact_type_id == 2) ? 'customer' : 'supplier';
            }
            return $type;
        }else{
            return $value;
        }
    }

    public static function getCheckJournalNo($no,$orgId){
        return Journal::withTrashed()->where('journal_no', $no)->where('organization_id', $orgId)->exists();
    }

    public function journalEntry()
    {
        return $this->hasMany('App\Models\Journal\JournalEntries', 'journal_id', 'id')->with(['account','currency']);
    }

    public function contact()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id','contact_id');
    }

    public function organization()
    {
        return $this->belongsTo('App\Models\Organization\Organization','organization_id','id'
        )->with(['getCurrency', 'country']);
    }

    public function getTotalDebitAttribute()
    {
        $journalId = $this->id;
        return JournalEntries::where('type', 'debit')->where('journal_id', $journalId)
            ->where('display_entry', true)
            ->where('organization_id', request()->_current_user->current_organization_id)->sum('amount');
    }

    public function getTotalCreditAttribute(){
        $journalId = $this->id;
        return  JournalEntries::where('type','credit')->where('journal_id',$journalId)
            ->where('display_entry', true)
            ->where('organization_id',request()->_current_user->current_organization_id)->sum('amount');
    }

    function getDisplayNameAttribute()
    {
        $contactId = $this->contact_id;
        if($contactId !== null){
            $contact = Contact::where('id',$contactId)->first();
            if($contact){
            return $contact->display_name;
            }else{
                return null;
            }
        }
        return null;
    }

    function getSymbolAttribute()
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        return $organization->baseCurrency->symbol;
    }

    function getSubjectAttribute()
    {
        $subject = null;
        switch($this->module_type){
            case 'bills':
                $bill = Bill::where('id',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($bill) ? $bill->bill_no : null;
                break;
            case 'bill-payment':
                $billPayment = BillPaymentRecord::where('id',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($billPayment) ? $billPayment->payment_no : null;
                break;
            case 'invoice':
                $inv = Invoice::where('id',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($inv) ? $inv->invoice_no : null;
                break;
            case 'invoice-payment':
                $invPayment = InvoicePaymentRecord::where('payment_no',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($invPayment) ? 'Payment # '.$invPayment->payment_no : null;
                break;
            case 'payment-receipt':
                $advPayment = AdvancePayment::where('payment_no',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($advPayment) ? 'Payment # '.$advPayment->payment_no : null;
                break;
           case 'credit-notes':
           case 'invoice-payment-credits':
                $creditNote = CreditNotes::where('id',$this->subject_id)->where('organization_id', $this->organization_id)->first();
                $subject = ($creditNote) ? $creditNote->credit_note_no : null;
                break;
            default:
                $subject = null;
                break;
        }
        return $subject;
    }

    public function getSubjectIdAttribute($value){

        switch($this->module_type){
            case 'invoice-payment':
                $invPayment = InvoicePaymentRecord::where('id',$value)->where('organization_id', $this->organization_id)->first();
                $value = ($invPayment) ? $invPayment->payment_no : null;
                break;
            case 'payment-receipt':
                $advPayment = AdvancePayment::where('id',$value)->where('organization_id', $this->organization_id)->first();
                $value = ($advPayment) ? $advPayment->payment_no : null;
                break;
        }
        return (int)$value;
    }

    public function journal_entries()
    {
        return $this->hasMany('App\Models\Journal\JournalEntries', 'journal_id', 'id');
    }
}
