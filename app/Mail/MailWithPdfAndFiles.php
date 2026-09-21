<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;
use PhpParser\Node\Scalar\String_;

class MailWithPdfAndFiles extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $mailCc;
    public $body;
    public $pdf;
    public $pdfName;
    public $files;
    public $replyToEmail;
    public $fromName;
    public $poweredBy;
    public $organization;

    public function __construct($subject, $mailCc, $body, $pdf, $pdfName, $files, $organization, $poweredBy=false, $replyToEmail = null, $fromName = null)
    {
        $this->subject = $subject;
        $this->fromName = $fromName;
        $this->replyToEmail = $replyToEmail;
        $this->mailCc = $mailCc;
        $this->body = $body;
        $this->pdf = $pdf;
        $this->pdfName = $pdfName;
        $this->files = $files;
        $this->poweredBy = $poweredBy;
        $this->organization = $organization;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $this->subject = ($this->subject) ? $this->subject : '(no subject)';
        if($this->replyToEmail !== null && $this->fromName !== null){
            $final = $this->view('emails.email')
                ->subject($this->subject)
                //->replyTo($this->replyToEmail['address'],$this->replyToEmail['name'])
                ->replyTo($this->replyToEmail['address'])
                ->from(Config::get('mail.from.address'), $this->fromName)
                ->cc($this->mailCc);
            if(!is_null($this->pdf) && !is_null($this->pdfName)){
                $final ->attachData($this->pdf, $this->pdfName . '.pdf', [
                    'mime' => 'application/pdf',
                ]);
            }

        }else{
            $final = $this->view('emails.email')
                ->subject($this->subject)
                ->cc($this->mailCc);
            if(!is_null($this->pdf) && !is_null($this->pdfName)){
                $final->attachData($this->pdf, $this->pdfName . '.pdf', [
                    'mime' => 'application/pdf',
                ]);
            }

        }
        //dd($final->from);
        if ($this->files) {
            foreach ($this->files as $file) {
                $final->attach(
                    $file->getRealPath(),
                    array(
                        'as' => $file->getClientOriginalName(),
                        'mime' => $file->getMimeType())
                );
            }
        }

        return $final;
    }
}
