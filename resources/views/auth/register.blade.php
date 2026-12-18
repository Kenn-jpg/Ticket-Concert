<x-layouts.event title="Daftar" status="">
    <main class="auth-layout">
        <section class="form-card" aria-labelledby="form-title">
            @if (session('registered_email'))
                <div class="form-heading"><h2 id="form-title">Cek email kamu</h2></div>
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
                <div class="form-heading"><h2 id="form-title">Buat akun</h2></div>
                <p class="card-lead">Satu akun untuk membeli tiket dan melihat semua pesananmu.</p>
                <form method="POST" action="{{ route('register.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field full"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama sesuai identitas" autocomplete="name" required @if (! $errors->any()) autofocus @endif @error('name') aria-invalid="true" @enderror>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full"><label for="email">Alamat email</label><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="kamu@email.com" autocomplete="email" required @error('email') aria-invalid="true" @enderror>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full">
                            <label for="password">Password</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-rules" required @error('password') aria-invalid="true" @enderror @if ($errors->has('password')) autofocus @endif>
                            <ul class="password-rules" id="password-rules" aria-label="Syarat password">
                                <li data-rule="length">Minimal 8 karakter</li>
                                <li data-rule="letter">Ada huruf</li>
                                <li data-rule="number">Ada angka</li>
                            </ul>
                            @error('password')<span class="error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field full">
                            <label for="password_confirmation">Ulangi password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" aria-describedby="password-match" required>
                            <span class="field-hint" id="password-match" aria-live="polite"></span>
                        </div>
                    </div>
                    <div class="button-row"><button type="submit">Buat akun</button></div>
                </form>
            @endif

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </section>
    </main>

    <x-slot:scripts>
        <script>
            const password = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');

            if (password && confirmation) {
                const rules = {
                    length: (value) => value.length >= 8,
                    letter: (value) => /\p{L}/u.test(value),
                    number: (value) => /\d/.test(value),
                };
                const match = document.getElementById('password-match');

                const updatePasswordHints = () => {
                    document.querySelectorAll('#password-rules [data-rule]').forEach((item) => {
                        item.classList.toggle('met', rules[item.dataset.rule](password.value));
                    });

                    const isMatching = confirmation.value === password.value;
                    match.textContent = confirmation.value === '' ? '' : (isMatching ? 'Password sudah sama.' : 'Password belum sama.');
                    match.classList.toggle('ok', confirmation.value !== '' && isMatching);
                    match.classList.toggle('bad', confirmation.value !== '' && ! isMatching);
                };

                password.addEventListener('input', updatePasswordHints);
                confirmation.addEventListener('input', updatePasswordHints);
            }
        </script>
    </x-slot:scripts>
</x-layouts.event>
