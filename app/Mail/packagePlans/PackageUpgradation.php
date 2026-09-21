<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class PackageUpgradation extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $newPlan;
    public $oldPlan;
    public $user;
    public $assignedOperatorDetails;
    public $subject;
    public $pdf;

    /**
     * Invitation constructor.
     * @param $package
     * @param $user
     * @param $oldPackage
     * @param $operator
     * @param $subject
     * @param $pdf
     */
    public function __construct($package, $oldPackage, $user, $operator, $subject, $pdf)
    {
        $this->user= $user;
        $this->newPlan = $package;
        $this->oldPlan = $oldPackage;
        $this->assignedOperatorDetails = $operator;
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
        //return $this->view('emails.packageUpgradationConfirmation');
        return $this->view('emails.packageUpgradationConfirmation')->with([
            'newPlan' => $this->newPlan,
            'oldPlan' => $this->oldPlan,
            'user' => $this->user,
        ])
            ->subject($this->subject)
            ->attachData($this->pdf, 'Package-Purchase-Invoice.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
