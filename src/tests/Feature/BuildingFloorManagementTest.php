<?php

namespace Tests\Feature;

use App\Filament\Resources\Buildings\Pages\ManageBuildings;
use App\Filament\Resources\Buildings\Pages\RestoreFloors;
use App\Filament\Resources\Buildings\Widgets\MasterBuildingFloorsTable;
use App\Models\Building;
use App\Models\Floor;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BuildingFloorManagementTest extends TestCase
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
     * @return array{building: Building, floor: Floor}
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

        return [
            'building' => $building,
            'floor' => $floor,
        ];
    }

    public function test_administrator_cannot_update_floor_when_building_is_inactive(): void
    {
        $administrator = $this->createUser('administrator');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($administrator)
            ->test(MasterBuildingFloorsTable::class)
            ->assertTableActionHidden(EditAction::class, $master['floor']);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'name' => 'Lantai 1',
        ]);
    }

    public function test_administrator_cannot_toggle_floor_status_when_building_is_inactive(): void
    {
        $administrator = $this->createUser('administrator');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($administrator)
            ->test(MasterBuildingFloorsTable::class)
            ->assertTableActionHidden('toggleStatus', $master['floor']);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'is_active' => true,
        ]);
    }

    public function test_administrator_cannot_delete_floor_when_building_is_inactive(): void
    {
        $administrator = $this->createUser('administrator');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($administrator)
            ->test(MasterBuildingFloorsTable::class)
            ->assertTableActionHidden(DeleteAction::class, $master['floor']);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'deleted_at' => null,
        ]);
    }

    public function test_super_admin_cannot_restore_floor_when_building_is_inactive(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        $master['floor']->delete();

        Livewire::actingAs($superAdmin)
            ->test(RestoreFloors::class)
            ->assertCanNotSeeTableRecords([$master['floor']]);

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);
    }

    public function test_super_admin_cannot_restore_floor_when_building_is_deleted(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['floor']->delete();
        $master['building']->delete();

        Livewire::actingAs($superAdmin)
            ->test(RestoreFloors::class)
            ->assertCanNotSeeTableRecords([$master['floor']]);

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);
    }

    public function test_deleting_and_restoring_building_also_deletes_and_restores_its_floors(): void
    {
        $administrator = $this->createUser('administrator');
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($administrator)
            ->test(ManageBuildings::class, ['menu' => 'inactive'])
            ->callTableAction(DeleteAction::class, $master['building']);

        $this->assertSoftDeleted('buildings', [
            'id' => $master['building']->id,
        ]);

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'deleted_with_building' => true,
        ]);

        $this->flushSession();

        Livewire::actingAs($superAdmin)
            ->test(ManageBuildings::class, ['menu' => 'deleted'])
            ->callTableAction(RestoreAction::class, $master['building']);

        $this->assertDatabaseHas('buildings', [
            'id' => $master['building']->id,
            'deleted_at' => null,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'deleted_at' => null,
            'is_active' => false,
            'deleted_with_building' => false,
        ]);
    }

    public function test_restoring_building_does_not_restore_floors_deleted_independently(): void
    {
        $administrator = $this->createUser('administrator');
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['floor']->delete();

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);

        $master['building']->update([
            'is_active' => false,
        ]);

        Livewire::actingAs($administrator)
            ->test(ManageBuildings::class, ['menu' => 'inactive'])
            ->callTableAction(DeleteAction::class, $master['building']);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'deleted_with_building' => false,
        ]);

        $this->flushSession();

        Livewire::actingAs($superAdmin)
            ->test(ManageBuildings::class, ['menu' => 'deleted'])
            ->callTableAction(RestoreAction::class, $master['building']);

        $this->assertDatabaseHas('buildings', [
            'id' => $master['building']->id,
            'deleted_at' => null,
            'is_active' => false,
        ]);

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);

        $this->assertDatabaseHas('floors', [
            'id' => $master['floor']->id,
            'deleted_with_building' => false,
        ]);
    }

    public function test_super_admin_can_permanently_delete_a_soft_deleted_floor(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['floor']->delete();

        $this->assertSoftDeleted('floors', [
            'id' => $master['floor']->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(RestoreFloors::class)
            ->callTableAction(ForceDeleteAction::class, $master['floor']);

        $this->assertDatabaseMissing('floors', [
            'id' => $master['floor']->id,
        ]);
    }

    public function test_super_admin_can_permanently_delete_a_building_without_floors(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['floor']->delete();
        $master['floor']->forceDelete();

        $master['building']->update([
            'is_active' => false,
        ]);

        $master['building']->delete();

        $this->assertSoftDeleted('buildings', [
            'id' => $master['building']->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(ManageBuildings::class, ['menu' => 'deleted'])
            ->callTableAction(ForceDeleteAction::class, $master['building']);

        $this->assertDatabaseMissing('buildings', [
            'id' => $master['building']->id,
        ]);
    }

    public function test_super_admin_can_permanently_delete_building_with_existing_floors(): void
    {
        $superAdmin = $this->createUser('super_admin');
        $master = $this->createMasterData();

        $master['building']->update([
            'is_active' => false,
        ]);

        $master['building']->delete();
        $master['floor']->delete();

        Livewire::actingAs($superAdmin)
            ->test(ManageBuildings::class, ['menu' => 'deleted'])
            ->callTableAction(ForceDeleteAction::class, $master['building']);

        $this->assertDatabaseMissing('buildings', [
            'id' => $master['building']->id,
        ]);

        $this->assertDatabaseMissing('floors', [
            'id' => $master['floor']->id,
        ]);
    }
}
