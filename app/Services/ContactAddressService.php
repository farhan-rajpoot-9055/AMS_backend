<?php

namespace App\Services;

use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Country;

class ContactAddressService
{
    private $activityLogService;
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }
    /**
     * Get all contact addresses
     *
     * @param integer $contactId
     * @param null|integer $view
     * @return mixed
     */
    public function list($contactId, $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        $result = ContactAddress::where('contact_id', $contactId)
            ->where('organization_id', $organizationId)
            ->orderByRaw('FIELD(address_type, "billing", "shipping", "additional")');

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Get create data for contact addresses creation
     *
     * @param integer $contactId
     * @return array
     */
    public function getCreateData($contactId)
    {
        if (!Contact::exists($contactId, request()->_current_user->current_organization_id)) {
            abort(404, 'Contact not found.');
        }

        return [
            'countries' => Country::all()
        ];
    }

    /**
     * Create a contact address
     *
     * @param array $data
     * @param integer $contactId
     * @return mixed
     */
    public function store($data, $contactId)
    {
        if (!Contact::exists($contactId, request()->_current_user->current_organization_id)) {
            abort(404, 'Contact not found.');
        }

        if (in_array($data['address_type'], ['billing', 'shipping'])
            && ContactAddress::where('contact_id', $contactId)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->where('address_type', $data['address_type'])
                ->exists()) {
            abort(422, ucfirst($data['address_type']) . ' address already exist');
        }

        $address = ContactAddress::create(
            [
                'address_type' => $data['address_type'],
                'attention' => $data['attention'],
                'street' => $data['street'],
                'street_2' => isset($data['street_2']) ? $data['street_2'] : "",
                'country_id' => isset($data['country_id']) ? $data['country_id'] : null,
                'city' => isset($data['city']) ? $data['city'] : null,
                'state' => isset($data['state']) ? $data['state'] : null,
                'zip_code' => isset($data['zip_code']) ? $data['zip_code'] : null,
                'fax' => isset($data['fax']) ? $data['fax'] : null,
                'phone' => isset($data['phone']) ? $data['phone'] : null,
                'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
                'contact_id' => $contactId,
                'created_by' => request()->_current_user->id,
                'organization_id' => request()->_current_user->current_organization_id,
                'platform_type' => config('app.platform_type'),
            ]
        );
        $this->activityLogService->store(
        'Contact Address created',
        'created',
        $contactId,
        'contact_address',
        'Contact Address '.$address->id.' created',
        'Contact Address'
    );
        if($address){
            $address = ContactAddress::where('contact_id', $contactId)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->get();
        }
        return $address;
    }

    /**
     * Get a contact address
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return mixed
     */
    public function show($contactId, $contactAddressId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        if (!ContactAddress::exists($contactId, $contactAddressId, $organizationId)) {
            abort(404, 'Contact address ID not found for the contact.');
        }

        return ContactAddress::where('id', $contactAddressId)
            ->where('organization_id', $organizationId)
            ->first();
    }

    /**
     * Get required data for contact address edit
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return mixed
     */
    public function getEditData($contactId, $contactAddressId)
    {
        return [
            'contact_address' => $this->show($contactId, $contactAddressId),
            'countries' => Country::all()
        ];
    }

    /**
     * Update a contact address
     *
     * @param array $data
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return mixed
     */
    public function update($data, $contactId, $contactAddressId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        if (!ContactAddress::exists($contactId, $contactAddressId, $organizationId)) {
            abort(404, 'Contact address ID not found for the contact.');
        }

        $update = [
            'attention' => isset($data['attention']) ? $data['attention'] : null,
            'street' => isset($data['street']) ? $data['street'] : null,
            'street_2' => isset($data['street_2']) ? $data['street_2'] : null,
            'country_id' => isset($data['country_id']) ? $data['country_id'] : null,
            'city' => isset($data['city']) ? $data['city'] : null,
            'state' => isset($data['state']) ? $data['state'] : null,
            'zip_code' => isset($data['zip_code']) ? $data['zip_code'] : null,
            'fax' => isset($data['fax']) ? $data['fax'] : null,
            'phone' => isset($data['phone']) ? $data['phone'] : null,
        ];
        $address = ContactAddress::where('id', $contactAddressId)->where('organization_id', $organizationId)->first();
        $address->update($update);
        $this->activityLogService->store(
            'Contact Address updated',
            'updated',
            $contactId,
            'contact_address',
            'Contact Address '.$address->id.' updated',
            'Contact Address'
        );
        if($address){
            $address = ContactAddress::where('contact_id', $contactId)
                ->where('organization_id', $organizationId)
                ->get();
        }
        return $address;
    }

    /**
     * Delete a contact address
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return mixed
     */
    public function destroy($contactId, $contactAddressId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        if (!ContactAddress::exists($contactId, $contactAddressId, $organizationId)) {
            abort(404, 'Contact address ID not found for the contact.');
        }

        $this->activityLogService->store(
            'Contact Address deleted',
            'deleted',
            $contactId,
            'contact_address',
            'Contact Address '.$contactAddressId.' deleted',
            'Contact Address'
        );
        $deleteContactAAddress = ContactAddress::where('id', $contactAddressId)
            ->where('organization_id', $organizationId)
            ->delete();
        if($deleteContactAAddress){
            $deleteContactAAddress = ContactAddress::where('contact_id', $contactId)
                ->where('organization_id', $organizationId)
                ->get();
        }
        return $deleteContactAAddress;
    }

    /**
     * Delete all contact addresses of a contact
     *
     * @param integer $contactId
     * @return mixed
     */
    public function destroyByContactId($contactId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        return ContactAddress::where('contact_id', $contactId)
            ->where('organization_id', $organizationId)
            ->delete();
    }

    /**
     * Mark additional address as billing or shipping address
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @param string $markType
     * @return bool
     */
    public function markAs($contactId, $contactAddressId, $markType)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        if (!ContactAddress::exists($contactId, $contactAddressId, $organizationId)) {
            abort(404, 'Contact address ID not found for the contact.');
        }

        if (!in_array($markType, ['billing', 'shipping'])) {
            abort(422, 'Invalid mark type');
        }

        $additionalAddress = ContactAddress::where('id', $contactAddressId)
            ->where('organization_id', $organizationId)
            ->where('address_type', 'additional')
            ->first();

        if (!$additionalAddress) {
            abort(422, 'Invalid additional address');
        }

        $additionalAddress->address_type = $markType;

        $address = ContactAddress::where('contact_id', $additionalAddress->contact_id)
            ->where('organization_id', $organizationId)
            ->where('address_type', $markType)
            ->first();

        if (!$address) {
            $additionalAddress->save();
            return true;
        }

        $address->address_type = 'additional';

        $additionalAddress->save();
        $address->save();

        return true;
    }

    /**
     * Force delete billing and shipping address of a contact
     *
     * @param integer $contactId
     * @return mixed
     */
    public function forceDeleteBillingAndShippingAddress($contactId)
    {
        return ContactAddress::where('contact_id', $contactId)
            ->whereIn('address_type', ['billing', 'shipping'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->forceDelete();
    }

}
