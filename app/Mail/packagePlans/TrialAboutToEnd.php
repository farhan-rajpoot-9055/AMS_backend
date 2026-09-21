<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class TrialAboutToEnd extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $organizationName;
    public $intimatedBy;
    public $intimateeName;
    public $planDetails;
    public $subject;
    public $activationUrl;
    public $intimateeFrequencyNo;
    public $allPackageDetails;

    /**
     * Invitation constructor.
     * @param $organizationDetails
     * @param $intimateeDetails
     * @param $subject
     * @param $planDetails
     * @param $frequencyNo
     * @param $$packageDetails
     */
    public function __construct($organizationDetails, $intimateeDetails, $subject, $planDetails, $frequencyNo, $packageDetails)
    {
        $this->intimateeName = $intimateeDetails->name;
        $this->organizationName = $organizationDetails->name;
        $this->subject = $subject;
        $this->intimateeFrequencyNo = $frequencyNo;
        $this->allPackageDetails = $packageDetails;
        $this->planDetails = $planDetails;
        $this->activationUrl = app('request')->header('origin') . '/package_plans';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.trialAboutEnded');
    }
}
