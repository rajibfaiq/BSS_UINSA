<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->search, fn ($q, $s) => $q->where('aksi', 'like', "%{$s}%")
                ->orWhere('nama_tabel', 'like', "%{$s}%")
                ->orWhere('alasan', 'like', "%{$s}%"))
            ->orderByDesc('id')
            ->paginate(30);

        return response()->json($logs);
    }
}
