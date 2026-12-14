<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExportProject;
use App\Models\InventoryTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:export_projects,id'],
            'type' => ['nullable', Rule::in(['in', 'out', 'return'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = InventoryTransaction::with('items.item.company')->latest('transaction_date');
        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($builder) => $builder
                ->where('doc_number', 'like', "%{$search}%")
                ->orWhere('surat_jalan_number', 'like', "%{$search}%")
                ->orWhere('customs_doc_number', 'like', "%{$search}%")
                ->orWhereHas('items.item', fn ($itemQuery) => $itemQuery
                    ->where('item_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('specification', 'like', "%{$search}%")));
        }

        $transactions = $query->paginate(min((int) $request->input('per_page', 50), 100));

        return response()->json([
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'exists:export_projects,id'],
            'type' => ['required', Rule::in(['in', 'out', 'return'])],
            'doc_number' => ['nullable', 'string', 'max:100'],
            'surat_jalan_number' => ['nullable', 'string', 'max:100'],
            'customs_doc_type' => ['nullable', 'string', 'max:50'],
            'customs_doc_number' => ['nullable', 'string', 'max:100'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
        ]);

        $transaction = DB::transaction(function () use ($data, $request) {
            $project = ExportProject::whereKey($data['project_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            foreach ($data['items'] as $line) {
                $item = DB::table('items')->where('id', $line['item_id'])->lockForUpdate()->first();
                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'Barang tidak ditemukan.']);
                }

                $totals = DB::table('inventory_transactions as tx')
                    ->join('inventory_transaction_items as lines', 'lines.transaction_id', '=', 'tx.id')
                    ->whereNull('tx.deleted_at')
                    ->where('tx.project_id', $project->id)
                    ->where('lines.item_id', $item->id)
                    ->select('tx.type', 'lines.qty')
                    ->lockForUpdate()
                    ->get();

                $balance = (float) $totals->where('type', 'in')->sum('qty')
                    - (float) $totals->where('type', 'out')->sum('qty')
                    + (float) $totals->where('type', 'return')->sum('qty');
                $outstanding = (float) $totals->where('type', 'out')->sum('qty')
                    - (float) $totals->where('type', 'return')->sum('qty');

                if ($data['type'] === 'out' && (float) $line['qty'] > $balance) {
                    throw ValidationException::withMessages([
                        'items' => "Saldo {$item->item_code} tidak mencukupi.",
                    ]);
                }
                if ($data['type'] === 'return' && (float) $line['qty'] > $outstanding) {
                    throw ValidationException::withMessages([
                        'items' => "Qty kembali {$item->item_code} melebihi barang keluar yang belum dikembalikan.",
                    ]);
                }
            }

            $transaction = InventoryTransaction::create([
                'project_id' => $project->id,
                'type' => $data['type'],
                'doc_number' => $data['doc_number'] ?? null,
                'surat_jalan_number' => $data['surat_jalan_number'] ?? null,
                'customs_doc_type' => $data['customs_doc_type'] ?? null,
                'customs_doc_number' => $data['customs_doc_number'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['items'] as $line) {
                $transaction->items()->create([
                    'item_id' => $line['item_id'],
                    'qty' => $line['qty'],
                ]);
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'CREATE_TRANSACTION',
                'description' => "Mencatat transaksi {$data['type']} {$transaction->doc_number}",
                'ip_address' => $request->ip(),
            ]);

            return $transaction->load('items.item.company');
        });

        return response()->json(['data' => $transaction], 201);
    }
}
