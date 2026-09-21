<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Item\ItemImageUpdateValidate;
// use Symfony\Component\Console\Input\Input;
//use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Request;

class ItemImageUpdateRequest extends FormRequest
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
            'upload_images' => [
                'nullable',
                'array',
                //'max:5',
                'max:1',
                new ItemImageUpdateValidate(Request::input('images'))
            ],
            'upload_images.*' => [
                'file',
                'max:5120',
                'mimes:png,jpg,jpeg'
                
            ],
            'images' => [
                'array',
                'nullable'
            ],
            'images.*' => [
                'string'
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
            'upload_images.*.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG and .webP',
            'upload_images.*.max' => 'Image should be less than the allowed maximum Size i.e 5 MB',
            'upload_images.max' => 'Only allowed quantity (i.e 1 image) is allowed to be uploaded',
        ];
    }
}
