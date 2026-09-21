<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeploymentTimeLogMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var
     */
    public $subject;
    public $user_id;
    public $name;
    public $org_id;
    public $org_name;

    /**
     * UserConfirmationMail constructor.
     *
     * @param $subject
     * @param $user_id
     * @param $name
     * @param $org_id
     * @param $org_name
     */
    public function __construct($subject, $user_id, $name, $org_id, $org_name)
    {
        $this->subject = $subject;
        $this->user_id = $user_id;
        $this->name = $name;
        $this->org_id = $org_id;
        $this->org_name = $org_name;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.DeploymentTImeLog');
    }
}
