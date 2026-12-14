<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExportProject;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PortalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $project = $this->project($filters['project_id'] ?? null);
        $lines = $this->lines($filters, $project?->id);
        $recap = $this->recap($lines);

        return response()->json([
            'data' => [
                'project' => $project ? [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'destination' => $project->destination,
                    'customs_doc_label' => $project->customs_doc_label,
                ] : null,
                'projects' => ExportProject::where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'code', 'name', 'destination', 'customs_doc_label']),
                'cameras' => $project?->cameras()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'project_id', 'name', 'zone', 'is_active', 'status'])
                    ?? collect(),
                'updated_at' => now('Asia/Jakarta')->format('H.i.s'),
                'kpi' => $this->kpi($lines, $recap),
                'inventory' => $recap,
                'transactions' => [
                    'in' => $lines->where('type', 'in')->values(),
                    'out' => $lines->where('type', 'out')->values(),
                    'return' => $lines->where('type', 'return')->values(),
                ],
            ],
        ]);
    }

    public function inventory(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $project = $this->project($filters['project_id'] ?? null);
        $lines = $this->lines($filters, $project?->id);
        $recap = $this->recap($lines);

        return response()->json([
            'data' => [
                'updated_at' => now('Asia/Jakarta')->format('H.i.s'),
                'kpi' => $this->kpi($lines, $recap),
                'inventory' => $recap,
                'transactions' => [
                    'in' => $lines->where('type', 'in')->values(),
                    'out' => $lines->where('type', 'out')->values(),
                    'return' => $lines->where('type', 'return')->values(),
                ],
            ],
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $project = $this->project($filters['project_id'] ?? null);
        $lines = $this->lines($filters, $project?->id);
        $recap = $this->recap($lines);
        $path = $this->writeWorkbook($recap, $lines);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'EXPORT_EXCEL',
            'description' => 'Mengunduh laporan IT Inventory',
            'ip_address' => $request->ip(),
        ]);

        return response()->download(
            $path,
            'IT_Inventory_MEMU_Afrika_' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:export_projects,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function project(?int $projectId): ?ExportProject
    {
        if ($projectId) {
            return ExportProject::where('status', 'active')->findOrFail($projectId);
        }

        return ExportProject::where('status', 'active')->orderBy('id')->first();
    }

    private function lines(array $filters, ?int $projectId): Collection
    {
        $query = $this->lineQuery($filters, $projectId)
            ->orderByDesc('tx.transaction_date')
            ->orderBy('items.item_code');

        return $query->get()->map(fn ($line) => [
            'transaction_id' => $line->transaction_id,
            'type' => $line->type,
            'qty' => (float) $line->qty,
            'transaction_date' => $line->transaction_date,
            'doc_number' => $line->doc_number,
            'surat_jalan_number' => $line->surat_jalan_number,
            'customs_doc_type' => $line->customs_doc_type,
            'customs_doc_number' => $line->customs_doc_number,
            'notes' => $line->transaction_notes,
            'company' => $line->company_code,
            'company_name' => $line->company_name,
            'item_id' => $line->item_id,
            'item_code' => $line->item_code,
            'item_name' => $line->item_name,
            'specification' => $line->specification,
            'unit' => $line->unit,
            'last_activity' => $line->created_at,
        ]);
    }

    private function lineQuery(array $filters, ?int $projectId): Builder
    {
        $query = DB::table('inventory_transaction_items as lines')
            ->join('inventory_transactions as tx', 'tx.id', '=', 'lines.transaction_id')
            ->join('items', 'items.id', '=', 'lines.item_id')
            ->join('companies', 'companies.id', '=', 'items.company_id')
            ->whereNull('tx.deleted_at')
            ->select([
                'lines.transaction_id',
                'lines.item_id',
                'lines.qty',
                'lines.created_at',
                'tx.type',
                'tx.transaction_date',
                'tx.doc_number',
                'tx.surat_jalan_number',
                'tx.customs_doc_type',
                'tx.customs_doc_number',
                'tx.notes as transaction_notes',
                'companies.code as company_code',
                'companies.name as company_name',
                'items.item_code',
                'items.name as item_name',
                'items.specification',
                'items.unit',
            ]);

        if ($projectId) {
            $query->where('tx.project_id', $projectId);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('tx.transaction_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('tx.transaction_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('items.item_code', 'like', "%{$search}%")
                    ->orWhere('items.name', 'like', "%{$search}%")
                    ->orWhere('items.specification', 'like', "%{$search}%")
                    ->orWhere('tx.surat_jalan_number', 'like', "%{$search}%")
                    ->orWhere('tx.customs_doc_number', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function recap(Collection $lines): array
    {
        return $lines->groupBy('item_id')->map(function (Collection $itemLines) {
            $first = $itemLines->first();
            $incoming = $itemLines->where('type', 'in')->sum('qty');
            $outgoing = $itemLines->where('type', 'out')->sum('qty');
            $returned = $itemLines->where('type', 'return')->sum('qty');

            return [
                'item_id' => $first['item_id'],
                'company' => $first['company_code'],
                'company_name' => $first['company_name'],
                'item_code' => $first['item_code'],
                'item_name' => $first['item_name'],
                'specification' => $first['specification'],
                'unit' => $first['unit'],
                'in' => $incoming,
                'out' => $outgoing,
                'return' => $returned,
                'balance' => $incoming - $outgoing + $returned,
                'last_activity' => $itemLines->max('last_activity'),
            ];
        })->values()->all();
    }

    private function kpi(Collection $lines, array $recap): array
    {
        $incoming = $lines->where('type', 'in');
        $outgoing = $lines->where('type', 'out');

        return [
            'in_docs' => $incoming->pluck('transaction_id')->unique()->count(),
            'in_qty' => $incoming->sum('qty'),
            'out_docs' => $outgoing->pluck('transaction_id')->unique()->count(),
            'out_qty' => $outgoing->sum('qty'),
            'sku' => count($recap),
            'balance' => collect($recap)->sum('balance'),
        ];
    }

    private function writeWorkbook(array $recap, Collection $lines): string
    {
        $spreadsheet = new Spreadsheet();
        $this->fillSheet($spreadsheet->getActiveSheet(), 'Rekap Mutasi', [
            'No', 'PT', 'Kode Barang', 'Nama Barang & Spesifikasi', 'Satuan',
            'Barang Masuk', 'Barang Keluar', 'Kembali', 'Saldo Proyek', 'Aktivitas Terakhir',
        ], $recap, fn ($row, $index) => [
            $index + 1, $row['company'], $row['item_code'],
            trim($row['item_name'] . ' ' . ($row['specification'] ?? '')),
            $row['unit'], $row['in'], $row['out'], $row['return'], $row['balance'], $row['last_activity'],
        ]);

        foreach ([
            'in' => ['Barang Masuk', 'Qty Masuk', 'Tanggal Masuk'],
            'out' => ['Barang Keluar', 'Qty Keluar', 'Tanggal Keluar'],
        ] as $type => [$title, $qtyLabel, $dateLabel]) {
            $rows = $lines->where('type', $type)->values()->all();
            $sheet = $spreadsheet->createSheet();
            $this->fillSheet($sheet, $title, [
                'No', 'PT', 'Kode Barang', 'Nama Barang & Spesifikasi', 'Satuan', $qtyLabel,
                $dateLabel, 'No. Dokumen', 'No. Surat Jalan', 'Jenis & No. Dok. Pabean', 'Keterangan',
            ], $rows, fn ($row, $index) => [
                $index + 1, $row['company'], $row['item_code'],
                trim($row['item_name'] . ' ' . ($row['specification'] ?? '')),
                $row['unit'], $row['qty'], $row['transaction_date'], $row['doc_number'],
                $row['surat_jalan_number'],
                trim(($row['customs_doc_type'] ?? '') . ' ' . ($row['customs_doc_number'] ?? '')),
                $row['notes'],
            ]);
        }

        $path = tempnam(storage_path('app'), 'inventory-export-');
        if ($path === false) {
            throw new \RuntimeException('Tidak dapat membuat file sementara untuk ekspor.');
        }

        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    private function fillSheet($sheet, string $title, array $headers, array $rows, callable $rowMapper): void
    {
        $sheet->setTitle($title);
        $sheet->fromArray($headers, null, 'A1');
        foreach ($rows as $index => $row) {
            $sheet->fromArray($rowMapper($row, $index), null, 'A' . ($index + 2));
        }
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
