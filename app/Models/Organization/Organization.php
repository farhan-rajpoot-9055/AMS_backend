<?php

namespace App\Models\Organization;

use App\Models\Contact\Contact;
use App\Models\Estimates\Estimates;
use App\Models\ImsOrganizationModulesInBooks;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Modules\ModulesPermissions;
use App\Models\PackagePlan\OrganizationPackagePlan;

use Carbon\Carbon;
use DB;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Models\Warehouse;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\SalesOrder\SalesOrder;
use App\Models\BusinessType;
use App\Models\Item\ItemAdjustment;
use App\Models\Bill\Bill;
use App\Models\Invoice\Invoice;
use App\Models\SalesReturn\CreditNotes;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\AdvancePayment\AdvancePayment;

use App\Models\FiscalYear;
use phpDocumentor\Reflection\Types\Boolean;
use function Symfony\Component\Translation\t;

class Organization extends BaseModel
{
    use SoftDeletes;

    protected $table = 'organizations';
    protected $appends = ['is_owner', 'time_zone_offset', 'has_items', 'has_contacts', 'is_shared', 'is_unshared','business_id', 'show_modal'];

    protected $fillable = [
        'name',
        'logo',
        'organization_type_id',
        'company_street',
        'company_province',
        'company_postal_code',
        'company_city',
        'country_id',
        'company_website',
        'inventory_start_date',
        'fiscal_year_id',
        'time_zone',
        'owner_id',
        'phone',
        'is_active',
        'base_currency_id',
        'primary_warehouse_id',
        'date_format',
        'date_separator',
        'primary_contact_name',
        'primary_contact_email',
        'license_no',
        'is_default',
        'platform_type',
        'created_by_platform',
        'exact_owner',
        'is_llc',
        'llc_type',
        'legal_name',
        'number_type',
        'number_value',
        'tax_form',
        'company_email',
        'language',
        'company_street_2',
        'company_address',
        'customer_address',
        'legal_address',
        'mapped_account_status'
    ];

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

     /**
     * @param $value
     * @return array|mixed
     */
    public function getCreatedByPlatformAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    /**
     * Accessor of time zone offset attribute
     *
     * @param $value
     * @return string
     */
    public function getTimeZoneOffsetAttribute($value){
       return getUtcOffset($this->time_zone);
    }

    /**
     * Accessor of has item attribute
     *
     * @param $value
     * @return string
     */
    public function getHasItemsAttribute($value)
    {
        return Item::where('organization_id', $this->id)->exists();
    }

    /**
     * Accessor of Business Id attribute
     *
     * @param $value
     * @return integer
     */
    public function getBusinessIdAttribute($value)
    {
        return str_pad($this->id, 10, '0', STR_PAD_LEFT);
    }

    /**
     * Accessor of has contact attribute
     *
     * @param $value
     * @return string
     */
    public function getHasContactsAttribute($value)
    {
        return Contact::where('organization_id', $this->id)->exists();
    }

    /**
     * Accessor of inventory start date attribute
     *
     * @param $value
     * @return string
     */
    public function getInventoryStartDateAttribute($value)
    {
        return convertTimeToUserZone($value, $this->time_zone);
    }

    public static function getOrganizationByUserId($userId = null, $currentOrgId = null, $owner = false)
    {
        $final_org = array();
        //$organizations = OrganizationUser::where('user_id', $userId)->with(['organizations'])->get();
        if(config('app.ims_integration') == true){
            $organizations = OrganizationUser::where('user_id', $userId)->with(["organizations" => function ($q) {
                $q->with(['organizationPlan', 'getCurrency','organizationPlatform']);
            }])->get();
            $organizations = $organizations->where('organizations.is_active', 1);
        }else{
            $organizations = OrganizationUser::whereRaw('not json_contains(platform_type, \'["ims"]\')')
            ->where('user_id', $userId)->with(["organizations" => function ($q) {
                $q->with(['organizationPlan', 'getCurrency','organizationPlatform']);
            }])->get();
            $organizations = $organizations->where('organizations.is_active', 1);
        }
        if ($owner) {
            $organizations = $organizations->with(['organizationPlan','getCurrency'])->where('organizations.is_owner', true);
        }

        if($organizations){
            $defaultOrg = DefaultUserOrganization::where('user_id',$userId);
            if(config('app.ims_integration') == true) {
                $defaultOrg = $defaultOrg->whereJsonContains('platform_type', config('app.platformtype_name')); //books
            }else{
                $defaultOrg = $defaultOrg->whereRaw('not json_contains(created_by_platform, \'["ims"]\')');
            }
            $defaultOrg = $defaultOrg->first();
          foreach($organizations as $organization){
              $organization['organizations']['exact_owner'] = ($organization->role_id == 1) ? true : false;
              if($defaultOrg && $organization->organizations->id == $defaultOrg->default_organization_id){
                  $organization->organizations->is_default = true;
              }else {
                  $organization->organizations->is_default = false;
              }
            $final_org[] = $organization;
          }
        }
        if(!empty($currentOrgId)){
            $data['plan_limit'] = CheckPackagePlanStatus($currentOrgId);
        }
        $data['organizations'] = $final_org;

        return $data;
        //return $organizations;
    }

    /**
     * check currency editable
     *
     * @param $organizationId
     * @return bool
     */
    public static function getCurrencyEditable($organizationId)
    {
        if (
            PurchaseOrder::where('organization_id', $organizationId)->first() ||
            SalesOrder::where('organization_id', $organizationId)->first() ||
            ItemAdjustment::where('organization_id', $organizationId)->first() ||
            Bill::where('organization_id', $organizationId)->first() ||
            Invoice::where('organization_id', $organizationId)->first() ||
            Estimates::where('organization_id', $organizationId)->first()
        ) {
            return false;
        }
        return true;
    }

    public static function getShowOnboardScreen($organizationId, $module)
    {
        switch ($module) {
            case 'item':
                if (Item::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'estimate':
                if (Estimates::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'vendor':
                if (Contact::where('organization_id', $organizationId)->where('contact_type_id', 1)->first()) {
                    return false;
                }
                break;
            case 'customer':
                if (Contact::where('organization_id', $organizationId)->where('contact_type_id', 2)->first()) {
                    return false;
                }
                break;
            case 'invoice':
                if (Invoice::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'credit_note':
                if (CreditNotes::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'bill':
                if (Bill::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'bill_payment_record':
                if (BillPaymentRecord::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'bill_payment':
                if (BillPaymentRecord::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            case 'payment-receipt':
                if (InvoicePaymentRecord::where('organization_id', $organizationId)->first() ||
                    AdvancePayment::where('organization_id', $organizationId)->first()
                ) {
                    return false;
                }
                break;
            case 'journal':
            case 'trial_balance':
            case 'ledger':
                if (Journal::where('organization_id', $organizationId)->first()) {
                    return false;
                }
                break;
            default:
                return true;
        }
        return true;
    }

    public function baseCurrency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'base_currency_id');
    }

    public function getCurrency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'base_currency_id');
    }

    public function getType()
    {
        return $this->hasOne( 'App\Models\Organization\OrganizationType', 'id', 'organization_type_id');
    }
    public function fiscalYear()
    {
        return $this->hasOne( 'App\Models\FiscalYear', 'id', 'fiscal_year_id');
    }

    public function country()
    {
        return $this->hasOne('App\Models\Country', 'id', 'country_id');
    }

    public function organizationType()
    {
        return $this->hasOne('App\Models\Organization\OrganizationType', 'id', 'organization_type_id');
    }

    public function organizationPlan(){
        return $this->hasOne('App\Models\PackagePlan\OrganizationPackagePlan', 'organization_id', 'id');
    }

    public function organizationPlatform(){
        return $this->hasOne('App\Models\Organization\OrganizationPlatform', 'organization_id', 'id');
    }

    /**
     * Sets is_owner
     */
    function getIsOwnerAttribute()
    {
        // dd( auth()->user()->id);
        // if($this->owner_id == request()->_current_user->id)
        if(isset(auth()->user()->id)) {
            if (isset(auth()->user()->id) && $this->owner_id == auth()->user()->id) {
                return true;
            }
            return false;
        }
    }

    /**
     * Sets show_modal
     */
    function getShowModalAttribute()
    {
        $module_permissions = ModulesPermissions::where('organization_id',$this->id)->get();
        $show_modal = true;
        if(count($module_permissions) > 0){
            $show_modal = $module_permissions[0]->updated_by == 'user' ? false : true;
        }
        return $show_modal;
    }

    /**
     * Sets is_owner
     */
    public function checkOwner($userId){
        if($this->owner_id == $userId){
            $this->exact_owner = true;
        }else{
            $this->exact_owner = false;
        }
    }

    /**
     * Sets is_shared
     */
    function getIsSharedAttribute()
    {
        if(isset($this->platform_type) && $this->platform_type== "ims,books")
        {
            return true;
        }
        return false;
    }
    /**
     * Sets unshare
     */
    function getIsUnsharedAttribute()
    {
        if(isset($this->platform_type) && $this->platform_type== "ims,books_deleted")
        {
            return true;
        }
        return false;
    }

    /**
     * Sets modules_permissions
     */
    public function module_permissions()
    {
        $modules = $this->hasMany('App\Models\Modules\ModulesPermissions', 'organization_id', 'id')->whereJsonContains('platform_type','books');
        if(config('constants.SHOW_OLD_ACCOUNTS')) {
            $modules->where('slug', '!=', 'accounts');
        }
      return $modules;
    }

    /**
     * Single Only Organization with $orgId,$userId
     */
    public static function getSingleOrganization($orgId,$userId = null){

        $organization = Organization::where('id', $orgId);
        if(!empty($userId)){
            $organization = $organization->where('owner_id',$userId);
        }
        return $organization->first();
    }

    /**
     * get user all organizations for right tray and manage businesses
     *
     * @param integer $userId
     * @param integer $currentOrgId
     * @param bool $owner
     * @return array
     */
    public static function getUserOrganizations($userId = null, $currentOrgId = null, $owner = false)
    {
        $all_organizations = array();
        // get user books all organizations
        $books_org = OrganizationUser::where('user_id', $userId)->with(["organizations" => function ($q) {
            $q->with(['organizationPlan', 'getCurrency','organizationPlatform'])
            ->where('organizations.is_active', 1);
            }])->where('status', 1)
            ->wherejsoncontains('platform_type',config('app.platformtype_name'));
        // if Books and IMS has shared database
        if(config('app.ims_integration') == true) {
            // get user inventory organizations in which he is owner
            $books_org = $books_org->orwhere(function($query) use ($userId){
                $query->where('role_id', 1)
                    ->wherejsoncontains('platform_type', 'ims')
                    ->where('user_id', $userId)
                    ->where('status', 1);
            });
        }
        $books_org = $books_org->get();
        if($books_org){
            $defaultOrg = DefaultUserOrganization::where('user_id',$userId)
                ->whereJsonContains('platform_type', config('app.platformtype_name'))->first();
            foreach($books_org as $key => $organization){
                if($organization->organizations){
                    $exact_owner = ($organization->role_id == 1) ? true : false;
                    $books_org[$key]['organizations']['exact_owner'] = $exact_owner;
                    $is_default = ($defaultOrg && $organization->organizations->id == $defaultOrg->default_organization_id) ? true : false;
                    $books_org[$key]['organizations']['is_default'] = $is_default;
                    $all_organizations[] = $books_org[$key];
                }
            }
        }
        if(!empty($currentOrgId)){
            $data['plan_limit'] = CheckPackagePlanStatus($currentOrgId);
        }
        $data['organizations'] = $all_organizations;
        return $data;
    }
}
