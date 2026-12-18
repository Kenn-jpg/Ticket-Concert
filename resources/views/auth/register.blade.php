<x-layouts.event title="Daftar" status="Akun Midnight Echoes">
    <main class="layout">
        <section class="intro" aria-labelledby="register-title">
            <div class="eyebrow">Akun baru</div>
            <h1 id="register-title">Satu akun,<br>semua tiket</h1>
            <p class="lead">Buat akun untuk membeli tiket Midnight Echoes. Kami akan mengirim link konfirmasi ke emailmu sebelum akun bisa dipakai.</p>
            <div class="event-meta">
                <div><span>Langkah 1</span><span>Isi data akun</span></div>
                <div><span>Langkah 2</span><span>Konfirmasi lewat email</span></div>
                <div><span>Langkah 3</span><span>Masuk dan beli tiket</span></div>
            </div>
        </section>

        <section class="form-card" aria-labelledby="form-title">
            @if (session('registered_email'))
                <div class="form-heading"><h2 id="form-title">Cek email kamu</h2><span class="step">02 / 03</span></div>
                @if ($errors->any())
                    <div class="errors" role="alert">{{ $errors->first() }}</div>
                @endif
                <p class="card-lead">Kami sudah mengirim link konfirmasi ke <strong>{{ session('registered_email') }}</strong>. Klik link itu, lalu masuk dengan akunmu. Belum masuk? Coba cek folder Spam.</p>
                <div class="button-row">
                    <a class="button" href="{{ route('login') }}">Ke halaman masuk</a>
                    <form method="POST" action="{{ route('confirmation.resend') }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ session('registered_email') }}">
                        <button type="submit" class="button secondary">Kirim ulang email konfirmasi</button>
                    </form>
                </div>
            @else
                <div class="form-heading"><h2 id="form-title">Buat akun</h2><span class="step">01 / 03</span></div>
                @if ($errors->any())
                    <div class="errors" role="alert">Periksa kembali data yang kamu isi.</div>
                @endif
                <form method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field full"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama sesuai identitas" autocomplete="name" required autofocus>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full"><label for="email">Alamat email</label><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="kamu@email.com" autocomplete="email" required>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-hint" required>@error('password')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="password_confirmation">Ulangi password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
                        <div class="field full"><span class="field-hint" id="password-hint">Minimal 8 karakter, berisi huruf dan angka.</span></div>
                    </div>
                    <div class="button-row"><button type="submit">Buat akun</button></div>
                </form>
            @endif

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </section>
    </main>
</x-layouts.event>
