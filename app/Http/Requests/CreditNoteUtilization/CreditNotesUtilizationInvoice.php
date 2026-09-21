<?php

namespace App\Http\Requests\CreditNoteUtilization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreditNotesUtilizationInvoice extends FormRequest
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
            /*'invoiceId' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('invoices', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('deleted_at', null);
                })
            ],*/
            'creditNotesList' => 'required|array',
            /*'creditNotesList.*.credit_note_id' => [
                'required',
                'integer'
            ],
            'creditNotesList.*.credit_note_no' => ['string'],
            'creditNotesList.*.used_credits' => 'bail|required|numeric',*/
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
            'creditNotesList.*.used_credits.gt' => 'amount to credit has to be positive and greater than 0',
            //'credit_notes.*.rate.gt' => 'Rate has to be positive and greater than 0',
            'creditNotesList.*.id.exists' => 'credit note not exist',
            //'credit_notes.after_or_equal' => 'Expected shipment date can not be set before order date.',
        ];
    }
}
