<?php

namespace App\Mail;

use App\Models\Transaksi;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StrukTransaksiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Transaksi $transaksi
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                (string) config('mail.from.address', 'unesafoodcourt@gmail.com'),
                'Foodcourt UNESA',
            ),
            subject: "Struk Digital Foodcourt UNESA · {$this->transaksi->kode_transaksi}",
        );
    }

    public function content(): Content
    {
        $this->transaksi->loadMissing([
            'pembeli.mahasiswa',
            'pesanans.stan',
            'pesanans.meja',
            'pesanans.menuPesanans',
        ]);

        return new Content(
            view: 'emails.struk-transaksi',
        );
    }
}
