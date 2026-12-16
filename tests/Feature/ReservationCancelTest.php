<?php

namespace Tests\Feature;

use App\Mail\ReservationCancelled;
use App\Models\Event;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservationCancelTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->event = Event::factory()->create(['seats_total' => 50]);
    }

    /**
     * @param  array<int, array{0: Ticket, 1: int}>  $tickets  ticket and amount
     */
    private function makeOrder(string $status, array $seats, array $tickets): Order
    {
        $order = Order::create([
            'event_id' => $this->event->id,
            'status' => $status,
            'name' => 'Ján Novák',
            'email' => 'jan@example.com',
            'phone' => '0902000000',
            'variable_symbol' => (string) random_int(1000000000, 9999999999),
            'url_slug' => (string) Str::uuid(),
        ]);

        $order->tickets()->sync(collect($tickets)->mapWithKeys(fn ($t) => [$t[0]->id => ['amount' => $t[1]]])->all());

        foreach ($seats as $seat) {
            Reservation::create(['order_id' => $order->id, 'seat_number' => $seat, 'guest_name' => "Guest {$seat}"]);
        }

        return $order;
    }

    private function ticket(int $price, int $seats = 1): Ticket
    {
        return Ticket::factory()->create(['event_id' => $this->event->id, 'price' => $price, 'reservations' => $seats]);
    }

    private function cancel(Order $order, Reservation $reservation, array $data = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->event->user)
            ->post(route('reservation.cancel', [$order->url_slug, $reservation->id]), $data);
    }

    public function test_cancelling_a_seat_of_a_paid_order_frees_it_and_announces_a_refund()
    {
        $order = $this->makeOrder('paid', [3, 4], [[$this->ticket(25), 2]]);
        $seat = $order->reservations()->where('seat_number', 3)->first();

        $this->cancel($order, $seat)->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertEquals(25, $order->cancelled_amount);
        $this->assertEquals(25, $order->getTotalPrice());
        $this->assertSame([4], $order->reservations()->pluck('seat_number')->all());
        $this->assertSame(1, $this->event->fresh()->computeReservedSeats());

        Mail::assertSent(ReservationCancelled::class, function ($mail) {
            return $mail->hasTo('jan@example.com') && $mail->seatNumber === 3
                && $mail->refund && $mail->seatPrice == 25 && $mail->seatsLeft === 1;
        });
    }

    public function test_refund_is_in_the_mail_only_for_paid_orders()
    {
        $order = $this->makeOrder('pending', [3, 4], [[$this->ticket(25), 2]]);

        $this->cancel($order, $order->reservations()->first());

        $this->assertEquals(25, $order->fresh()->getTotalPrice());
        Mail::assertSent(ReservationCancelled::class, fn ($mail) => ! $mail->refund);

        $mail = new ReservationCancelled($order->fresh(), 3, 'Guest 3', 25, false, 1);
        $mail->assertSeeInHtml('Nová suma na úhradu');
        $mail->assertDontSeeInHtml('vrátime');

        $paid = new ReservationCancelled($order->fresh(), 3, 'Guest 3', 25, true, 1);
        $paid->assertSeeInHtml('vrátime sumu 25,00');
    }

    public function test_cancelling_the_last_seat_cancels_the_order_and_refunds_the_rest()
    {
        // A table ticket: 100 € for 3 seats does not split evenly
        $order = $this->makeOrder('paid', [1, 2, 3], [[$this->ticket(100, 3), 1]]);

        foreach ($order->reservations as $seat) {
            $this->cancel($order, $seat)->assertSessionHas('success');
        }

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertEquals(100, $order->cancelled_amount);
        $this->assertEquals(0, $order->getTotalPrice());
        Mail::assertSent(ReservationCancelled::class, 3);
        Mail::assertSent(ReservationCancelled::class, fn ($mail) => $mail->seatsLeft === 0 && abs($mail->seatPrice - 33.34) < 0.001);
    }

    public function test_mixed_tickets_need_the_ticket_the_seat_was_paid_with()
    {
        $adult = $this->ticket(30);
        $student = $this->ticket(10);
        $order = $this->makeOrder('paid', [5, 6], [[$adult, 1], [$student, 1]]);
        $seat = $order->reservations()->first();

        $this->cancel($order, $seat)->assertSessionHasErrors('ticket_id');
        $this->assertSame(2, $order->reservations()->count());

        $other = $this->ticket(99);
        $this->cancel($order, $seat, ['ticket_id' => $other->id])->assertSessionHasErrors('ticket_id');

        $this->cancel($order, $seat, ['ticket_id' => $student->id])->assertSessionHas('success');
        $this->assertEquals(10, $order->fresh()->cancelled_amount);
        $this->assertEquals(30, $order->fresh()->getTotalPrice());
    }

    public function test_cancelled_orders_and_foreign_seats_are_refused()
    {
        $ticket = $this->ticket(20);
        $cancelled = $this->makeOrder('cancelled', [7, 8], [[$ticket, 2]]);
        $this->cancel($cancelled, $cancelled->reservations()->first())->assertSessionHas('error');
        $this->assertSame(2, $cancelled->reservations()->count());

        $order = $this->makeOrder('pending', [9], [[$ticket, 1]]);
        $this->cancel($order, $cancelled->reservations()->first())->assertNotFound();
    }

    public function test_only_collaborators_can_cancel_seats()
    {
        $order = $this->makeOrder('paid', [3, 4], [[$this->ticket(25), 2]]);

        $this->cancel($order, $order->reservations()->first(), [], User::factory()->create())->assertForbidden();
        $this->assertSame(2, $order->reservations()->count());
        Mail::assertNothingSent();
    }
}
