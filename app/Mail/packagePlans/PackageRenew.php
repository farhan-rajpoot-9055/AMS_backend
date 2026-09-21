<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class PackageRenew extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $user;
    public $assignedUser;
    public $subject;
    public $pdf;

    /**
     * Invitation constructor.
     * @param $user
     * @param $operatorDetails
     * @param $subject
     * @param $pdf
     */
    public function __construct($user, $operatorDetails, $subject, $pdf)
    {
        $this->user= $user;
        $this->assignedUser = $operatorDetails;
        $this->subject = $subject;
        $this->pdf = base64_decode($pdf);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.packageResubcriptionConfirmation')
            ->subject($this->subject)
            //->cc($this->mailCc)
            ->attachData($this->pdf, 'Package-Resubscribe-Invoice.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
