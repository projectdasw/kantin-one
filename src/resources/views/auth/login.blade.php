<x-guest-layout>
    <div class="card border-0 shadow-lg">
        <div class="card-header border-0" style="background-color: var(--auth-primary);"></div>
        <div class="card-body p-5">
            <h1 class="h3 mb-4">Masuk ke Kantin.ONE</h1>

            @if (session('status'))
                <div class="alert alert-success mb-4">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label">Email atau Username</label>
                    <input id="login" name="login" type="text"
                        class="form-control @error('login') is-invalid @enderror"
                        value="{{ old('login') }}" required autofocus autocomplete="username">
                    @error('login')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" name="password" type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        required autocomplete="current-password">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input id="remember" name="remember" type="checkbox" value="1"
                        class="form-check-input" @checked(old('remember'))>
                    <label for="remember" class="form-check-label">Ingat saya</label>
                    <a href="{{ route('password.request') }}" class="float-end">Lupa Password?</a>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">Masuk</button>
            </form>

            <div class="text-center mt-4">
                <small class="text-muted">&copy; {{ date('Y') }} Kantin.ONE</small>
            </div>
        </div>
        <div class="card-footer border-0" style="background-color: var(--auth-secondary);"></div>
    </div>
</x-guest-layout>
