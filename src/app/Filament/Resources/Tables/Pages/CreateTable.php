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

            $tableNumber = 'TB'.str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);

            $table = new Table([
                'canteen_id' => $canteen->id,
                'floor_id' => $floor->id,
                'table_number' => $tableNumber,
                'name' => $data['name'],
                'capacity' => (int) $data['capacity'],
                'qr_token' => $this->generateQrToken(),
                'is_active' => true,
            ]);

            $table->save();

            return $table;
        });
    }

    private function generateQrToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (Table::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }
}
