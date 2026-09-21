<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class PackageEnded extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $name;
    public $oldPackage;
    public $packages;
    public $free_package;
    public $subject;

    /**
     * Invitation constructor.
     * @param $name
     * @param $oldPackage
     * @param $packages
     * @param $free_package
     * @param $subject
     */
    public function __construct($name, $oldPackage, $free_package, $packages, $subject)
    {
        $this->name= $name;
        $this->oldPackage = $oldPackage;
        $this->packages = $packages;
        $this->free_package = $free_package;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.packageExpiryAndResubscription');
    }
}
