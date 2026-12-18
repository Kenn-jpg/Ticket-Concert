<x-layouts.event title="Masuk" status="Akun Midnight Echoes">
    <main class="layout">
        <section class="intro" aria-labelledby="login-title">
            <div class="eyebrow">Selamat datang kembali</div>
            <h1 id="login-title">Masuk<br>dulu</h1>
            <p class="lead">Masuk untuk mengamankan tiket dan melihat semua pesananmu di satu tempat.</p>
            <div class="event-meta">
                <div><span>Login aman</span><span>Supabase Auth</span></div>
                <div><span>E-ticket</span><span>Dikirim ke email akun</span></div>
                <div><span>Riwayat</span><span>Semua pesanan di Tiket saya</span></div>
            </div>
        </section>

        <section class="form-card" aria-labelledby="form-title">
            <div class="form-heading"><h2 id="form-title">Masuk ke akun</h2><span class="step">Akun</span></div>

            @if (request()->boolean('confirmed'))
                <div class="notice" id="confirmed-notice" role="status">Email kamu sudah dikonfirmasi. Silakan masuk dengan akunmu.</div>
            @endif

            @if ($errors->any())
                <div class="errors" role="alert">{{ $errors->first() }}</div>
            @endif

            @if (session('unconfirmed_email'))
                <form method="POST" action="{{ route('confirmation.resend') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ session('unconfirmed_email') }}">
                    <button type="submit" class="button secondary">Kirim ulang email konfirmasi</button>
                </form>
            @endif

            <form method="POST" action="{{ route('login.store') }}" @class(['button-row' => session('unconfirmed_email')])>
                @csrf
                <div class="form-grid">
                    <div class="field full"><label for="email">Alamat email</label><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="kamu@email.com" autocomplete="email" required autofocus></div>
                    <div class="field full"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
                </div>
                <label class="terms"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ingat saya di perangkat ini</span></label>
                <button type="submit">Masuk</button>
            </form>

            <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
        </section>
    </main>

    <x-slot:scripts>
        <script>
            // Supabase appends the session tokens (or an error) to the URL hash after the confirmation link; keep them out of the address bar.
            if (location.hash) {
                const result = new URLSearchParams(location.hash.slice(1));
                const notice = document.getElementById('confirmed-notice');
                if (notice && result.get('error')) {
                    notice.textContent = 'Link konfirmasi tidak valid atau sudah kedaluwarsa. Masuk untuk mengirim ulang email konfirmasi.';
                    notice.classList.add('is-error');
                }
                history.replaceState(null, '', location.pathname + location.search);
            }
        </script>
    </x-slot:scripts>
</x-layouts.event>
