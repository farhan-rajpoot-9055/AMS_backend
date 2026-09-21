<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class AssignedOperatorReminder extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $organization;
    /**
     * @var
     */
    public $package;
    /**
     * @var
     */
    public $user;
    /**
     * @var
     */
    public $assignedUser;
    /**
     * @var
     */
    public $subject;


    /**
     * Invitation constructor.
     * @param $organization
     * @param $package
     * @param $user
     * @param $assignedUser
     * @param $subject
     */
    public function __construct($organization, $package, $user, $assignedUser, $subject)
    {
        $this->user= $user;
        $this->organization = $organization;
        $this->package = $package;
        $this->assignedUser = $assignedUser;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.assignedOperatorReminder');
    }
}
