<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class ServiceFeedback extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $user;
    public $subject;

    /**
     * Invitation constructor.
     * @param $user
     * @param $subject
     */
    public function __construct($user, $subject)
    {
        $this->user= $user;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.serviceFeedback');
    }
}
