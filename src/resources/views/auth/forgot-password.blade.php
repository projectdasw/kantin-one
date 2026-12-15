<x-guest-layout>
    <div class="card border-0 shadow-lg">
        <div class="card-header border-0" style="background-color: var(--auth-primary);"></div>
        <div class="card-body p-5">
            <h1 class="h3 mb-3">Lupa Password?</h1>
            <p class="text-muted mb-4">
                Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.
            </p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="mb-4">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}" required autofocus autocomplete="email">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-100">Kirim Tautan Reset</button>
            </form>

            <div class="text-center mt-4">
                <a href="{{ route('login') }}">Kembali ke halaman login</a>
            </div>
        </div>
        <div class="card-footer border-0" style="background-color: var(--auth-secondary);"></div>
    </div>
</x-guest-layout>
