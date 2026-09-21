<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class TrialEnded extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $name;
    public $start_time;
    public $allPackageDetails;
    public $subject;

    /**
     * Invitation constructor.
     * @param $name
     * @param $start_time
     * @param $packages
     * @param $subject
     */
    public function __construct($name, $start_time, $packages, $subject)
    {
        $this->name= $name;
        $this->start_time = $start_time;
        $this->allPackageDetails = $packages;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.trialEndedAndService');
    }
}
