<?php

namespace App\Models;

use App\Models\BaseModel;

class JournalExecution extends BaseModel
{
    protected $table = 'journal_exec';

    protected $fillable = [ 'subject_id', 'model', 'organization_id', 'created_by'];

    public static function storeData($data){
        $journal_exec = JournalExecution::create([
            'subject_id' => $data['subject_id'],
            'model' => $data['model'],
            'organization_id' => $data['organization_id'],
            'created_by' => $data['created_by']
        ]);
        return $journal_exec;
    }

    public function subject()
    {
        if($this->model == 'invoice'){
            return $this->hasOne('App\Models\Invoice\Invoice', 'id', 'subject_id')->with('invoiceDetails');
        }
        else if($this->model == 'bill'){
            return $this->hasOne('App\Models\Bill\Bill', 'id', 'subject_id')->with('billItemDetails');
        }
        else{
            return $this->hasOne('App\Models\SalesReturn\CreditNotes', 'id', 'subject_id')->with('creditNoteDetails');
        }
    }

    public function organization(){
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'organization_id');
    }

}
