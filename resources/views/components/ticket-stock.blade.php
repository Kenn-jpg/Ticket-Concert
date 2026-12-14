@props(['log' => false])

@php
    use App\Models\Registration;

    $realtime = filled(config('services.supabase.url')) && filled(config('services.supabase.key')) ? [
        'url' => config('services.supabase.url'),
        'key' => config('services.supabase.key'),
        'today' => now('Asia/Jakarta')->toDateString(),
        'quotas' => Registration::DAILY_TICKET_QUOTAS,
        'labels' => Registration::TICKET_LABELS,
    ] : null;
@endphp

@if ($realtime)
    <div {{ $attributes->class('stock') }} aria-live="polite">
        <div class="stock-heading"><span>Sisa tiket hari ini</span><span class="live" id="live-status">Menghubungkan</span></div>
        @foreach ($realtime['quotas'] as $type => $quota)
            <div class="stock-row" data-type="{{ $type }}">
                <div class="stock-line"><span>{{ $realtime['labels'][$type] }}</span><span><strong data-remaining>-</strong> / {{ $quota }}</span></div>
                <div class="stock-bar"><span data-bar></span></div>
            </div>
        @endforeach
        <p class="feed-title">Pembelian terbaru</p>
        <ul class="feed" id="sales-feed"><li class="feed-empty">Belum ada pembelian hari ini.</li></ul>
        @if ($log)
            <p class="feed-title">Log event Supabase Realtime</p>
            <ol class="event-log" id="event-log"></ol>
        @endif
    </div>
    <div class="toast" id="sale-toast" role="status" hidden></div>

    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    <script>
        (() => {
            const config = @json($realtime);
            const client = window.supabase.createClient(config.url, config.key);
            const sold = Object.fromEntries(Object.keys(config.quotas).map((type) => [type, 0]));
            const feed = document.getElementById('sales-feed');
            const eventLog = document.getElementById('event-log');
            const liveStatus = document.getElementById('live-status');
            const toast = document.getElementById('sale-toast');
            const timeFormat = new Intl.DateTimeFormat('id-ID', { hour:'2-digit', minute:'2-digit', second:'2-digit', timeZone:'Asia/Jakarta' });
            let toastTimer;

            const log = (message) => {
                if (! eventLog) {
                    return;
                }
                const item = document.createElement('li');
                item.textContent = `[${timeFormat.format(new Date())}] ${message}`;
                eventLog.prepend(item);
            };

            const render = (changedType = null) => {
                const remaining = {};
                for (const [type, quota] of Object.entries(config.quotas)) {
                    remaining[type] = Math.max(quota - sold[type], 0);
                    const row = document.querySelector(`.stock-row[data-type="${type}"]`);
                    row.querySelector('[data-remaining]').textContent = remaining[type];
                    row.querySelector('[data-bar]').style.width = `${remaining[type] / quota * 100}%`;
                    row.classList.toggle('sold-out', remaining[type] === 0);
                    if (type === changedType) {
                        row.classList.remove('flash');
                        void row.offsetWidth;
                        row.classList.add('flash');
                    }
                }
                window.ticketStockRemaining = remaining;
                window.dispatchEvent(new CustomEvent('ticket-stock', { detail: remaining }));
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

            const showToast = (sale) => {
                toast.textContent = `Baru saja: ${sale.quantity} tiket ${config.labels[sale.ticket_type]} terjual`;
                toast.hidden = false;
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => { toast.hidden = true; }, 5000);
            };

            client.from('ticket_sales')
                .select('ticket_type, quantity, created_at')
                .eq('sold_on', config.today)
                .order('created_at')
                .then(({ data, error }) => {
                    if (error) {
                        console.error('Gagal memuat sisa tiket:', error);
                        log(`Gagal memuat data awal: ${error.message}`);
                        return;
                    }
                    data.forEach((sale) => {
                        sold[sale.ticket_type] += sale.quantity;
                        addToFeed(sale);
                    });
                    log(`Data awal dimuat lewat REST: ${data.length} penjualan hari ini`);
                    render();
                });

            client.channel('realtime-ticket-sales')
                .on('postgres_changes', { event:'INSERT', schema:'public', table:'ticket_sales', filter:`sold_on=eq.${config.today}` }, (payload) => {
                    const sale = payload.new;
                    console.log('Realtime payload:', payload);
                    log(`${payload.eventType} ${payload.table} ${JSON.stringify({ ticket_type: sale.ticket_type, quantity: sale.quantity })}`);
                    sold[sale.ticket_type] += sale.quantity;
                    addToFeed(sale);
                    render(sale.ticket_type);
                    showToast(sale);
                })
                .subscribe((status) => {
                    log(`Channel realtime-ticket-sales: ${status}`);
                    liveStatus.textContent = status === 'SUBSCRIBED' ? 'Live' : 'Offline';
                    liveStatus.classList.toggle('on', status === 'SUBSCRIBED');
                });
        })();
    </script>
@endif
