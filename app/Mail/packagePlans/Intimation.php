<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class Intimation extends Mailable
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
    public $from;

    /**
     * Invitation constructor.
     * @param $organizationDetails
     * @param $intimateeDetails
     * @param $intimatorDetails
     * @param $subject
     * @param $planDetails
     * @param $frequencyNo
     */
    public function __construct($organizationDetails, $intimateeDetails, $intimatorDetails, $subject, $planDetails, $frequencyNo)
    {
        $this->intimateeName = $intimateeDetails->name;
        $this->organizationName = $organizationDetails->name;
        $this->intimatedBy = $intimatorDetails->name;
        $this->subject = $subject;
        $this->from[0] = ['address' => $intimatorDetails->email, 'name' => $intimatorDetails->name];
        $this->intimateeFrequencyNo = $frequencyNo;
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
        //dd($this->from);
        return $this->view('emails.packagePlans.intimation');
    }
}
