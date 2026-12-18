<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Illuminate\View\View;

class TableController extends Controller
{
    private function ensureMonitorAccess(): void
    {
        abort_unless(
            auth()->user()?->role === 'canteen_manager',
            403,
            'Anda tidak memiliki akses monitoring meja.'
        );
    }

    public function monitor(): View
    {
        $this->ensureMonitorAccess();

        $tables = Table::query()
            ->orderBy('table_number')
            ->paginate(15);

        return view('tables.monitor', compact('tables'));
    }
}
