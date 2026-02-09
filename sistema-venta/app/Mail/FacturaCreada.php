<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaCreada extends Mailable
{
    use Queueable, SerializesModels;

    public $factura;
    public $detalles;

    /**
     * Create a new message instance.
     */
    public function __construct($factura, $detalles)
    {
        // Convertir stdClass a array si es necesario, o mantenerlo.
        // Las vistas blade manejan objetos bien.
        $this->factura = $factura;
        $this->detalles = $detalles;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu Factura Electrónica - MarketGo',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.factura_mensaje',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        // Generar PDF en memoria
        $pdf = Pdf::loadView('facturas.pdf', [
            'factura' => $this->factura,
            'detalles' => $this->detalles
        ]);

        return [
            Attachment::fromData(fn() => $pdf->output(), "Factura_{$this->factura->id_factura}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
