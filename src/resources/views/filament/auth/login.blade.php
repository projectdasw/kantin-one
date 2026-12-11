<div class="container p-0">
    <div class="card border-0 shadow-lg w-75 float-end">
        <div class="card-header border-0" style="background-color: var(--auth-primary);"></div>
        <div class="card-body p-5">
            <h1 class="h3 fw-bold mb-4">Masuk ke Kantin.ONE</h1>
            <x-filament-panels::page.simple>
                {{ $this->content }}
            </x-filament-panels::page.simple>
            <div class="text-center mt-4">
                <small class="text-muted">&copy; {{ date('Y') }} Kantin.ONE</small>
            </div>
        </div>
        <div class="card-footer border-0" style="background-color: var(--auth-secondary);"></div>
    </div>
</div>
