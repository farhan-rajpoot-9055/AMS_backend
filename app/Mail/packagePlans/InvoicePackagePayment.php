<?php

namespace App\Mail\packagePlans;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoicePackagePayment extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $user;
    public $mailCc;
    public $body;
    public $package;
    public $organization;
    public $pdf;
    public $samePackage;

    public function __construct($subject, $mailCc, $user, $package, $organization, $pdf, $samePackage)
    {
        $this->subject = $subject;
        $this->mailCc = $mailCc;
        $this->user = $user;
        $this->package = $package;
        $this->organization = $organization;
        $this->pdf = base64_decode($pdf);
        $this->samePackage = $samePackage;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        if ($this->samePackage){
            $final = $this->view('emails.packagePlans.same-package-activated')->with([
                'package' => $this->package,
                'organization' => $this->organization,
                'user' => $this->user,
            ])
                ->subject($this->subject)
                ->cc($this->mailCc)
                ->attachData($this->pdf, 'Package-Purchase-Invoice.pdf', [
                    'mime' => 'application/pdf',
                ]);
        }else {
            $final = $this->view('emails.packagePlans.invoice-package-plan')->with([
                'package' => $this->package,
                'organization' => $this->organization,
                'user' => $this->user,
            ])
                ->subject($this->subject)
                ->cc($this->mailCc)
                ->attachData($this->pdf, 'Package-Purchase-Invoice.pdf', [
                    'mime' => 'application/pdf',
                ]);
        }
        return $final;

    }
}
