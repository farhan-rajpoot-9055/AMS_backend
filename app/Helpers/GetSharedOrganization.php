<?php
function GetSharedOrganization($userId, $organizationId )
{
    $organizationUsers = \App\Models\Organization\OrganizationUser::where('user_id',$userId)
        ->where('organization_id',$organizationId)
        ->where(function($query){
            $query->WhereJsonContains('platform_type', config('app.ims')) //ims
                ->orWhereJsonContains('platform_type', config('app.platformtype_name')) //books
                ->whereRaw('not json_contains(platform_type, \'["books_deleted"]\')');
        })->whereRaw('not json_contains(platform_type, \'["books_deleted"]\')')->first();

    $checkOrganization = \App\Models\Organization\Organization::
    where('id',$organizationUsers->organization_id)
        ->first();

    if((in_array('books', explode(",", $checkOrganization->platform_type))) &&
        in_array('ims', explode(",", $checkOrganization->platform_type))
    ){
        return true;
    }else{
        return false;
    }
}