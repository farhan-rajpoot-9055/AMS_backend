<?php

namespace App\Mail;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class Invitation extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $organizationName;
    /**
     * @var
     */
    public $invitedBy;
    /**
     * @var
     */
    public $inviteeName;
    /**
     * @var
     */
    public $subject;
    /**
     * @var string 
     */
    public $activationUrl;

    /**
     * Invitation constructor.
     * @param $organizationDetails
     * @param $inviteeDetails
     * @param $inviterDetails
     * @param $subject
     */
    public function __construct($organizationDetails, $inviteeDetails, $inviterDetails, $subject)
    {
        $this->inviteeName = $inviteeDetails->name;
        $this->organizationName = $organizationDetails->name;
        $this->invitedBy = $inviterDetails->name;
        $this->subject = $subject;
        $this->activationUrl = app('request')->header('origin') . '/invite/accept/' . $inviteeDetails->token;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.inviteUser');
    }
}
