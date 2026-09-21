<?php

namespace App\Http\Requests\Attachment;

use App\Rules\CheckAttachmentFileType;
use Illuminate\Foundation\Http\FormRequest;

class AttachmentCreateRequest extends FormRequest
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
            'subjectId' => [
                'required',
                'integer',
            ],
            'files' => [
                'required',
                'array',
                'max:5',
                'min:1',
                new CheckAttachmentFileType()
            ],
            'files.*' => [
                'file',
                'max:5120',
                //'mimes:png,jpg,jpeg,doc,docx,csv,txt,pdf'
            ],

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
            'subjectId' => 'subject_id is not valid',
            'files.*.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG, .DOC, CSV, and .PDF ',
            'files.*.max' => 'Attachment should be less than the allowed maximum Size i.e 5 MB',
            'files.max' => 'Only allowed quantity (i.e 5 attachments) are allowed to be uploaded',
            'files.min' => 'Atleast 1 attachment is required',
        ];
    }
}
