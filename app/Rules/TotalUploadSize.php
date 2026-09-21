<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class TotalUploadSize implements Rule
{
    protected $maxTotalSize;

    /**
     * Create a new rule instance.
     *
     * @param $maxTotalSize
     * @return void
     */
    public function __construct($maxTotalSize)
    {
        $this->maxTotalSize = $maxTotalSize;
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
        $totalSize = 0;

        foreach ($value as $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $totalSize += $file->getSize();
            } else {
                return false;
            }
        }

        return $totalSize <= $this->maxTotalSize;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Attachment should be less than the allowed maximum Size i.e ' . $this->maxTotalSize / 1024 / 1024 . ' MB.';
    }
}
