<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrganizationType extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    //public $timestamps = false;
    protected $table = 'organization_types';

    protected $fillable = ['label', 'description', 'is_active', 'created_by'];

    public static function defaultOrganizationTypes()
    {
        return [
            ['label' => 'Web Services'],
            ['label' => 'Video Game'],
            ['label' => 'Utilities'],
            ['label' => 'Travel'],
            ['label' => 'Transportation'],
            ['label' => 'Tourism'],
            ['label' => 'Telecommunications'],
            ['label' => 'Technology'],
            ['label' => 'Sports'],
            [ 'label' => 'Service'],
            [ 'label' => 'Retail'],
            [ 'label' => 'Real Estate'],
            [ 'label' => 'Publishing'],
            [ 'label' => 'Public Relations'],
            [ 'label' => 'Public Administration'],
            [ 'label' => 'Pharmaceutical'],
            [ 'label' => 'Music'],
            [ 'label' => 'Motion Pictures & Video'],
            [ 'label' => 'Medical Devices & Supplies'],
            [ 'label' => 'Media & Broadcasting'],
            [ 'label' => 'Manufacturing'],
            [ 'label' => 'Legal Services'],
            [ 'label' => 'Journalism & News'],
            [ 'label' => 'Insurance'],
            [ 'label' => 'Information Technology'],
            [ 'label' => 'Information'],
            [ 'label' => 'Health'],
            [ 'label' => 'Food & Beverage'],
            [ 'label' => 'Fine Arts'],
            [ 'label' => 'Financial Services'],
            [ 'label' => 'Fashion'],
            [ 'label' => 'Entertainment & Recreation'],
            [ 'label' => 'Energy'],
            [ 'label' => 'Employment'],
            [ 'label' => 'Electronics'],
            [ 'label' => 'Education'],
            [ 'label' => 'Consumer Products'],
            [ 'label' => 'Consulting'],
            [ 'label' => 'Construction'],
            [ 'label' => 'Computer'],
            [ 'label' => 'Communications'],
            [ 'label' => 'Chemical'],
            [ 'label' => 'Biotechnology'],
            [ 'label' => 'Beauty & Cosmetics'],
            [ 'label' => 'Banking'],
            [ 'label' => 'Auto'],
            [ 'label' => 'Apparel & Accessories'],
            [ 'label' => 'Air Transportation'],
            [ 'label' => 'Agriculture & Agribusiness'],
            [ 'label' => 'Aerospace'],
            [ 'label' => 'Advertising'],
            [ 'label' => 'Accounting'],
            [ 'label' => 'Accommodations'],
            [ 'label' => 'Writers'],
            [ 'label' => 'Web Development'],
            [ 'label' => 'Web Designing'],
            [ 'label' => 'Hospitality'],
            [ 'label' => 'Non-Profit'],
            [ 'label' => 'Mining and Logistics'],
            [ 'label' => 'Marketing'],
            [ 'label' => 'Internal'],
            [ 'label' => 'Interior Design'],
            [ 'label' => 'Government'],
            [ 'label' => 'Gaming'],
            [ 'label' => 'Engineering'],
            [ 'label' => 'Automotive'],
            [ 'label' => 'Art and Design'],
            [ 'label' => 'Agency or Sales House'],
            [ 'label' => 'Other']
        ];
    }
}
