<?php

namespace App\Http\Requests\ImsOrganizationModulesInBooks;
use Illuminate\Foundation\Http\FormRequest;
class AddImsOrganizationModulesInBooksFormRequest extends FormRequest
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
           
        'modules' => [
            'required',
            'array'
        ],
        //item
//        'modules.items' => [
//            'required',
//            'boolean'
//        ],
//        //contact
//        'modules.contacts' => [
//            'required',
//            'boolean'
//        ],
        //    SaleOrder   
        'modules.salesorder' => [
        'required',
        'boolean'
        ],
         // Invoice
         'modules.invoices' => [
            'required',
            'boolean'
        ], 
        // estimates
        'modules.estimates' => [
            'required',
            'boolean'
        ],         
        // expenses
        'modules.expenses' => [
            'required',
            'boolean'
        ],         
        // packages
        // 'modules.packages' => [
        //     'required',
        //     'boolean'
        // ],  
        // Shipment
        //  'modules.shipments' => [
        //     'required',
        //     'boolean'
        // ], 
        //paymentreceives
        'modules.paymentreceives' => [
            'required',
            'boolean'
        ],
        //PurchaseOrder
        'modules.purchaseorders' => [
            'required',
            'boolean'
        ],                    
        //Bill
        'modules.bills' => [
            'required',
            'boolean'
        ], 
        //Tax
        // 'modules.tax' => [
        //     'required',
        //     'boolean'
        // ],
        //taxgroups
        // 'modules.taxgroups' => [
        //     'required',
        //     'boolean'
        // ],
      ];
    }
}
