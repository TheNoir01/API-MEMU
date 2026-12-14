<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CctvCamera;
use App\Models\Company;
use App\Models\ExportProject;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function projects()
    {
        return view('admin.projects', [
            'projects' => ExportProject::with('cameras')->latest()->get(),
        ]);
    }

    public function masterData()
    {
        return view('admin.master', [
            'companies' => Company::with('items')->get(),
        ]);
    }

    public function transactions()
    {
        $project = ExportProject::where('status', 'active')->first();
        return view('admin.transactions', [
            'project' => $project,
            'items' => Item::with('company')->get(),
            'transactions' => InventoryTransaction::with('items.item')->latest('transaction_date')->get(),
        ]);
    }

    public function users()
    {
        return view('admin.users', ['users' => User::latest()->get()]);
    }

    public function auditLogs()
    {
        return view('admin.audit', ['logs' => AuditLog::with('user')->latest()->paginate(30)]);
    }

    public function storeProject(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:export_projects,code',
            'name' => 'required|string|max:100',
            'destination' => 'required|string|max:100',
        ]);
        ExportProject::create($data + ['customs_doc_label' => 'PEB / BC 3.0', 'status' => 'active']);
        $this->log('CREATE_PROJECT', 'Menambah proyek ekspor ' . $data['code']);
        return back()->with('success', 'Proyek berhasil ditambahkan.');
    }

    public function storeCamera(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:export_projects,id',
            'name' => 'required|string|max:100',
            'zone' => 'nullable|string|max:100',
            'rtsp_url' => 'required|string',
            'is_active' => 'nullable|boolean',
        ]);
        $data['rtsp_url'] = encrypt($data['rtsp_url']);
        $data['is_active'] = $request->boolean('is_active');
        CctvCamera::create($data);
        $this->log('CREATE_CAMERA', 'Menambah kamera CCTV');
        return back()->with('success', 'Kamera berhasil ditambahkan.');
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'item_code' => 'required|string|max:50',
            'name' => 'required|string|max:150',
            'specification' => 'nullable|string|max:255',
            'unit' => 'required|string|max:30',
        ]);
        $exists = Item::where('company_id', $data['company_id'])->where('item_code', $data['item_code'])->exists();
        if ($exists) return back()->withErrors(['item_code' => 'Kode barang sudah ada untuk PT ini.']);
        Item::create($data);
        $this->log('CREATE_ITEM', 'Menambah barang ' . $data['item_code']);
        return back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function storeTransaction(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:export_projects,id',
            'type' => 'required|in:in,out,return',
            'item_id' => 'required|exists:items,id',
            'qty' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'doc_number' => 'nullable|string|max:100',
            'surat_jalan_number' => 'nullable|string|max:100',
            'customs_doc_type' => 'nullable|string|max:50',
            'customs_doc_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data) {
            $project = ExportProject::whereKey($data['project_id'])->lockForUpdate()->firstOrFail();
            $balance = $this->balance($project->id, $data['item_id']);

            if ($data['type'] === 'out' && (float) $data['qty'] > $balance) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'qty' => 'Saldo tidak mencukupi.',
                ]);
            }

            if ($data['type'] === 'return') {
                $unreturned = $this->unreturned($project->id, $data['item_id']);
                if ((float) $data['qty'] > $unreturned) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['qty' => 'Qty kembali melebihi barang keluar yang belum dikembalikan.']);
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
                'created_by' => auth()->id(),
            ]);
            InventoryTransactionItem::create([
                'transaction_id' => $transaction->id,
                'item_id' => $data['item_id'],
                'qty' => $data['qty'],
            ]);
        });

        $this->log('CREATE_TRANSACTION', 'Mencatat transaksi ' . $data['type'] . ' qty ' . $data['qty']);
        return back()->with('success', 'Transaksi berhasil disimpan.');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:100|unique:users,username',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:super_admin,admin_gudang,bea_cukai',
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;
        User::create($data);
        $this->log('CREATE_USER', 'Menambah akun ' . $data['username']);
        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    private function balance($projectId, $itemId)
    {
        $rows = DB::table('inventory_transactions')
            ->join('inventory_transaction_items', 'inventory_transaction_items.transaction_id', '=', 'inventory_transactions.id')
            ->whereNull('inventory_transactions.deleted_at')
            ->where('inventory_transactions.project_id', $projectId)
            ->where('inventory_transaction_items.item_id', $itemId)
            ->select('inventory_transactions.type', 'inventory_transaction_items.qty')
            ->lockForUpdate()
            ->get();
        return (float) $rows->where('type', 'in')->sum('qty')
            - (float) $rows->where('type', 'out')->sum('qty')
            + (float) $rows->where('type', 'return')->sum('qty');
    }

    private function unreturned($projectId, $itemId)
    {
        $rows = DB::table('inventory_transactions')
            ->join('inventory_transaction_items', 'inventory_transaction_items.transaction_id', '=', 'inventory_transactions.id')
            ->whereNull('inventory_transactions.deleted_at')
            ->where('inventory_transactions.project_id', $projectId)
            ->where('inventory_transaction_items.item_id', $itemId)
            ->select('inventory_transactions.type', 'inventory_transaction_items.qty')
            ->lockForUpdate()
            ->get();
        return (float) $rows->where('type', 'out')->sum('qty') - (float) $rows->where('type', 'return')->sum('qty');
    }

    private function log($action, $description)
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}
