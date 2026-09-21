<?php

namespace App\Http\Requests;

use App\Rules\CheckAttachmentFileType;
use App\Rules\TotalUploadSize;
use Illuminate\Foundation\Http\FormRequest;

class SendMailRequest extends FormRequest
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
        //dd($this->files);
        return [
            'email' => 'required',
            'subject' => 'nullable|string|max:255',
            'cc' => 'nullable|array',
            'cc.*' => 'nullable|email',
            'body' => 'nullable|string',
            'files' => [
                'nullable',
                'array',
                'max:5',
                new TotalUploadSize(25 * 1024 * 1024),
                new CheckAttachmentFileType()
            ],
            'files.*' => [
                'file',
                //'mimetypes:png,jpg,jpeg,doc,docx,csv,txt,pdf,application/pdf'
                //'mimes:png,jpg,jpeg,doc,docx,csv,txt'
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
            //'mimes' => 'File Type must be in txt,doc,docx,pdf,xls,csv,rtf,xml,epub,png,jpg,jpeg,bmp',
            //'files.*.mimetypes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG, .DOC, CSV, and .PDF ',
            //'files.*.max' => 'Attachment should be less than the allowed maximum Size i.e 5 MB',
            'files.max' => 'Only allowed quantity (i.e 5 attachments) are allowed to be uploaded',
        ];
    }
}
