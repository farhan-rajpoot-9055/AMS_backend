<?php
    namespace App\Models\Concerns;

    use Facades\Str;

    trait UuidTrait
    {
        protected static function boot()
        {
            parent::boot();
            static::creating(function ($model) {
                $model->incrementing = true;
                $model->keyType = 'string';
                //$model->{$model->getKeyName()} = Str::orderedUuid()->toString();
            });
        }

        public function getIncrementing()
        {
            return true;
        }
        
        public function getKeyType()
        {
            return 'string';
        }
    }