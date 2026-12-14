<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ExportProject;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PortalController extends Controller
{
    public function index(Request $request)
    {
        $project = ExportProject::where('status', 'active')->first();
        return view('portal', [
            'project' => $project,
            'cameras' => $project?->cameras()->where('is_active', true)->get() ?? collect(),
            'inventory' => $this->inventoryData($request, $project),
            'transactions' => $this->transactionsData($request, $project),
        ]);
    }

    public function inventory(Request $request)
    {
        $project = ExportProject::where('status', 'active')->first();
        return response()->json([
            'updated_at' => now()->format('H.i.s'),
            'kpi' => $this->kpi($project),
            'inventory' => $this->inventoryData($request, $project),
        ]);
    }

    private function kpi($project)
    {
        $query = InventoryTransactionItem::query()
            ->join('inventory_transactions', 'inventory_transactions.id', '=', 'inventory_transaction_items.transaction_id')
            ->whereNull('inventory_transactions.deleted_at');
        if ($project) $query->where('inventory_transactions.project_id', $project->id);

        $in = (clone $query)->where('inventory_transactions.type', 'in');
        $out = (clone $query)->where('inventory_transactions.type', 'out');

        $inRows = (clone $in)->get();
        $outRows = (clone $out)->get();
        $inventory = $this->inventoryData(request(), $project);

        return [
            'in_docs' => $inRows->pluck('transaction_id')->unique()->count(),
            'in_qty' => (float) $inRows->sum('qty'),
            'out_docs' => $outRows->pluck('transaction_id')->unique()->count(),
            'out_qty' => (float) $outRows->sum('qty'),
            'sku' => collect($inventory)->count(),
            'balance' => collect($inventory)->sum(fn ($row) => (float) $row['balance']),
        ];
    }

    private function inventoryData(Request $request, $project)
    {
        $query = InventoryTransactionItem::with(['item.company', 'item'])
            ->join('inventory_transactions', 'inventory_transactions.id', '=', 'inventory_transaction_items.transaction_id')
            ->select('inventory_transaction_items.*', 'inventory_transactions.type as transaction_type',
                'inventory_transactions.transaction_date', 'inventory_transactions.surat_jalan_number',
                'inventory_transactions.customs_doc_number')
            ->whereNull('inventory_transactions.deleted_at');
        if ($project) $query->where('inventory_transactions.project_id', $project->id);

        $search = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom) $query->whereDate('inventory_transactions.transaction_date', '>=', $dateFrom);
        if ($dateTo) $query->whereDate('inventory_transactions.transaction_date', '<=', $dateTo);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('item', fn ($i) => $i->where('item_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('specification', 'like', "%{$search}%"))
                    ->orWhere('inventory_transactions.surat_jalan_number', 'like', "%{$search}%")
                    ->orWhere('inventory_transactions.customs_doc_number', 'like', "%{$search}%");
            });
        }

        $rows = $query->get();
        return $rows->groupBy('item_id')->map(function ($mutations) {
            $item = $mutations->first()->item;
            $in = (float) $mutations->where('transaction_type', 'in')->sum('qty');
            $out = (float) $mutations->where('transaction_type', 'out')->sum('qty');
            $returned = (float) $mutations->where('transaction_type', 'return')->sum('qty');
            if (!isset($mutations->first()->transaction_type)) {
                $in = (float) $mutations->filter(fn ($r) => \App\Models\InventoryTransaction::withTrashed()->find($r->transaction_id)?->type === 'in')->sum('qty');
            }
            return [
                'company' => $item?->company?->code,
                'code' => $item?->item_code,
                'name' => $item?->name,
                'specification' => $item?->specification,
                'unit' => $item?->unit,
                'in' => $in,
                'out' => $out,
                'return' => $returned,
                'balance' => $in - $out + $returned,
                'last_activity' => $mutations->max('inventory_transaction_items.created_at'),
            ];
        })->values()->all();
    }

    private function transactionsData(Request $request, $project)
    {
        $query = InventoryTransaction::with('items.item')->latest('transaction_date');
        if ($project) $query->where('project_id', $project->id);
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('surat_jalan_number', 'like', "%{$search}%")
                    ->orWhere('customs_doc_number', 'like', "%{$search}%")
                    ->orWhere('doc_number', 'like', "%{$search}%");
            });
        }
        return $query->get();
    }

    public function export(Request $request)
    {
        $project = ExportProject::where('status', 'active')->first();
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'EXPORT_EXCEL',
            'description' => 'Mengunduh laporan IT Inventory',
            'ip_address' => $request->ip(),
        ]);
        $inventory = $this->inventoryData($request, $project);
        $transactions = $this->transactionsData($request, $project);
        return \Illuminate\Support\Facades\Response::download(
            $this->createXlsxExport($inventory, $transactions),
            'IT_Inventory_MEMU_Afrika_' . now()->format('Ymd') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function createXlsxExport($inventory, $transactions)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Mutasi');
        $headers = ['No', 'PT', 'Kode Barang', 'Nama Barang & Spesifikasi', 'Satuan', 'Barang Masuk', 'Barang Keluar', 'Kembali', 'Saldo Proyek', 'Aktivitas Terakhir'];
        $sheet->fromArray($headers, null, 'A1');
        foreach ($inventory as $i => $row) {
            $sheet->fromArray([
                $i + 1, $row['company'], $row['code'],
                trim($row['name'] . ' - ' . ($row['specification'] ?? ''), ' -'),
                $row['unit'], $row['in'], $row['out'], $row['return'], $row['balance'], $row['last_activity'],
            ], null, 'A' . ($i + 2));
        }

        $incoming = $spreadsheet->createSheet()->setTitle('Barang Masuk');
        $incomingHeaders = ['No', 'PT', 'Kode Barang', 'Nama Barang & Spesifikasi', 'Satuan', 'Qty Masuk', 'Tanggal Masuk', 'No. Dokumen', 'No. Surat Jalan', 'Jenis & No. Dok. Pabean', 'Keterangan'];
        $incoming->fromArray($incomingHeaders, null, 'A1');
        $inRow = 2;
        foreach ($transactions->where('type', 'in') as $transaction) {
            foreach ($transaction->items as $line) {
                $incoming->fromArray([
                    $inRow - 1, $line->item->company->code, $line->item->item_code,
                    trim($line->item->name . ' - ' . ($line->item->specification ?? ''), ' -'),
                    $line->item->unit, $line->qty, $transaction->transaction_date->format('d/m/Y'),
                    $transaction->doc_number, $transaction->surat_jalan_number,
                    trim(($transaction->customs_doc_type ?? '') . ' ' . ($transaction->customs_doc_number ?? '')),
                    $transaction->notes,
                ], null, 'A' . $inRow++);
            }
        }

        $outgoing = $spreadsheet->createSheet()->setTitle('Barang Keluar');
        $outgoingHeaders = ['No', 'PT', 'Kode Barang', 'Nama Barang & Spesifikasi', 'Satuan', 'Qty Keluar', 'Tanggal Keluar', 'No. Dokumen', 'No. Surat Jalan', 'Jenis & No. Dok. Pabean', 'Keterangan'];
        $outgoing->fromArray($outgoingHeaders, null, 'A1');
        $outRow = 2;
        foreach ($transactions->where('type', 'out') as $transaction) {
            foreach ($transaction->items as $line) {
                $outgoing->fromArray([
                    $outRow - 1, $line->item->company->code, $line->item->item_code,
                    trim($line->item->name . ' - ' . ($line->item->specification ?? ''), ' -'),
                    $line->item->unit, $line->qty, $transaction->transaction_date->format('d/m/Y'),
                    $transaction->doc_number, $transaction->surat_jalan_number,
                    trim(($transaction->customs_doc_type ?? '') . ' ' . ($transaction->customs_doc_number ?? '')),
                    $transaction->notes,
                ], null, 'A' . $outRow++);
            }
        }

        foreach ($spreadsheet->getAllSheets() as $sheetItem) {
            foreach (range('A', 'K') as $column) {
                $sheetItem->getColumnDimension($column)->setAutoSize(true);
            }
            $sheetItem->getStyle('A1:K1')->getFont()->setBold(true);
        }

        $path = storage_path('app/IT_Inventory_' . uniqid() . '.xlsx');
        (new Xlsx($spreadsheet))->save($path);
        return $path;
    }
}
