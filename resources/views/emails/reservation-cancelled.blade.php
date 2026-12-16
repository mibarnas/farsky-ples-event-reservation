@extends('emails.layout', ['heading' => 'Rezervácia miesta zrušená', 'title' => 'Rezervácia miesta zrušená'])

@section('content')
    <p>Dobrý deň {{ $order->name }},</p>

    <p>v objednávke č. <strong>{{ $order->variable_symbol }}</strong> pre podujatie <strong>{{ optional($order->event)->title }}</strong> bola zrušená rezervácia miesta <strong>{{ $seatNumber }}</strong> ({{ $guestName }}). Miesto bolo uvoľnené.</p>

    @if($seatsLeft === 0)
        <p>Bolo to posledné miesto v objednávke, preto je zrušená celá objednávka.</p>
    @else
        <p>Ostatné rezervované miesta v objednávke zostávajú v platnosti.</p>
    @endif

    @if($refund)
        <p style="font-weight: bold;">Objednávka už bola zaplatená, preto vám vrátime sumu {{ number_format($seatPrice, 2, ',', ' ') }} € za lístok na toto miesto.</p>
    @elseif($seatsLeft > 0)
        <div class="order-number">
            <strong>IBAN:</strong> {{ optional($order->event)->bank_account }}<br>
            <strong>Variabilný symbol:</strong> {{ $order->variable_symbol }}<br>
            <strong>Nová suma na úhradu:</strong> {{ number_format($order->getTotalPrice(), 2, ',', ' ') }} €
        </div>
    @endif

    <div class="info-section">
        <h3>Detaily podujatia</h3>
        <div class="detail-row">
            <span class="label">Názov:</span> {{ optional($order->event)->overline }} {{ optional($order->event)->title }}
        </div>
        <div class="detail-row">
            <span class="label">Dátum:</span> {{ optional(optional($order->event)->start_time) ? \Carbon\Carbon::parse($order->event->start_time)->format('d.m.Y H:i') : '' }}
        </div>
        @if(optional($order->event)->location)
        <div class="detail-row">
            <span class="label">Miesto:</span> {{ optional($order->event->location)->address }}
        </div>
        @endif
    </div>

    @if($seatsLeft > 0)
    <div class="button-container">
        <a href="{{ route('order.sent', ['order' => $order->url_slug]) }}" class="button">
            Zobraziť objednávku
        </a>
    </div>
    @endif

    <p>Ak máte akékoľvek otázky alebo si myslíte, že ide o omyl, neváhajte nás kontaktovať.</p>

    @include('emails.partials.contact-info')
@endsection
