<?php

namespace Database\Seeders;

use App\Models\Outlet;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tenant::query()
            ->where('is_active', true)
            ->get()
            ->each(function (Tenant $tenant): void {
                if (! $tenant->outlets()->exists()) {
                    Outlet::factory()->for($tenant)->create();
                }
            });
    }
}
