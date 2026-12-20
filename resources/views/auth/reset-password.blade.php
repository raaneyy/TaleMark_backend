<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Kata Sandi — TaleMark</title>
    <style>
        body { font-family: Inter, system-ui, sans-serif; background:#f8fafc; display:flex; min-height:100vh; align-items:center; justify-content:center; margin:0; }
        .card { background:#fff; width:100%; max-width:420px; padding:40px; border-radius:24px; box-shadow:0 10px 30px rgba(0,0,0,.08); }
        h1 { font-family: Georgia, serif; font-weight:400; text-align:center; margin:0 0 28px; color:#111827; }
        label { display:block; font-size:12px; font-weight:600; letter-spacing:.08em; color:#4b5563; margin:20px 0 8px; }
        input { width:100%; box-sizing:border-box; padding:16px; border:1px solid #e5e7eb; border-radius:12px; background:#f3f4f6; font-size:16px; }
        .password-wrapper { position:relative; display:flex; align-items:center; }
        .password-wrapper input { padding-right:48px; }
        .toggle-pw { position:absolute; right:14px; background:none; border:0; padding:4px; margin:0; width:auto; color:#6b7280; cursor:pointer; display:flex; align-items:center; justify-content:center; }
        .toggle-pw:hover { color:#111827; }
        .btn-submit { width:100%; margin-top:28px; padding:16px; border:0; border-radius:12px; background:#111827; color:#fff; font-weight:600; font-size:16px; cursor:pointer; }
        .alert { padding:12px 16px; border-radius:12px; font-size:14px; margin-bottom:12px; background:#fef2f2; color:#991b1b; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Buat Kata Sandi Baru</h1>

        @if ($errors->any())
            @foreach ($errors->all() as $error)
                <div class="alert">{{ $error }}</div>
            @endforeach
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">EMAIL</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required readonly>

            <label for="password">KATA SANDI BARU</label>
            <div class="password-wrapper">
                <input id="password" type="password" name="password" required minlength="8">
                <button type="button" class="toggle-pw" onclick="togglePassword('password', this)" aria-label="Tampilkan kata sandi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <label for="password_confirmation">ULANGI KATA SANDI</label>
            <div class="password-wrapper">
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8">
                <button type="button" class="toggle-pw" onclick="togglePassword('password_confirmation', this)" aria-label="Tampilkan konfirmasi kata sandi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <button type="submit" class="btn-submit">Simpan Kata Sandi</button>
        </form>
    </div>

    <script>
        const eyeOpen = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
        const eyeOff = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = eyeOff;
            } else {
                input.type = 'password';
                btn.innerHTML = eyeOpen;
            }
        }
    </script>
</body>
</html>
