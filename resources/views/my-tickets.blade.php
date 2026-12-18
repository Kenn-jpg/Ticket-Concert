<x-layouts.event title="Tiket saya" status="Akun Midnight Echoes">
    <main class="layout">
        <section class="intro" aria-labelledby="tickets-title">
            <div class="eyebrow">Akun kamu</div>
            <h1 id="tickets-title">Tiket<br>saya</h1>
            <p class="lead">Semua pesanan yang dibuat dengan akun ini. Pilih pesanan untuk melihat cara bayar atau status e-ticket.</p>
            <div class="event-meta">
                <div><span>Nama</span><span>{{ auth()->user()->name }}</span></div>
                <div><span>Email</span><span>{{ auth()->user()->email }}</span></div>
                <div><span>Pesanan</span><span>{{ $registrations->count() }}</span></div>
            </div>
        </section>

        <section class="form-card" aria-labelledby="orders-title">
            <div class="form-heading"><h2 id="orders-title">Pesanan</h2><span class="step">{{ $registrations->where('status', App\Models\Registration::STATUS_PAID)->count() }} lunas</span></div>

            @if ($registrations->isEmpty())
                <p class="card-lead">Kamu belum punya pesanan. Amankan tiketmu sebelum kehabisan.</p>
                <a class="button" href="{{ route('home') }}">Beli tiket</a>
            @else
                <ul class="ticket-list">
                    @foreach ($registrations as $registration)
                        <li>
                            <a class="ticket-item" href="{{ URL::signedRoute('registrations.payment.show', $registration) }}">
                                <span class="ticket-item-top">
                                    <span class="ticket-code">{{ $registration->code }}</span>
                                    @if ($registration->isPaid())
                                        <span class="badge paid">Lunas</span>
                                    @else
                                        <span class="badge pending">Menunggu pembayaran</span>
                                    @endif
                                </span>
                                <span>{{ $registration->quantity }} × {{ $registration->ticket_label }} · {{ $registration->payment_label }}</span>
                                <span class="ticket-item-bottom">
                                    <span>{{ $registration->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB</span>
                                    <strong>{{ $registration->formatted_total_price }}</strong>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="button-row">
                    <a class="button secondary" href="{{ route('home') }}">Beli tiket lagi</a>
                </div>
            @endif
        </section>
    </main>
</x-layouts.event>
