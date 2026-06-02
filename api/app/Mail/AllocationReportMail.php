<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class AllocationReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $csvPath;
    public $subject;
    public $fileName;
    public $userName;
    public $entityNames;

    public function __construct(string $csvPath, string $fileName, string $subject, string $userName = 'User', array $entityNames = [])
    {
        $this->csvPath = $csvPath;
        $this->fileName = $fileName;
        $this->subject = $subject;
        $this->userName = $userName;
        $this->entityNames = $entityNames;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[myStockDNA] ' . $this->subject . ' - ' . now()->format('Y-M-d'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.allocation-report',
            with: [
                'reportDate' => now()->format('Y-m-d H:i:s'),
                'userName' => $this->userName,
                'entityNames' => $this->entityNames,
            ]
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->csvPath)
                ->as($this->fileName)
                ->withMime('text/csv')
        ];
    }
}
