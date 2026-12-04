<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        $kode = $this->reservation->kode;
        $subject = match ($this->reservation->status) {
            'dikonfirmasi' => "Reservasi {$kode} Dikonfirmasi – LED Speed #9thGarage",
            'ditolak' => "Reservasi {$kode} Ditolak – LED Speed #9thGarage",
            'selesai' => "Servis {$kode} Selesai – LED Speed #9thGarage",
            default => "Status Reservasi {$kode} Diperbarui – LED Speed #9thGarage",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reservation-status');
    }
}
