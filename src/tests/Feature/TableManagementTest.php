<?php

namespace Tests\Feature;

use App\Filament\Resources\Tables\Pages\CreateTable;
use App\Filament\Resources\Tables\Pages\ManageTables;
use App\Filament\Resources\Tables\TableResource;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\Floor;
use App\Models\Table;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        $user = User::create([
            'name' => ucfirst($role).' Test',
            'username' => $role.'_test',
            'email' => $role.'-test@example.com',
            'password' => 'password123',
            'role' => $role,
        ]);

        $user->is_active = true;
        $user->is_protected = false;
        $user->save();

        return $user->refresh();
    }

    /**
     * @return array{canteen: Canteen, building: Building, floor: Floor}
     */
    private function createMasterData(): array
    {
        $building = Building::create([
            'code' => 'GA',
            'name' => 'Gedung A',
            'description' => 'Gedung A Kampus',
            'is_active' => true,
        ]);

        $floor = Floor::create([
            'building_id' => $building->id,
            'code' => 'L1',
            'name' => 'Lantai 1',
            'description' => 'Lantai pertama',
            'is_active' => true,
        ]);

        $canteen = Canteen::create([
            'code' => 'FC',
            'name' => 'Food Court',
            'description' => 'Food Court Kampus',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'is_active' => true,
        ]);

        return [
            'canteen' => $canteen,
            'building' => $building,
            'floor' => $floor,
        ];
    }

    private function createTable(): Table
    {
        $master = $this->createMasterData();

        $table = new Table([
            'canteen_id' => $master['canteen']->id,
            'floor_id' => $master['floor']->id,
            'table_number' => 'TB001',
            'name' => 'Meja Test',
            'capacity' => 4,
            'is_active' => true,
        ]);

        $table->qr_token = str_repeat('a', 64);
        $table->save();

        return $table;
    }

    public function test_administrator_can_create_table(): void
    {
        $administrator = $this->createUser('administrator');
        $master = $this->createMasterData();

        Livewire::actingAs($administrator)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $master['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 6,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $table = Table::first();

        $this->assertNotNull($table);
        $this->assertSame($master['canteen']->id, $table->canteen_id);
        $this->assertSame($master['floor']->id, $table->floor_id);
        $this->assertSame('TB001', $table->table_number);
        $this->assertSame('Meja A1', $table->name);
        $this->assertSame(6, $table->capacity);
        $this->assertSame(64, strlen($table->qr_token));
        $this->assertTrue($table->is_active);
    }

    public function test_administrator_can_create_multiple_tables_with_unique_qr_tokens(): void
    {
        $administrator = $this->createUser('administrator');
        $master = $this->createMasterData();

        Livewire::actingAs($administrator)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'multiple',
                'canteen_id' => $master['canteen']->id,
                'quantity' => 5,
                'bulk_capacity' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(TableResource::getUrl('index', panel: 'admin'));

        $tables = Table::query()->orderBy('table_number')->get();

        $this->assertCount(5, $tables);
        $this->assertSame(
            ['TB001', 'TB002', 'TB003', 'TB004', 'TB005'],
            $tables->pluck('table_number')->all()
        );
        $this->assertSame(
            ['Meja 001', 'Meja 002', 'Meja 003', 'Meja 004', 'Meja 005'],
            $tables->pluck('name')->all()
        );
        $this->assertCount(5, $tables->pluck('qr_token')->unique());
        foreach ($tables as $table) {
            $this->assertSame(64, strlen($table->qr_token));
            $this->assertSame($master['canteen']->id, $table->canteen_id);
            $this->assertSame($master['floor']->id, $table->floor_id);
            $this->assertTrue($table->is_active);
        }
    }

    public function test_super_admin_can_create_table(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        Livewire::actingAs($superAdmin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $master['canteen']->id,
                'name' => 'Meja B1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tables', [
            'canteen_id' => $master['canteen']->id,
            'floor_id' => $master['floor']->id,
            'table_number' => 'TB001',
            'name' => 'Meja B1',
            'capacity' => 4,
        ]);
    }

    public function test_tenant_cannot_access_table_management(): void
    {
        $tenant = $this->createUser('tenant');

        $this->actingAs($tenant)
            ->get(TableResource::getUrl('index', panel: 'admin'))
            ->assertForbidden();
    }

    public function test_administrator_can_update_table(): void
    {
        $administrator = $this->createUser('administrator');
        $table = $this->createTable();

        $originalCanteenId = $table->canteen_id;
        $originalFloorId = $table->floor_id;
        $originalTableNumber = $table->table_number;
        $originalQrToken = $table->qr_token;

        Livewire::actingAs($administrator)
            ->test(ManageTables::class)
            ->callTableAction(EditAction::class, $table, data: [
                'name' => 'Meja Updated',
                'capacity' => 8,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'canteen_id' => $originalCanteenId,
            'floor_id' => $originalFloorId,
            'table_number' => $originalTableNumber,
            'qr_token' => $originalQrToken,
            'name' => 'Meja Updated',
            'capacity' => 8,
        ]);
    }

    public function test_administrator_can_toggle_table_status(): void
    {
        $administrator = $this->createUser('administrator');
        $table = $this->createTable();

        Livewire::actingAs($administrator)
            ->test(ManageTables::class)
            ->callTableAction('toggleStatus', $table)
            ->assertNotified(__('Meja berhasil dinonaktifkan.'));

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'is_active' => false,
        ]);
    }

    public function test_administrator_can_soft_delete_and_restore_table(): void
    {
        $administrator = $this->createUser('administrator');
        $table = $this->createTable();
        $table->update(['is_active' => false]);

        Livewire::actingAs($administrator)
            ->test(ManageTables::class, ['menu' => 'inactive'])
            ->callTableAction(DeleteAction::class, $table);

        $this->assertSoftDeleted('tables', [
            'id' => $table->id,
        ]);

        Livewire::actingAs($administrator)
            ->test(ManageTables::class, ['menu' => 'deleted'])
            ->callTableAction(RestoreAction::class, $table);

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'deleted_at' => null,
            'is_active' => false,
        ]);
    }

    public function test_administrator_can_force_delete_table(): void
    {
        $administrator = $this->createUser('administrator');
        $table = $this->createTable();

        $table->delete();

        Livewire::actingAs($administrator)
            ->test(ManageTables::class, ['menu' => 'deleted'])
            ->callTableAction(ForceDeleteAction::class, $table);

        $this->assertDatabaseMissing('tables', [
            'id' => $table->id,
        ]);
    }

    public function test_table_number_continues_after_previous_table_is_soft_deleted(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $firstTable = new Table([
            'canteen_id' => $masterData['canteen']->id,
            'floor_id' => $masterData['floor']->id,
            'table_number' => 'TB001',
            'name' => 'Meja A1',
            'capacity' => 4,
            'is_active' => true,
        ]);

        $firstTable->qr_token = str_repeat('a', 64);
        $firstTable->save();
        $firstTable->delete();

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A2',
                'capacity' => 6,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tables', [
            'canteen_id' => $masterData['canteen']->id,
            'table_number' => 'TB002',
            'name' => 'Meja A2',
        ]);
    }

    public function test_table_number_restarts_for_different_canteen(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $anotherCanteen = Canteen::create([
            'code' => 'KC',
            'name' => 'Kantin Central',
            'description' => 'Kantin Central Kampus',
            'building_id' => $masterData['building']->id,
            'floor_id' => $masterData['floor']->id,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $anotherCanteen->id,
                'name' => 'Meja B1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tables', [
            'canteen_id' => $masterData['canteen']->id,
            'table_number' => 'TB001',
            'name' => 'Meja A1',
        ]);

        $this->assertDatabaseHas('tables', [
            'canteen_id' => $anotherCanteen->id,
            'table_number' => 'TB001',
            'name' => 'Meja B1',
        ]);

        $this->assertSame(
            2,
            Table::query()->where('table_number', 'TB001')->count()
        );
    }

    public function test_administrator_cannot_create_table_with_floor_from_another_building(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $anotherBuilding = Building::create([
            'code' => 'GB',
            'name' => 'Gedung B',
            'description' => 'Gedung B Kampus',
            'is_active' => true,
        ]);

        $anotherFloor = Floor::create([
            'building_id' => $anotherBuilding->id,
            'code' => 'L2',
            'name' => 'Lantai 2',
            'description' => 'Lantai Gedung B',
            'is_active' => true,
        ]);

        $masterData['canteen']->update([
            'floor_id' => $anotherFloor->id,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasFormErrors(['canteen_id']);

        $this->assertDatabaseCount('tables', 0);
    }

    public function test_administrator_cannot_create_table_for_inactive_canteen(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $masterData['canteen']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasFormErrors(['canteen_id']);

        $this->assertDatabaseCount('tables', 0);
    }

    public function test_administrator_cannot_create_table_for_inactive_building(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $masterData['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasFormErrors(['canteen_id']);

        $this->assertDatabaseCount('tables', 0);
    }

    public function test_administrator_cannot_create_table_for_inactive_floor(): void
    {
        $admin = $this->createUser('administrator');
        $masterData = $this->createMasterData();

        $masterData['floor']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateTable::class)
            ->fillForm([
                'creation_mode' => 'single',
                'canteen_id' => $masterData['canteen']->id,
                'name' => 'Meja A1',
                'capacity' => 4,
            ])
            ->call('create')
            ->assertHasFormErrors(['canteen_id']);

        $this->assertDatabaseCount('tables', 0);
    }
}
