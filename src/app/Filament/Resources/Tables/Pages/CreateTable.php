<?php

namespace App\Filament\Resources\Tables\Pages;

use App\Filament\Resources\Tables\TableResource;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\Floor;
use App\Models\Table;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTable extends CreateRecord
{
    protected static string $resource = TableResource::class;

    protected int $createdCount = 0;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Table {
            $canteen = Canteen::query()
                ->whereKey($data['canteen_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $canteen) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => __('Kantin yang dipilih tidak aktif atau sudah dihapus.'),
                ]);
            }

            $building = Building::query()
                ->whereKey($canteen->building_id)
                ->where('is_active', true)
                ->first();

            if (! $building) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => __('Gedung/lahan kantin yang dipilih tidak aktif atau sudah dihapus.'),
                ]);
            }

            $floor = Floor::query()
                ->whereKey($canteen->floor_id)
                ->where('building_id', $building->id)
                ->where('is_active', true)
                ->first();

            if (! $floor) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => __('Lantai kantin yang dipilih tidak valid, tidak aktif, atau sudah dihapus.'),
                ]);
            }

            $existingNumbers = Table::withTrashed()
                ->where('canteen_id', $canteen->id)
                ->pluck('table_number');

            $lastNumber = 0;

            foreach ($existingNumbers as $existingNumber) {
                if (preg_match('/^TB(\d+)$/', (string) $existingNumber, $matches)) {
                    $lastNumber = max($lastNumber, (int) $matches[1]);
                }
            }

            $mode = $data['creation_mode'] ?? 'single';
            $isMultiple = $mode === 'multiple';
            $quantity = $isMultiple ? max(1, (int) ($data['quantity'] ?? 1)) : 1;
            $capacity = (int) ($isMultiple ? ($data['bulk_capacity'] ?? 4) : ($data['capacity'] ?? 4));
            $firstCreated = null;

            for ($i = 1; $i <= $quantity; $i++) {
                $nextNumber = $lastNumber + $i;
                $paddedNumber = str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
                $name = $isMultiple
                    ? 'Meja '.$paddedNumber
                    : (string) ($data['name'] ?? 'Meja '.$paddedNumber);

                $table = new Table([
                    'canteen_id' => $canteen->id,
                    'floor_id' => $floor->id,
                    'table_number' => 'TB'.$paddedNumber,
                    'name' => $name,
                    'capacity' => $capacity,
                    'qr_token' => $this->generateQrToken(),
                    'is_active' => true,
                ]);

                $table->save();

                $firstCreated ??= $table;
            }

            $this->createdCount = $quantity;

            return $firstCreated;
        });
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        if ($this->createdCount > 1) {
            return __(':count meja beserta QR Code berhasil dibuat.', [
                'count' => $this->createdCount,
            ]);
        }

        return __('Meja beserta QR Code berhasil dibuat.');
    }

    protected function getRedirectUrl(): string
    {
        if ($this->createdCount > 1) {
            return static::getResource()::getUrl('index', panel: 'admin');
        }

        return parent::getRedirectUrl();
    }

    private function generateQrToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (Table::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }
}
