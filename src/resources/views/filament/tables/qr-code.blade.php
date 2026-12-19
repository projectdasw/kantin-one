@php
    use chillerlan\QRCode\Common\EccLevel;
    use chillerlan\QRCode\Output\QRMarkupSVG;
    use chillerlan\QRCode\QRCode;
    use chillerlan\QRCode\QROptions;
    use Illuminate\Support\Str;

    $record = $getRecord();
    $token = $record?->qr_token;
    $qrDataUri = null;

    if (filled($token)) {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'outputBase64' => true,
            'scale' => 8,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        $qrDataUri = (new QRCode($options))->render($token);
    }

    $filename = 'qr-' . Str::slug($record?->table_number ?: 'meja') . '.svg';
@endphp

@if ($qrDataUri)
    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1rem; text-align: center; padding: 0.25rem 0;">
        <div style="background: #ffffff; border: 1px solid rgba(15, 23, 42, 0.12); border-radius: 0.75rem; padding: 0.75rem; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);">
            <img
                src="{{ $qrDataUri }}"
                alt="{{ __('QR Code meja :number', ['number' => $record->table_number]) }}"
                style="display: block; width: 176px; height: 176px; object-fit: contain;"
            />
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.25rem;">
            <div style="font-size: 0.9rem; font-weight: 600; line-height: 1.3;">
                {{ $record->table_number }} — {{ $record->name }}
            </div>
            <div style="font-size: 0.78rem; opacity: 0.7;">
                {{ __('Pindai untuk akses meja ini.') }}
            </div>
        </div>

        <x-filament::button
            tag="a"
            :href="$qrDataUri"
            :download="$filename"
            color="gray"
            size="sm"
            icon="heroicon-o-arrow-down-tray"
            style="width: 100%; max-width: 200px; justify-content: center;"
        >
            {{ __('Unduh SVG') }}
        </x-filament::button>
    </div>
@else
    <div style="text-align: center; font-size: 0.875rem; opacity: 0.7; padding: 1.5rem 0;">
        {{ __('QR Code belum tersedia.') }}
    </div>
@endif
