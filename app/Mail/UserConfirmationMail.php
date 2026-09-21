<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var
     */
    public $email;

    /**
     * @var
     */
    public $subject;

    /**
     * @var
     */
    public $name;

    /**
     * @var
     */
    public $token;

    /**
     * @var
     */
    public $activationUrl;

    /**
     * UserConfirmationMail constructor.
     *
     * @param $email
     * @param $subject
     * @param $name
     * @param $token
     * @param $activationUrl
     */
    public function __construct($email, $subject, $name, $activationUrl)
    {
        $this->email = $email;
        $this->subject = $subject;
        $this->name = $name;
        $this->activationUrl = $activationUrl;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.registerConfirmationMail');
    }
}
