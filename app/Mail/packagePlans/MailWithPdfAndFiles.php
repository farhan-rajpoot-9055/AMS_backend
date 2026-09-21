<?php

namespace App\Mail\packagePlans;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MailWithPdfAndFiles extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $mailCc;
    public $body;
    public $pdf;
    public $pdfName;
    public $files;

    public function __construct($subject, $mailCc, $body, $pdf, $pdfName, $files)
    {
        $this->subject = $subject;
        $this->mailCc = $mailCc;
        $this->body = $body;
        $this->pdf = $pdf;
        $this->pdfName = $pdfName;
        $this->files = $files;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $final = $this->view('emails.email')
            ->subject($this->subject)
            ->cc($this->mailCc)
            ->attachData($this->pdf, $this->pdfName . '.pdf', [
                'mime' => 'application/pdf',
            ]);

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
