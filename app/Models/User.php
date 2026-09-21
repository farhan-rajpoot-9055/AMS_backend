<?php

namespace App\Models;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Invoice\InvoiceTerm;
use App\Models\Item\Item;
use App\Models\Item\ItemAdjustment;
use App\Models\Modules\ModulesPermissions;
use App\Models\Organization\Organization;
use App\Models\Package\Shipment;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\Receive\Receive;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditRefund;
use App\Models\SalesReturn\ReturnReceives;
use App\Models\SalesReturn\SaleReturn;
use App\Scopes\PlatformType;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Concerns\UuidTrait;
use App\Models\Organization\OrganizationUser;
use App\Models\PackagePlan\OrganizationPackagePlan;

class User extends Authenticatable
{
    use HasFactory, Notifiable, UuidTrait, HasRoles;

    const SIGN_IN_LOG_SUBJECT = 'sign_in';
    const SIGN_IN_LOG_SSO_SUBJECT = 'sign_in_from_sso';
    const SIGN_UP_LOG_SUBJECT = 'sign_up';
    const SIGN_OUT_LOG_SUBJECT = 'sign_out';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'confirm_token',
        'confirm_token_date',
        'user_status',
        'basic_role_id',
        'user_active',
        'platform_type',
        'created_by_platform'
    ];

    protected $appends = ['current_organization_id', 'current_organization_limits', 'users_organizations', 'module_permission_active'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'login_status', 'login_time'
    ];
    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
//        static::addGlobalScope(new PlatformType);
    }
    /**
     * Set the user's password.
     *
     * @param string $value
     * @return void
     */
    /*public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = Hash::make($value);
    }*/

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'id' => 'integer',
    ];

    protected $keyType = 'string';
    public $incrementing = true;

    public function getCreatedAtFormattedAttribute()
    {
        return Carbon::parse($this->attributes['created_at'])->format('d, M Y H:i:s');
    }

    public function getUpdatedAtFormattedAttribute()
    {
        return Carbon::parse($this->attributes['updated_at'])->format('d, M Y H:i:s');
    }

    public function getVerifiedAtFormattedAttribute()
    {
        return Carbon::parse($this->attributes['email_verified_at'])->format('d, M Y H:i:s');
    }

    public function getShowEditRemoveBtnAttribute()
    {
        if (($this->id == auth()->user()->id) or $this->hasRole(\App\Models\Role::ADMIN)) {
            return false;
        }

        return true;
    }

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
     * Returns the current Module Permission attribute
     *
     * @return true|boolean
     */
    public function getModulePermissionActiveAttribute()
    {
        return config('app.module_permission');
    }

    /**
     * Returns the current organization id attribute
     *
     * @return null|integer
     */
    public function getCurrentOrganizationIdAttribute()
    {
        if (isset(request()->get('_current_user')->id) && request()->get('_current_user')->id != $this->id) {
            return null;
        }
        // get organization id from header
        $organizationId = request()->header('organization');
        if($organizationId) {
            // check if user is active user of that organization
            $checkUser = OrganizationUser::where('user_id', $this->id)
                ->where(['organization_id'=>$organizationId, 'status'=>1])
                ->whereJsonContains('platform_type', config('app.platformtype_name'))
                ->whereRaw('not json_contains(platform_type, \'["books_deleted"]\')')
                ->first();
            // if user is valid and orgHeader is > 0, user is active user
            if($checkUser) {
                $orgHeader = (int) $organizationId;
                return ($orgHeader > 0) ? $orgHeader : null;
            }
        }
        // get user current organization id
        $initialCurrentOrganization = (int) $this->getInitialCurrentOrganization();
        return ($initialCurrentOrganization > 0) ? $initialCurrentOrganization : null;
    }

    /**
     * Returns the current organization limits attribute
     *
     * @return null|integer
     */
    public function getCurrentOrganizationLimitsAttribute()
    {
        $start_time = date('Y-m-01');
        $expire = date('Y-m-t');
        $organizationId = request()->header('organization');
        $package = [
            'slug' => 'free',
            'warehouses_limit' => 2,
            'organization_users_limit' => 2,
            'invoices_limit' => 15,
            'bills_limit' => 15,
            'items_limit' => 500,
            'contacts_limit' => 500,
            'start_time' => $start_time.' 00:00:00',
            'expire_time' => $expire.' 23:59:59',
            'month_start' => $expire.' 23:59:59',
            'month_end' => $expire.' 23:59:59',
        ];
        if($organizationId) {
            $organizationPackage = OrganizationPackagePlan::select
            ('name','slug','warehouses_limit','organization_users_limit','invoices_limit','bills_limit','items_limit','contacts_limit','expire_time','start_time','month_start','month_end')
              ->where('organization_id','=', $organizationId)->first();
            if($organizationPackage) {
                return $organizationPackage;
            } else {
                return $package;
            }
        }
        return $package;
    }

    /**
     * Updates the default organization id of user
     *
     * @param $organizationId
     */
    public function setDefaultOrganization($organizationId)
    {
        $this->default_organization_id = $organizationId;
        $this->save();
    }

    /**
     * Returns the initial current organization
     *
     * @return mixed|null
     */
    public function getInitialCurrentOrganization()
    {
        // check if user had default organization
        $userDefaultOrganization = $this->default_org;
        if($userDefaultOrganization){
            $userDefaultOrganization = $userDefaultOrganization->toArray();
            return $userDefaultOrganization['default_organization_id'];
        }
        // get user all organizations
        $userOrganizations = $this->organizations;
        if (count($userOrganizations) > 0) {
            foreach ($userOrganizations as $userOrganization) {
                // check if user is active and organization is also active then return organizationId as current_organization_id
                if ($userOrganization['status'] == 1 && (isset($userOrganization->organizations) && $userOrganization->organizations->is_active == 1)) {
                    return $userOrganization['organization_id'];
                }
            }
        }
        return null;
    }

    /**
     * Returns the organizations of user from organization user pivot
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function organizations()
    {
        $organizations = $this->hasMany('App\Models\Organization\OrganizationUser')->whereJsonContains('platform_type', config('app.platformtype_name'))
        ->with(["organizations"]);
        // this will implemented when unshared the shared organization
        $organizations = $organizations->whereRaw('not json_contains(platform_type, \'["books_deleted"]\')');
        return $organizations;
    }

    public function default_org(){
        return $this->hasOne('App\Models\Organization\DefaultUserOrganization')->whereJsonContains('platform_type', config('app.platformtype_name')); //books
    }

    public static function checkUserOrganization($userId,$orgId){
        return OrganizationUser::where('user_id', $userId)
            ->where('organization_id', $orgId)
            ->where('status', 1)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->first();
    }

    public static function CheckIfUserExistsInTheOrganization($id)
    {
        return OrganizationUser::where('user_id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->exists();
    }
    public static function CheckUserExistsInOrganization($userId,$orgId)
    {
        return OrganizationUser::where('user_id', $userId)
            ->where('organization_id', $orgId)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->exists();
    }

    /**
     * Logs the activity of an user
     *
     * @param $id
     * @param $subject
     * @param $org_id
     * @param $desc
     */
    public static function logActivity($id, $subject, $org_id = null, $desc=null)
    {
        /*if (App::environment('testing')) {
            return;
        }*/
        ActivityLog::create([
            'title' => 'User Activities',
            'description' => ($desc) ? $desc . ' '.json_encode(['ip' => request()->getClientIp()]) : json_encode(['ip' => request()->getClientIp()]),
            'subject_id' => $id,
            'subject' => $subject,
            'type' => $subject,
            'organization_id' => $org_id,
            'model_key' => $id,
            'model_name' => "User",
        ]);
    }

    /**
     * Returns the Users organizations
     *
     * @return array
     */
    public function getUsersOrganizationsAttribute()
    {
        $userId = $this->id;
        $organizationUsers = OrganizationUser::where('user_id', $userId)->where('status', 1)
            ->with(["organizations" => function ($q) {
                $q->where('organizations.is_active', 1);
            }])
            ->wherejsoncontains('platform_type',config('app.platformtype_name'));
        // if Books and IMS has shared database
        if(config('app.ims_integration') == true) {
            // get user inventory organizations in which he is owner
            $organizationUsers = $organizationUsers->orwhere(function($query) use ($userId){
                $query->where('role_id', 1)
                    ->wherejsoncontains('platform_type', 'ims')
                    ->where('user_id', $userId)
                    ->where('status', 1);
            });
        }
        $organizationUsers = $organizationUsers->get();
        $organizations = [];
        foreach ($organizationUsers as $key => $organization){
            if($organization->organizations) {
                $organization->organizations->checkOwner((int)$userId);
                $organizations[] = $organizationUsers[$key]->organizations;
            }
        }
        return $organizations;
    }
    public static function hasTransaction($userId, $orgId){
        if (
            Contact::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Item::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || ItemAdjustment::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || SalesOrder::where(function($query) use ($userId){
                $query->where('created_by', $userId)
                    ->orwhere('sales_person_id', $userId);
            })
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Invoice::where(function($query) use ($userId){
                $query->where('created_by', $userId)
                    ->orwhere('sales_person_id', $userId);
            })
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || AdvancePayment::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || PaymentRefund::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || InvoicePaymentRecord::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || InvoiceTerm::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Shipment::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || PurchaseOrder::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Bill::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || BillPaymentRecord::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Receive::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || CreditNotes::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || SaleReturn::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || ReturnReceives::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || CreditRefund::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Tax::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || DeliveryMethod::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || PaymentMode::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
            || Warehouse::where('created_by', $userId)
                ->where('organization_id', $orgId)
                ->whereNull('deleted_at')
                ->exists()
        ) {
            return true;
        }

        return false;

    }
}
