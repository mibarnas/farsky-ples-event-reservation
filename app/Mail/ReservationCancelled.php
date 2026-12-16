<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReservationCancelled extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  bool  $refund  the order was paid, so the seat's price will be refunded
     * @param  int  $seatsLeft  seats still reserved on the order; 0 means the order is cancelled
     */
    public function __construct(
        public Order $order,
        public int $seatNumber,
        public string $guestName,
        public float $seatPrice,
        public bool $refund,
        public int $seatsLeft,
    ) {
    }

    public function build()
    {
        $eventTitle = optional($this->order->event)->title ?? '';

        return $this->subject('Rezervácia miesta zrušená - ' . $eventTitle)
                    ->view('emails.reservation-cancelled');
    }
}
