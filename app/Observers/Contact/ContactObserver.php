<?php

namespace App\Observers\Contact;

use App\Models\Contact\Contact;
use App\Services\ContactService;

class ContactObserver
{
    /**
     * Handle the contact "created" event.
     *
     * @param  \App\Models\Contact\Contact $contact
     * @return void
     */
    public function created(Contact $contact)
    {
        with(new ContactService())->logActivity(
            $contact,
            'created',
            "Contact '$contact->display_name' created"
        );
    }

    /**
     * Handle the contact "updated" event.
     *
     * @param  \App\Models\Contact\Contact $contact
     * @return void
     */
    public function updated(Contact $contact)
    {
        with(new ContactService())->logActivity(
            $contact,
            'updated',
            "Contact '$contact->display_name' updated"
        );
    }

    /**
     * Handle the contact "deleted" event.
     *
     * @param  \App\Models\Contact\Contact $contact
     * @return void
     */
    public function deleted(Contact $contact)
    {
        with(new ContactService())->logActivity(
            $contact,
            'deleted',
            "Contact '$contact->display_name' deleted"
        );
    }

    /**
     * Handle the contact "restored" event.
     *
     * @param  \App\Models\Contact\Contact $contact
     * @return void
     */
    public function restored(Contact $contact)
    {
        //
    }

    /**
     * Handle the contact "force deleted" event.
     *
     * @param  \App\Models\Contact\Contact $contact
     * @return void
     */
    public function forceDeleted(Contact $contact)
    {
        //
    }
}
