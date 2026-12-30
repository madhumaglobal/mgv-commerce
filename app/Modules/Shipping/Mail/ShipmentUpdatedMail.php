<?php

namespace App\Modules\Shipping\Mail;

use App\Modules\Shipping\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShipmentUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Shipment $shipment) {}

    public function envelope(): Envelope
    {
        $order = $this->shipment->order;
        $subject = 'Shipment update for order '.($order?->number ?? '');

        if ($this->shipment->tracking_number) {
            $subject .= ' · Tracking '.$this->shipment->tracking_number;
        }

        return new Envelope(subject: trim($subject));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.shipping.shipment-updated',
            with: [
                'shipment' => $this->shipment,
                'order' => $this->shipment->order,
            ],
        );
    }
}
