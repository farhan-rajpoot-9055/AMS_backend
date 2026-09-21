<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class ResetPasswordMail extends Mailable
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
    public $passwordResetUrl;

    /**
     * @var
     */
    public $code;

    /**
     * ForgetPasswordMail constructor.
     *
     * @param $email
     * @param $subject
     * @param $name
     * @param $code
     * @param $passwordResetUrl
     */
    public function __construct($email, $subject, $name, $passwordResetUrl, $code)
    {

        $this->email = $email;
        $this->subject = $subject;
        $this->name = $name;
        $this->passwordResetUrl = $passwordResetUrl;
        $this->code = $code;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.resetPasswordEmail');
    }
}
