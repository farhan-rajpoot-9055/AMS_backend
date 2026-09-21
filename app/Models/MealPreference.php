<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class MealPreference extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'meal_preferences';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder'
    ];

    /**
     * Find meal preference id for a specific organization
     *
     * @param  integer $mealPreferenceId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($mealPreferenceId, $organizationId)
    {
        return self::where('id', $mealPreferenceId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultMealPreferences()
    {
        return [
            [
                
                'name' => 'None'
            ],
            [
                
                'name' => 'Asian Vegetarian Meal'
            ],
            [
                
                'name' => 'Vegetarian Meal (non-dairy)'
            ],
            [
                
                'name' => 'Vegetarian Meal (lacto-ovo)'
            ],
            [
                
                'name' => 'Vegetarian Jain Meal'
            ],
            [
                
                'name' => 'Baby Meal'
            ],
            [
                
                'name' => 'Child Meal'
            ],
            [
                
                'name' => 'Diabetic Meal'
            ],
            [
                
                'name' => 'Bland Meal'
            ],
            [
                
                'name' => 'Fruit Platter'
            ],
            [
                
                'name' => 'Gluten-free Meal'
            ],
            [
                
                'name' => 'Hindu (Non-Vegetarian) Meal'
            ],
            [
                
                'name' => 'Kosher Meal'
            ],
            [
                
                'name' => 'Muslim Meal'
            ],
            [
                
                'name' => 'Low cholesterol/ Low Fat Meal'
            ],
            [
                
                'name' => 'Low Sodium Meal (no salt)'
            ],
            [
                
                'name' => 'Non-Lactose Meal'
            ],
            [
                
                'name' => 'Low Calories Mealr'
            ]
        ];
    }
}
