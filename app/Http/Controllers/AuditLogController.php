<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $eventLabels = [
            'created' => 'Ditambahkan',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
        ];
        $typeLabels = [
            'Tujuan' => 'Tujuan',
            'Program' => 'Program',
            'Kegiatan' => 'Kegiatan',
            'SubKegiatan' => 'Sub kegiatan',
            'TargetTriwulan' => 'Target triwulan',
            'RealisasiTriwulan' => 'Realisasi triwulan',
            'TriwulanPeriodLock' => 'Status periode triwulan',
            'User' => 'Pengguna',
            'Database' => 'Database',
        ];

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', Rule::in(array_keys($eventLabels))],
            'type' => ['nullable', Rule::in(array_keys($typeLabels))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $query = AuditLog::with('user');

        if ($search = trim($filters['q'] ?? '')) {
            $changesExpression = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql'
                ? 'CAST(changes AS CHAR)'
                : 'CAST(changes AS TEXT)';

            $query->where(function ($query) use ($search, $changesExpression) {
                $like = "%{$search}%";

                $query->whereHas('user', function ($userQuery) use ($like) {
                    $userQuery->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })->orWhere('auditable_type', 'like', $like)
                    ->orWhere('auditable_id', 'like', $like)
                    ->orWhereRaw("{$changesExpression} LIKE ?", [$like]);
            });
        }

        if (! empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        if (! empty($filters['type'])) {
            $query->where('auditable_type', $filters['type']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return view('audit.index', [
            'logs' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString(),
            'eventLabels' => $eventLabels,
            'typeLabels' => $typeLabels,
            'filters' => $filters,
        ]);
    }
}
