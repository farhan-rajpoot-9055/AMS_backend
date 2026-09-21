<?php

namespace App\Mail\packagePlans\Organization;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class PreBlockOrganizationIntimation extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $organizationName;
    /**
     * @var
     */
    public $intimatedBy;
    /**
     * @var
     */
    public $intimateeName;
    public $intimateeFrequencyNo;
    /**
     * @var
     */
    public $subject;
    /**
     * @var string 
     */
    public $activationUrl;

    /**
     * Invitation constructor.
     * @param $organizationDetails
     * @param $intimateeDetails
     * @param $intimatorDetails
     * @param $subject
     * @param $frequencyNo
     */
    public function __construct($intimateeDetails, $intimatorDetails, $organizationDetails, $subject)
    {
        $this->intimateeName = $intimateeDetails->name;
        $this->intimatedBy = $intimatorDetails->name;
        $this->organizationName = $organizationDetails->name;
        $this->subject = $subject;
        $this->activationUrl = app('request')->header('origin') . '/package_plans';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.packagePlans.Organization.organizationpreblockintimation');
    }
}
