<?php

namespace App\Http\Requests\Role;

use App\Rules\Role\RoleUpdateSalesPersonValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleFormRequest extends FormRequest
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
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function getValidatorInstance()
    {
        $validator = parent::getValidatorInstance();

        /*$validator->sometimes('sales_person', new RoleUpdateSalesPersonValidation($this->route('id')),
             function ($input) {
                 return !empty($input->sales_person);
             });*/

        $validator->sometimes('slug', new RoleUpdateSalesPersonValidation($this->route('id')),
            function ($input) {
                return !empty($input->slug);
            });
        return $validator;
    }


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('roles', 'name')->ignore($this->route('id'))->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereJsonContains('platform_type', config('app.platformtype_name'));
                    $query->whereNull('deleted_at');
                })
            ],
            'sales_person' => [
                'nullable',
                'boolean'
            ],
            'slug' => [
                'nullable',
                'string',
                'max:200'
            ],
            'permissions' => [
                'required',
                'array'
            ],
        ];
    }
}
