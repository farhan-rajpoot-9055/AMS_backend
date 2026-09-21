<?php

namespace App\Http\Requests\ImsOrganizationModulesInBooks;

use App\Rules\ImsOrganizationModulesInBooks\UpdateImsOrganizationModulesInBooksValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateImsOrganizationModulesInBooksFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
           
            'permissions' => [
                'required',
                'array'
            ],
            //item
            'permissions.items' => [
                'required',
                'boolean'
            ],
            //contact
            'permissions.contacts' => [
                'required',
                'boolean'
            ], 
            //    SaleOrder   
            'permissions.salesorder' => [
            'required',
            'boolean'
            ],
             // Invoice
             'permissions.invoices' => [
                'required',
                'boolean'
            ], 
            // estimates
            'permissions.estimates' => [
                'required',
                'boolean'
            ],         
            // expenses
            'permissions.expenses' => [
                'required',
                'boolean'
            ],         
            // packages
            'permissions.packages' => [
                'required',
                'boolean'
            ],  
            // Shipment
             'permissions.shipments' => [
                'required',
                'boolean'
            ], 
            //paymentreceives
            'permissions.paymentreceives' => [
                'required',
                'boolean'
            ],
            //PurchaseOrder
            'permissions.purchaseorders' => [
                'required',
                'boolean'
            ],                    
            //Bill
            'permissions.bills' => [
                'required',
                'boolean'
            ], 
            //Tax
            'permissions.tax' => [
                'required',
                'boolean'
            ],
            //taxgroups
            'permissions.taxgroups' => [
                'required',
                'boolean'
            ],
          ];
    }
}
