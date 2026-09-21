<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class TrialBeginning extends Mailable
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
    public $subject;

    /**
     * @var
     */
    public $expireTime;

    /**
     * Invitation constructor.
     * @param $organization
     * @param $package
     * @param $user
     * @param $expireTime
     * @param $subject
     */
    public function __construct($organization, $package, $user, $expireTime, $subject)
    {
        $this->user= $user;
        $this->organization = $organization;
        $this->package = $package;
        $this->expireTime = $expireTime;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.trialBeginning');
    }
}
