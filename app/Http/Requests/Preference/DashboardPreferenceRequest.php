<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\salesOrderPreferenceCheck;

class DashboardPreferenceRequest extends FormRequest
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
            'status' => [
                'required',
                'array',
            ],
            'terms' => 'nullable|string|max:1000',
            'status.currPrefrences.sales_information' => 'required|string',
            'status.currPrefrences.package_and_shipment' => 'required|string',
            'status.currPrefrences.purchase_information' => 'required|string',
//            'status.currPrefrences.receivables' => 'required|string',
            'status.currPrefrences.payable' => 'required|string',
            'status.currPrefrences.top_selling_items' => 'required|string',
            //'status.currPrefrences.top_selling_items_filter2' => 'required|string',
            'status.currPrefrences.top_customers' => 'required|string',
            'status.currPrefrences.sales_vs_purchase' => 'required|string',
            'status.currPrefrences.sales_order_summary' => 'required|string',
        ];
    }

        /**
 * Get the error messages for the defined validation rules.
 *
 * @return array
 */
    public function messages()
    {
        return [
            'status.required'  => 'The Status field is required.',
            'status.currPrefrences.sales_information.required'  => 'The Sales information field is required.',
            'status.currPrefrences.package_and_shipment.required' => 'The Package & shipment field is required.',
            'status.currPrefrences.purchase_information.required' => 'The Purchase information field is required.',
            'status.currPrefrences.payable.required' => 'The Payables field is required.',
            'status.currPrefrences.top_selling_items.required' => 'The Top selling item field is required.',
            'status.currPrefrences.top_customers.required' => 'The Top customers field is required.',
            'status.currPrefrences.sales_vs_purchase.required' => 'The Sales vs purchase field is required.',
            'status.currPrefrences.sales_order_summary.required' => 'The Sales order summary field is required.',
        ];
    }
}
