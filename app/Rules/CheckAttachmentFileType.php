<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class CheckAttachmentFileType implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        // If it's a single file, wrap it in an arra
        if ($value instanceof \Illuminate\Http\UploadedFile) {
            $value = [$value];
        }
        $validFileTypes = ['png','jpg','jpeg','doc','docx','csv','txt','pdf'];
        foreach ($value as $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $fileType = $file->getClientOriginalExtension();
                if(!in_array($fileType, $validFileTypes)){
                    return false;
                }
            } else {
                return false;
            }
        }
        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG, .DOC, CSV, and .PDF';
    }
}
