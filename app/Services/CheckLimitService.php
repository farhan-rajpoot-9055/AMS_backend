<?php

namespace App\Services;

use App\Models\Bill\Bill;
use App\Models\Contact\Contact;
use App\Models\Invite;
use App\Models\Invoice\Invoice;
use App\Models\Item\Item;
use App\Models\Organization\OrganizationUser;
use App\Models\Warehouse;

class CheckLimitService
{
    /**
     * check limit service
     *
     */
    public function checkLimit($service,$type){
        $planName = request()->get('_current_user')->current_organization_limits->name;
        $message = 'Your '.$planName.' '.$type.' limit is exceeded. Please upgrade your package plan';
        switch ($service) {
            case "warehouse":
                return $this->warehouses($message,$type);
                break;
            case "bill":
                return $this->bills($message,$type);
                break;
            case "invoice":
                return $this->invoices($message,$type);
                break;
            case "items":
                return $this->items($message,$type);
                break;
            case "contact":
                return $this->contacts($message,$type);
                break;
            // default for organization users limit
            default:
                return $this->default($message,$type);
                break;
        }
    }

    public function warehouses($message, $type) {
        $limit = request()->get('_current_user')->current_organization_limits->warehouses_limit ?? 2;
        $wareHouses = Warehouse::where(['organization_id' => request()->get('_current_user')->current_organization_id, 'is_active' => true])->count();
        if($type != 'create') {
            if($wareHouses <= $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        } else {
            if($wareHouses < $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        }
    }

    public function bills($message, $type){
        $limit = request()->get('_current_user')->current_organization_limits->bills_limit ?? 15;
        $bills = Bill::where(['organization_id' => request()->get('_current_user')->current_organization_id])
            ->whereBetween( 'created_at', [ request()->get('_current_user')->current_organization_limits->month_start, request()->get('_current_user')->current_organization_limits->month_end])
            ->withTrashed()->count();
        if($type != 'create') {
            if($bills <= $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        } else {
            if($bills < $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        }
    }

    public function invoices($message, $type){
        $limit = request()->get('_current_user')->current_organization_limits->invoices_limit ?? 15;
        $invoices = Invoice::where(['organization_id' => request()->get('_current_user')->current_organization_id])
            ->whereBetween( 'created_at', [ request()->get('_current_user')->current_organization_limits->month_start, request()->get('_current_user')->current_organization_limits->month_end])
            ->withTrashed()->count();
        //var_dump(request()->get('_current_user')->current_organization_limits->month_start,request()->get('_current_user')->current_organization_limits->month_end,request()->get('_current_user')->current_organization_id);
        //dd($invoices);
        if($type != 'create') {
            if($invoices <= $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        } else {
            if($invoices < $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        }
    }

    public function items($message, $type){
        if(request()->get('_current_user')->current_organization_limits->items_limit) {
            $limit = request()->get('_current_user')->current_organization_limits->items_limit ?? 500;
            $items = Item::where(['organization_id' => request()->get('_current_user')->current_organization_id])
                //->whereBetween( 'created_at', [ request()->get('_current_user')->current_organization_limits->month_start, request()->get('_current_user')->current_organization_limits->month_end])
                ->withTrashed()->count();
            //dd($items,request()->get('_current_user')->current_organization_limits->month_start,request()->get('_current_user')->current_organization_limits->month_end,request()->get('_current_user')->current_organization_id);
            if($type != 'create') {
                if($items <= $limit) {
                    return ['status' => true];
                }else {
                    return ['message' => $message, 'status' => false];
                }
            } else {
                if($items < $limit) {
                    return ['status' => true];
                }else {
                    return ['message' => $message, 'status' => false];
                }
            }
        } else {
            return ['status' => true];
        }
    }

    public function contacts($message, $type){
        if(request()->get('_current_user')->current_organization_limits->contacts_limit) {
            $limit = request()->get('_current_user')->current_organization_limits->contacts_limit ?? 500;
            $contacts = Contact::where(['organization_id' => request()->get('_current_user')->current_organization_id])
                //->whereBetween( 'created_at', [ request()->get('_current_user')->current_organization_limits->month_start, request()->get('_current_user')->current_organization_limits->month_end])
                ->withTrashed()->count();
            //dd($contacts);
            if($type != 'create') {
                if($contacts <= $limit) {
                    return ['status' => true];
                }else {
                    return ['message' => $message, 'status' => false];
                }
            } else {
                if($contacts < $limit) {
                    return ['status' => true];
                }else {
                    return ['message' => $message, 'status' => false];
                }
            }
        } else {
            return ['status' => true];
        }
    }

    public function default($message, $type){
        $limit = request()->get('_current_user')->current_organization_limits->organization_users_limit ?? 2;
        //$users = OrganizationUser::where(['organization_id' => request()->get('_current_user')->current_organization_id])->withTrashed()->count();
        $users = OrganizationUser::where(['organization_id' => request()->get('_current_user')->current_organization_id])->count();
        if($type == 'active') {
            $activeUsers = OrganizationUser::where(['organization_id' => request()->get('_current_user')->current_organization_id, 'status' => 1])->count();
            if($activeUsers < $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        } else if($type != 'create') {
            if($users <= $limit) {
                return ['status' => true];
            }else {
                return ['message' => $message, 'status' => false];
            }
        } else {
            if($users < $limit) {
                return ['status' => true];
            }else {
                $inviteUsers = Invite::where(['organization_id' => request()->get('_current_user')->current_organization_id, 'has_joined' => 0])->get();
                foreach ($inviteUsers as $inviteUser) {
                    $inviteUser->delete();
                }
                return ['message' => $message, 'status' => false];
            }
        }
    }
}
