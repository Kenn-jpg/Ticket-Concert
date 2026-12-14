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
            @if ($realtime)
                <div class="stock" aria-live="polite">
                    <div class="stock-heading"><span>Sisa tiket hari ini</span><span class="live" id="live-status">Menghubungkan</span></div>
                    @foreach ($realtime['quotas'] as $type => $quota)
                        <div class="stock-row" data-type="{{ $type }}">
                            <div class="stock-line"><span>{{ $realtime['labels'][$type] }}</span><span><strong data-remaining>-</strong> / {{ $quota }}</span></div>
                            <div class="stock-bar"><span data-bar></span></div>
                        </div>
                    @endforeach
                    <p class="feed-title">Pembelian terbaru</p>
                    <ul class="feed" id="sales-feed"><li class="feed-empty">Belum ada pembelian hari ini.</li></ul>
                </div>
            @endif
        </section>
        <section class="form-card" aria-labelledby="form-title">
            <div class="form-heading"><h2 id="form-title">Amankan tiketmu</h2><span class="step">01 / 02</span></div>
            <form id="ticket-form" method="POST" action="{{ route('registrations.store') }}">
                @csrf
                @if ($errors->any())
                    <div class="errors" role="alert">Periksa kembali data yang kamu isi.</div>
                @endif
                <div class="form-grid">
                    <div class="field full"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama sesuai identitas" required>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="email">Alamat email</label><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="kamu@email.com" required>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="phone">Nomor WhatsApp</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="ticket">Jenis tiket</label><select id="ticket" name="ticket" required><option value="regular" data-price="350000" @selected(old('ticket') === 'regular')>Regular - Rp350.000</option><option value="premium" data-price="750000" @selected(old('ticket') === 'premium')>Premium - Rp750.000</option><option value="vip" data-price="1500000" @selected(old('ticket') === 'vip')>VIP - Rp1.500.000</option></select>@error('ticket')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="quantity">Jumlah tiket</label><input id="quantity" name="quantity" type="number" min="1" max="6" value="{{ old('quantity', 1) }}" required>@error('quantity')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field full"><label for="payment">Metode pembayaran</label><select id="payment" name="payment" required><option value="qris" @selected(old('payment') === 'qris')>QRIS</option><option value="bank" @selected(old('payment') === 'bank')>Transfer bank</option><option value="ewallet" @selected(old('payment') === 'ewallet')>E-wallet</option></select>@error('payment')<span class="error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="summary"><span>Total pembayaran</span><strong id="total">Rp350.000</strong></div>
                <label class="terms"><input type="checkbox" id="agreement" name="agreement" value="1" @checked(old('agreement')) required><span>Saya menyetujui syarat pembelian dan memastikan data yang diisi sudah benar.</span></label>
                @error('agreement')<p class="error">{{ $message }}</p>@enderror
                <button type="submit" id="submit-button" @disabled(! old('agreement'))>Lanjut ke pembayaran</button>
            </form>
        </section>
    </main>

    <x-slot:scripts>
        <script>
            const ticket = document.getElementById('ticket');
            const quantity = document.getElementById('quantity');
            const total = document.getElementById('total');
            const agreement = document.getElementById('agreement');
            const submitButton = document.getElementById('submit-button');
            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', { style:'currency', currency:'IDR', maximumFractionDigits:0 }).format(value);
            const updateTotal = () => {
                const price = Number(ticket.selectedOptions[0].dataset.price);
                const amount = Math.min(Math.max(Number(quantity.value) || 1, 1), Number(quantity.max));
                quantity.value = amount;
                total.textContent = formatRupiah(price * amount);
            };
            ticket.addEventListener('change', updateTotal);
            quantity.addEventListener('input', updateTotal);
            agreement.addEventListener('change', () => { submitButton.disabled = ! agreement.checked; });
            updateTotal();
        </script>
        @if ($realtime)
            <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
            <script>
                (() => {
                    const config = @json($realtime);
                    const client = window.supabase.createClient(config.url, config.key);
                    const sold = Object.fromEntries(Object.keys(config.quotas).map((type) => [type, 0]));
                    const feed = document.getElementById('sales-feed');
                    const liveStatus = document.getElementById('live-status');
                    const timeFormat = new Intl.DateTimeFormat('id-ID', { hour:'2-digit', minute:'2-digit', timeZone:'Asia/Jakarta' });

                    const render = (changedType = null) => {
                        for (const [type, quota] of Object.entries(config.quotas)) {
                            const remaining = Math.max(quota - sold[type], 0);
                            const row = document.querySelector(`.stock-row[data-type="${type}"]`);
                            const option = ticket.querySelector(`option[value="${type}"]`);
                            row.querySelector('[data-remaining]').textContent = remaining;
                            row.querySelector('[data-bar]').style.width = `${remaining / quota * 100}%`;
                            row.classList.toggle('sold-out', remaining === 0);
                            option.disabled = remaining === 0;
                            option.textContent = option.textContent.replace(/ \(Habis\)$/, '') + (remaining === 0 ? ' (Habis)' : '');
                            if (type === ticket.value) {
                                quantity.max = Math.max(Math.min({{ \App\Models\Registration::MAX_QUANTITY }}, remaining), 1);
                            }
                            if (type === changedType) {
                                row.classList.remove('flash');
                                void row.offsetWidth;
                                row.classList.add('flash');
                            }
                        }
                        updateTotal();
                    };

                    const addToFeed = (sale) => {
                        feed.querySelector('.feed-empty')?.remove();
                        const item = document.createElement('li');
                        item.textContent = `${sale.quantity} tiket ${config.labels[sale.ticket_type]} terjual · ${timeFormat.format(new Date(sale.created_at))}`;
                        feed.prepend(item);
                        while (feed.children.length > 4) {
                            feed.lastElementChild.remove();
                        }
                    };

                    ticket.addEventListener('change', () => render());

                    client.from('ticket_sales')
                        .select('ticket_type, quantity, created_at')
                        .eq('sold_on', config.today)
                        .order('created_at')
                        .then(({ data, error }) => {
                            if (error) {
                                console.error('Gagal memuat sisa tiket:', error);
                                return;
                            }
                            data.forEach((sale) => {
                                sold[sale.ticket_type] += sale.quantity;
                                addToFeed(sale);
                            });
                            render();
                        });

                    client.channel('realtime-ticket-sales')
                        .on('postgres_changes', { event:'INSERT', schema:'public', table:'ticket_sales', filter:`sold_on=eq.${config.today}` }, ({ new: sale }) => {
                            sold[sale.ticket_type] += sale.quantity;
                            addToFeed(sale);
                            render(sale.ticket_type);
                        })
                        .subscribe((status) => {
                            liveStatus.textContent = status === 'SUBSCRIBED' ? 'Live' : 'Offline';
                            liveStatus.classList.toggle('on', status === 'SUBSCRIBED');
                        });
                })();
            </script>
        @endif
    </x-slot:scripts>
</x-layouts.event>
