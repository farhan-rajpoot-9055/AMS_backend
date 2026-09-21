<?php

namespace App\Services\Invoice;

use App\Models\Invoice\InvoiceTerm;
use Illuminate\Support\Facades\DB;

class InvoiceTermService
{
    /**
     * Get all invoice terms of an organization
     *
     * @param null|integer $view
     * @return mixed
     */
    public function list($view = null)
    {
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        //get platform type by org id
        $orgPlatForm = GetPlatformTypeById($org_id,'organization');
        $invoiceTerm = InvoiceTerm::select('*',DB::raw('(name) AS label'));
        if($orgPlatForm == 'books'){
            $invoiceTerm = $invoiceTerm->whereNull('organization_id')
                ->orWhere('organization_id', request()->_current_user->current_organization_id);
        }else{
            $invoiceTerm = $invoiceTerm->where('organization_id', request()->_current_user->current_organization_id);
        }
        if( GetSharedOrganization($userId,$org_id) == true){
            $invoiceTerm = $invoiceTerm->where('created_by','!=',null);
        }
        return $view ? $invoiceTerm->paginate($view) : $invoiceTerm->orderByRaw("CAST(name AS UNSIGNED), name asc")->get();
    }


    public function store($data){
        $organizationId = request()->_current_user->current_organization_id;
        $this->doesTermNameExist($data['name'],null);
        return InvoiceTerm::create([
            'name' => $data['name'],
            'value' => $data['value'],
            'deletable' => 1,
            'created_by' => request()->_current_user->id,
            'organization_id' => $organizationId,
            'platform_type' => config('app.platform_type')
        ]);
    }

    public function edit($id){
        $organizationId = request()->_current_user->current_organization_id;
        $term = InvoiceTerm::where('id', $id)
            ->where('organization_id', $organizationId)
            ->first();
        if (!$term) {
            abort(404, 'Payment term not found.');
        }
        return $term;
    }

    /**
     * Create an invoice term of an organization
     *
     * @param array $data
     * @param integer $id
     * @return mixed
     */
    public function update($data,$id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $term = InvoiceTerm::where('id', $id)
            ->where('organization_id', $organizationId)
            ->first();
        if (!$term) {
            abort(404, 'Payment term ID not found.');
        }
        if($term->deletable == 0){
            abort(422, 'Can not update this payment term as it is default.');
        }
        if($term->has_transactions == true){
            abort(422, 'Payment term having transactions cannot be updated.');
        }
        $this->doesTermNameExist($data['name'],$id);
        $term->update(
            [
                'name' => $data['name'],
                'value' => $data['value'],
                'deletable' => 1,
                'created_by' => request()->_current_user->id,
                'organization_id' => $organizationId,
                'platform_type' => config('app.platform_type')
            ]

        );
    }

    public function destroy($id)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $term = InvoiceTerm::where('id', $id)
            ->where('organization_id', $organizationId)
            ->first();
        if (!$term) {
            abort(404, 'Payment term not found.');
        }

        if ($term->deletable == 0){
            abort(422, 'Can not delete this payment term as it is default.');
        }
        if($term->has_transactions == true){
            abort(422, 'Payment term having transactions cannot be deleted.');
        }
        return $term->delete();
    }

    public function getInvoiceTermByNameAndValue($name,$value,$organizationId)
    {
        $orgPlatForm = GetPlatformTypeById($organizationId);
        $invoiceTerm = InvoiceTerm::where(['name' => $name, 'value' => $value]);
        if($orgPlatForm == 'books'){
            //$invoiceTerm = $invoiceTerm->whereNull('organization_id')->orWhere('organization_id', $organizationId);
            $invoiceTerm = $invoiceTerm->where(function ($query) use ($organizationId){ $query->whereNull('organization_id')->orWhere('organization_id', $organizationId);});
        }else{
            $invoiceTerm = $invoiceTerm->where('organization_id', $organizationId);
        }
        $invoiceTerm = $invoiceTerm->first();
        return ($invoiceTerm) ? $invoiceTerm->id : null;
    }

    public function doesTermNameExist($name,$id=null){
        if($id != null){
            $paymentTerm = InvoiceTerm::where('id',$id)->first();

            if($paymentTerm){
                if(strtolower($paymentTerm->name) != strtolower($name)){
                    $termName = [];
                    $terms = $this->list(null);
                    foreach ($terms as $term){
                        $term_name = strtolower($term->name);
                        $termName[] = $term_name;

                    }
                    $tname = strtolower($name);
                    if(in_array($tname,$termName)){
                        abort(422,'Payment term name '.$name.' has already been taken');
                    }
                }
            }
        }else{
            $termName = [];
            $terms = $this->list(null);
            foreach ($terms as $term){
                $term_name = strtolower($term->name);
                $termName[] = $term_name;

            }
            $tname = strtolower($name);
            if(in_array($tname,$termName)){
                abort(422,'Payment term name '.$name.' has already been taken');
            }
        }

    }
}
