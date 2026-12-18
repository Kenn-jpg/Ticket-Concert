<x-layouts.event title="Daftar Tiket">
    <main class="layout">
        <section class="intro" aria-labelledby="event-title">
            <div class="eyebrow">Live music experience</div>
            <h1 id="event-title">Midnight<br>Echoes</h1>
            <p class="lead">Satu malam, tiga panggung, dan suara yang akan tinggal lebih lama dari konsernya.</p>
            <div class="event-meta">
                <div><span>Tanggal</span><span>{{ $eventDate->locale('id')->translatedFormat('l, j F Y') }}</span></div>
                <div><span>Lokasi</span><span>Jiexpo Kemayoran, Jakarta</span></div>
                <div><span>Pintu dibuka</span><span>18.00 WIB</span></div>
            </div>
            <x-ticket-stock />
            <a class="live-link" href="{{ route('live') }}">Buka monitor realtime</a>
        </section>
        @auth
        <section class="form-card" aria-labelledby="form-title">
            <div class="form-heading"><h2 id="form-title">Amankan tiketmu</h2><span class="step">01 / 02</span></div>
            <form id="ticket-form" method="POST" action="{{ route('registrations.store') }}">
                @csrf
                @if ($errors->any())
                    <div class="errors" role="alert">Periksa kembali data yang kamu isi.</div>
                @endif
                <div class="form-grid">
                    <div class="field full"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" value="{{ old('name', auth()->user()->name) }}" placeholder="Nama sesuai identitas" required>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="email">Alamat email</label><input id="email" type="email" value="{{ auth()->user()->email }}" readonly aria-describedby="email-hint"><span class="field-hint" id="email-hint">E-ticket dikirim ke email akunmu.</span></div>
                    <div class="field"><label for="phone">Nomor WhatsApp</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="ticket">Jenis tiket</label><select id="ticket" name="ticket" required><option value="regular" data-price="350000" @selected(old('ticket') === 'regular')>Regular - Rp350.000</option><option value="premium" data-price="750000" @selected(old('ticket') === 'premium')>Premium - Rp750.000</option><option value="vip" data-price="1500000" @selected(old('ticket') === 'vip')>VIP - Rp1.500.000</option></select>@error('ticket')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="quantity">Jumlah tiket</label><input id="quantity" name="quantity" type="number" min="1" max="{{ App\Models\Registration::MAX_QUANTITY }}" value="{{ old('quantity', 1) }}" aria-describedby="quantity-hint" required><span class="field-hint" id="quantity-hint" aria-live="polite">Maksimal {{ App\Models\Registration::MAX_QUANTITY }} tiket per pesanan.</span>@error('quantity')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field full"><label for="payment">Metode pembayaran</label><select id="payment" name="payment" required><option value="qris" @selected(old('payment') === 'qris')>QRIS</option><option value="bank" @selected(old('payment') === 'bank')>Transfer bank</option><option value="ewallet" @selected(old('payment') === 'ewallet')>E-wallet</option></select>@error('payment')<span class="error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="summary"><span>Total pembayaran</span><strong id="total">Rp350.000</strong></div>
                <label class="terms"><input type="checkbox" id="agreement" name="agreement" value="1" @checked(old('agreement')) required><span>Saya menyetujui syarat pembelian dan memastikan data yang diisi sudah benar.</span></label>
                @error('agreement')<p class="error">{{ $message }}</p>@enderror
                <button type="submit" id="submit-button" @disabled(! old('agreement'))>Lanjut ke pembayaran</button>
            </form>
        </section>
        @else
        <section class="form-card" aria-labelledby="form-title">
            <div class="form-heading"><h2 id="form-title">Amankan tiketmu</h2><span class="step">01 / 02</span></div>
            <p class="card-lead">Masuk atau buat akun dulu untuk membeli tiket. E-ticket dikirim ke email akunmu, dan semua pesanan tersimpan di <strong>Tiket saya</strong>.</p>
            <div class="order-lines">
                @foreach (App\Models\Registration::TICKET_PRICES as $type => $price)
                    <div><span>{{ App\Models\Registration::TICKET_LABELS[$type] }}</span><span>Rp{{ number_format($price, 0, ',', '.') }}</span></div>
                @endforeach
            </div>
            <div class="button-row">
                <a class="button" href="{{ route('login') }}">Masuk untuk membeli</a>
                <a class="button secondary" href="{{ route('register') }}">Buat akun baru</a>
            </div>
        </section>
        @endauth
    </main>

    <x-slot:scripts>
        @auth
        <script>
            const ticket = document.getElementById('ticket');
            const quantity = document.getElementById('quantity');
            const total = document.getElementById('total');
            const agreement = document.getElementById('agreement');
            const submitButton = document.getElementById('submit-button');
            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', { style:'currency', currency:'IDR', maximumFractionDigits:0 }).format(value);
            const clampedQuantity = () => Math.min(Math.max(Math.trunc(Number(quantity.value)) || 1, 1), Number(quantity.max));
            const updateTotal = () => {
                const price = Number(ticket.selectedOptions[0].dataset.price);
                total.textContent = formatRupiah(price * clampedQuantity());
            };
            const quantityHint = document.getElementById('quantity-hint');
            const MAX_QUANTITY = {{ App\Models\Registration::MAX_QUANTITY }};
            const describeLimit = () => Number(quantity.max) < MAX_QUANTITY
                ? `Sisa ${quantity.max} tiket ${ticket.selectedOptions[0].text.split(' - ')[0]} hari ini.`
                : `Maksimal ${MAX_QUANTITY} tiket per pesanan.`;
            const showLimit = (wasAdjusted) => {
                quantityHint.textContent = wasAdjusted ? `Jumlah disesuaikan: ${describeLimit()}` : describeLimit();
                quantityHint.classList.toggle('bad', wasAdjusted);
            };
            // Only rewrite the field once the user leaves it, so typing "2" over "1" is not clamped to "12" -> 6 mid-typing.
            const normalizeQuantity = () => {
                const wasAdjusted = quantity.value !== '' && Number(quantity.value) > Number(quantity.max);
                quantity.value = clampedQuantity();
                showLimit(wasAdjusted);
                updateTotal();
            };
            ticket.addEventListener('change', updateTotal);
            quantity.addEventListener('input', updateTotal);
            quantity.addEventListener('change', normalizeQuantity);
            quantity.addEventListener('focus', () => quantity.select());
            agreement.addEventListener('change', () => { submitButton.disabled = ! agreement.checked; });
            normalizeQuantity();

            const applyRemaining = (remaining) => {
                for (const [type, count] of Object.entries(remaining)) {
                    const option = ticket.querySelector(`option[value="${type}"]`);
                    option.disabled = count === 0;
                    option.textContent = option.textContent.replace(/ \(Habis\)$/, '') + (count === 0 ? ' (Habis)' : '');
                }
                quantity.max = Math.max(Math.min({{ \App\Models\Registration::MAX_QUANTITY }}, remaining[ticket.value] ?? {{ \App\Models\Registration::MAX_QUANTITY }}), 1);
                const wasAdjusted = Number(quantity.value) > Number(quantity.max);
                if (wasAdjusted) {
                    quantity.value = quantity.max;
                }
                showLimit(wasAdjusted);
                updateTotal();
            };
            window.addEventListener('ticket-stock', (event) => applyRemaining(event.detail));
            ticket.addEventListener('change', () => window.ticketStockRemaining && applyRemaining(window.ticketStockRemaining));
        </script>
        @endauth
    </x-slot:scripts>
</x-layouts.event>
