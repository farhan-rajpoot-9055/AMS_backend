<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class TestStaticMail extends Mailable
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
     * UserConfirmationMail constructor.
     *
     * @param $email
     * @param $subject
     * @param $name
     */
    public function __construct($email, $subject, $name)
    {
        $this->email = $email;
        $this->subject = $subject;
        $this->name = $name;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.testStaticEmail');
    }
}
