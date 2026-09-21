<?php

namespace App\Mail\packagePlans;


use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class InstructionalIntimation extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * @var
     */
    public $user;
    public $intimatorDetails;
    public $subject;
    public $frequency;

    /**
     * Invitation constructor.
     * @param $user
     * @param $intimatorDetails
     * @param $frequency
     * @param $subject
     */
    public function __construct($user,$intimatorDetails,$subject,$frequency)
    {
        $this->user = $user;
        $this->intimatorDetails = $intimatorDetails;
        $this->frequency = $frequency;
        $this->subject = $subject;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        if($this->frequency == 1) {
            // 4.1 instructional email items template
            return $this->view('emails.InstructionEmailOne');
        }
        else if($this->frequency == 2){
            // 4.2 instructional email contacts template
            return $this->view('emails.InstructionEmailTwo');
        }
        else if($this->frequency == 3){
            // 4.3 instructional email sales order template
            return $this->view('emails.InstructionEmailThree');
        }
        else if($this->frequency == 4){
            // 4.3 instructional email reports template
            return $this->view('emails.InstructionEmailFour');
        }
    }
}
