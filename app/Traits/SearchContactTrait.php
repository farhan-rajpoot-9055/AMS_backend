<?php
namespace App\Traits;

use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use Illuminate\Support\Facades\DB;

trait SearchContactTrait
{
    private function getContacts($view, $search, $contactId, $type, $orgId, $module, $invoiceNo = null, $showAll = false, $page = 1){
        $contacts = Contact::select('contacts.*','id as value', 'display_name as label')
            ->where('organization_id', $orgId)
            ->where('contact_type_id', $type);

        if($module != 'report'){
            $contacts = $contacts->where('is_active', 1);
        }

        if(isset($invoiceNo) && $invoiceNo != null){
        $invoice = Invoice::where('invoice_no' , $invoiceNo)->where('organization_id', $orgId)->first();
            if(!$invoice){
                abort(406, "Invoice Not Found.");
            }
            if ($invoice->status == 'draft' || $invoice->status == 'void') {
                abort(406, "Draft Invoice Cannot Be Added.");
            }
            if ($invoice->status == 'paid') {
                abort(406, "Already Paid invoice Cannot Be Added.");
            }
            $contacts =$contacts->where('id' , $invoice->customer_id);
        }else{
            if($search){
                $search = addslashes($search);
                $suggestSearch = explode(" ", $search);
                $searchFirsLetter = $suggestSearch[0];
                //dd(var_dump($searchFirsLetter), var_dump($search));
                $contacts = $contacts->where(function($query) use ($searchFirsLetter){
                    $query->where('contacts.display_name', 'like', '%' .$searchFirsLetter. '%')
                        ->orWhere('contacts.first_name', 'like', '%' .$searchFirsLetter. '%')
                        ->orWhere('contacts.last_name', 'like', '%' .$searchFirsLetter. '%')
                        ->orWhere('contacts.company_name', 'like', '%' .$searchFirsLetter. '%')
                        //->orWhere('contacts.email', 'like', '%' .$searchFirsLetter. '%')
                        ->orWhere('contacts.work_phone', 'like', '%' .$searchFirsLetter. '%');
                })
                    ->orderByRaw('CASE 
                WHEN contacts.display_name = "'.$search.'" THEN 1
                WHEN contacts.first_name = "'.$search.'" THEN 2
                WHEN contacts.last_name = "'.$search.'" THEN 3
                WHEN contacts.company_name = "'.$search.'" THEN 4
                WHEN contacts.work_phone = "'.$search.'" THEN 5
                WHEN contacts.display_name LIKE "'.$search.'%" THEN 6
                WHEN contacts.first_name LIKE "'.$searchFirsLetter.'%" THEN 7
                WHEN contacts.last_name LIKE "'.$searchFirsLetter.'%" THEN 8
                WHEN contacts.company_name LIKE "'.$searchFirsLetter.'%" THEN 9
                WHEN contacts.work_phone LIKE "'.$searchFirsLetter.'%" THEN 10
                WHEN contacts.display_name LIKE "%'.$search.'%" THEN 11
                WHEN contacts.first_name LIKE "%'.$searchFirsLetter.'%" THEN 12
                WHEN contacts.last_name LIKE "%'.$searchFirsLetter.'%" THEN 13
                WHEN contacts.company_name LIKE "%'.$searchFirsLetter.'%" THEN 14
                WHEN contacts.work_phone LIKE "%'.$searchFirsLetter.'%" THEN 15
                ELSE 16
                END');
            }
        }
        $contacts = $contacts->groupBy('contacts.id')->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ASC, contacts.display_name ASC");
        if($contactId){
            $contacts = $contacts->where('id', $contactId);
        }

        if($showAll == true && $page == 1){
            $contacts = $contacts->get()->toArray();
            $allContact= ['id'=>0,'display_name'=>'All','label'=>'All','value'=>0];
            array_unshift($contacts, $allContact);
            return GetCustomPagination($contacts, $page, $view);
        }
        $contacts = ($view) ? $contacts->paginate($view) : $contacts->get();
        return $contacts;
    }
}