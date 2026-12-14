<x-layouts.event title="Monitor Realtime" status="Realtime via Supabase">
    <main class="layout">
        <section class="intro" aria-labelledby="live-title">
            <div class="eyebrow">Live ticket monitor</div>
            <h1 id="live-title">Tiket<br>terjual, live</h1>
            <p class="lead">Halaman ini berlangganan ke tabel <strong>ticket_sales</strong> lewat Supabase Realtime. Buka halaman ini, lalu beli tiket di tab atau perangkat lain: sisa tiket, daftar pembelian, dan log di samping berubah sendiri tanpa refresh.</p>
            <a class="button secondary" href="{{ route('home') }}">Beli tiket</a>
        </section>

        <section class="form-card" aria-labelledby="monitor-title">
            <div class="form-heading"><h2 id="monitor-title">Monitor</h2><span class="step">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}</span></div>
            @if (blank(config('services.supabase.url')) || blank(config('services.supabase.key')))
                <p class="notice">Supabase belum dikonfigurasi di server ini.</p>
            @endif
            <x-ticket-stock log class="wide" />
        </section>
    </main>
</x-layouts.event>
