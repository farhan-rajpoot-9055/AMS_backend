<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class WelcomeMail extends Mailable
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
    public $itemUrl;

    /**
     * UserConfirmationMail constructor.
     *
     * @param $email
     * @param $subject
     * @param $name
     * @param $token
     * @param $itemUrl
     */
    public function __construct($email, $subject, $name)
    {
        $this->email = $email;
        $this->subject = $subject;
        $this->name = $name;
        $this->itemUrl = app('request')->header('origin') . '/items/add';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.welcomeMail');
    }
}
