<?php

namespace App\Services;

use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Services\ActivityLogService;

class ContactPersonService
{
    private $activityLogService;
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }
    /**
     * Get all contact person
     *
     * @param integer $contactId
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function list($contactId, $sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(422, 'Contact not found.');
        }

        $result = ContactPerson::where('contact_id', $contactId)
            ->where('organization_id', $organizationId)
            ->orderBy($sortBy, $orderBy);

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Create a contact person
     *
     * @param array $data
     * @param integer $contactId
     * @return mixed
     */
    public function store($data, $contactId)
    {
        if (!Contact::exists($contactId, request()->_current_user->current_organization_id)) {
            abort(422, 'Contact not found.');
        }

        $contactPerson = ContactPerson::create(
            [
                'contact_id' => $contactId,
                'salutation' => isset($data['salutation']) ? $data['salutation'] : null,
                'first_name' => $data['first_name'],
                'last_name' => isset($data['last_name']) ? $data['last_name'] : null,
                'email' => isset($data['email']) ? $data['email'] : null,
                'work_phone' => isset($data['work_phone']) ? $data['work_phone'] : null,
                'mobile' => isset($data['mobile']) ? $data['mobile'] : null,
                'skype' => isset($data['skype']) ? $data['skype'] : null,
                'designation' => isset($data['designation']) ? $data['designation'] : null,
                'department' => isset($data['department']) ? $data['department'] : null,
                'organization_id' => request()->_current_user->current_organization_id,
                'created_by' => request()->_current_user->id,
                'platform_type' => config('app.platform_type')
            ]
        );
        $this->activityLogService->store(
            'Contact Person created',
            'created',
            $contactPerson->id,
            'contact_person',
            'Contact Person '.$contactPerson->first_name.' created',
            'Contact Person'
        );
        if($contactPerson){
            $contactPerson = ContactPerson::where('contact_id', $contactId)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->get();
        }
        return $contactPerson;
    }

    /**
     * Get a contact person
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return mixed
     */
    public function show($contactId, $contactPersonId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(422, 'Contact not found.');
        }

        if (!ContactPerson::exists($contactId, $contactPersonId, $organizationId)) {
            abort(422, 'Contact person ID not found for the contact.');
        }

        return ContactPerson::where('id', $contactPersonId)
        ->where('organization_id', $organizationId)
        ->first();
    }

    /**
     * Get required data for contact person edit
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return mixed
     */
    public function getEditData($contactId, $contactPersonId)
    {
        return $this->show($contactId, $contactPersonId);
    }

    /**
     * Update a contact person
     *
     * @param array $data
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return mixed
     */
    public function update($data, $contactId, $contactPersonId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(422, 'Contact not found.');
        }

        if (!ContactPerson::exists($contactId, $contactPersonId, $organizationId)) {
            abort(422, 'Contact person ID not found for the contact.');
        }

        $update = [
            'salutation' => isset($data['salutation']) ? $data['salutation'] : null,
            'first_name' => $data['first_name'],
            'last_name' => isset($data['last_name']) ? $data['last_name'] : null,
            'email' => isset($data['email']) ? $data['email'] : null,
            'work_phone' => isset($data['work_phone']) ? $data['work_phone'] : null,
            'mobile' => isset($data['mobile']) ? $data['mobile'] : null,
            'skype' => isset($data['skype']) ? $data['skype'] : null,
            'designation' => isset($data['designation']) ? $data['designation'] : null,
            'department' => isset($data['department']) ? $data['department'] : null,
        ];
        $contactPerson = ContactPerson::where('id', $contactPersonId)->where('organization_id', $organizationId)->first();
        $contactPerson->update($update);
        $this->activityLogService->store(
            'Contact Person updated',
            'updated',
            $contactPersonId,
            'contact_person',
            'Contact Person '.$contactPerson->first_name.' updated',
            'Contact Person'
        );
        if($contactPerson){
            $contactPerson = ContactPerson::where('contact_id', $contactId)
                ->where('organization_id', $organizationId)
                ->get();
        }
        return $contactPerson;
    }

    /**
     * Delete a contact person
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return mixed
     */
    public function destroy($contactId, $contactPersonId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(422, 'Contact not found.');
        }

        if (!ContactPerson::exists($contactId, $contactPersonId, $organizationId)) {
            abort(422, 'Contact person ID not found for the contact.');
        }
        $this->activityLogService->store(
            'Contact Person deleted',
            'deleted',
            $contactId,
            'contact_person',
            'Contact Person deleted',
            'Contact Person'
        );
        $deleteContactPerson = ContactPerson::where('id', $contactPersonId)
            ->where('organization_id', $organizationId)
            ->delete();
        if($deleteContactPerson){
            $deleteContactPerson = ContactPerson::where('contact_id', $contactId)
                ->where('organization_id', $organizationId)
                ->get();
        }
        return $deleteContactPerson;
    }

    /**
     * Swap primary contact
     *
     * @param $contactId
     * @param $contactPersonId
     */
    public function makePrimary($contactId, $contactPersonId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(422, 'Contact not found.');
        }

        if (!ContactPerson::exists($contactId, $contactPersonId, $organizationId)) {
            abort(422, 'Contact person ID not found for the contact.');
        }

        $contactPerson = ContactPerson::where('id', $contactPersonId)
            ->where('organization_id', $organizationId)
            ->first();

        $contact = Contact::where('id', $contactPerson->contact_id)
            ->where('organization_id', $organizationId)
            ->first();

        $tempContact = clone $contact;

        $contact->first_name = $contactPerson->first_name;
        $contact->salutation = $contactPerson->salutation;
        $contact->last_name = $contactPerson->last_name;
        $contact->email = $contactPerson->email;
        $contact->work_phone = $contactPerson->work_phone;
        $contact->mobile = $contactPerson->mobile;
        $contact->skype = $contactPerson->skype;
        $contact->designation = $contactPerson->designation;
        $contact->department = $contactPerson->department;
        $contact->created_by = $contactPerson->created_by;
        $contact->organization_id = $contactPerson->organization_id;
        $contact->save();

        ContactPerson::where('id', $contactPersonId)
            ->where('organization_id', $organizationId)
            ->delete();

        $newContactPerson = new ContactPerson;
        $newContactPerson->first_name = $tempContact->first_name;
        $newContactPerson->salutation = $tempContact->salutation;
        $newContactPerson->last_name = $tempContact->last_name;
        $newContactPerson->email = $tempContact->email;
        $newContactPerson->work_phone = $tempContact->work_phone;
        $newContactPerson->mobile = $tempContact->mobile;
        $newContactPerson->skype = $tempContact->skype;
        $newContactPerson->designation = $tempContact->designation;
        $newContactPerson->department = $tempContact->department;
        $newContactPerson->contact_id = $tempContact->id;
        $newContactPerson->created_by = $tempContact->created_by;
        $newContactPerson->organization_id = $tempContact->organization_id;
        $newContactPerson->save();
    }

}
