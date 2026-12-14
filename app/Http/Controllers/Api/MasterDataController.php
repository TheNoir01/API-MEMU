<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\InventoryTransactionItem;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Company::withCount('items')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:companies,code'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $company = Company::create($data);
        $this->audit($request, 'CREATE_COMPANY', "Menambahkan PT {$company->name}");

        return response()->json(['data' => $company], 201);
    }

    public function show(Company $company): JsonResponse
    {
        return response()->json(['data' => $company->load('items')]);
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('companies', 'code')->ignore($company->id)],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
        ]);

        $company->update($data);
        $this->audit($request, 'UPDATE_COMPANY', "Memperbarui PT {$company->name}");

        return response()->json(['data' => $company->fresh()]);
    }

    public function destroy(Request $request, Company $company): JsonResponse
    {
        if ($company->items()->exists()) {
            return response()->json(['message' => 'PT tidak dapat dihapus selama masih memiliki barang.'], 409);
        }

        $name = $company->name;
        $company->delete();
        $this->audit($request, 'DELETE_COMPANY', "Menghapus PT {$name}");

        return response()->json(['message' => 'PT berhasil dihapus.']);
    }

    public function items(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = Item::with('company:id,code,name')->orderBy('item_code');
        if (! empty($data['company_id'])) {
            $query->where('company_id', $data['company_id']);
        }
        if (! empty($data['search'])) {
            $search = $data['search'];
            $query->where(fn ($builder) => $builder
                ->where('item_code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('specification', 'like', "%{$search}%"));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'item_code' => [
                'required', 'string', 'max:50',
                Rule::unique('items', 'item_code')->where('company_id', $request->input('company_id')),
            ],
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'hs_code' => ['nullable', 'string', 'max:30'],
        ]);

        $item = Item::create($data);
        $this->audit($request, 'CREATE_ITEM', "Menambahkan barang {$item->item_code}");

        return response()->json(['data' => $item->load('company:id,code,name')], 201);
    }

    public function updateItem(Request $request, Item $item): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['sometimes', 'required', 'exists:companies,id'],
            'item_code' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('items', 'item_code')->where('company_id', $request->input('company_id', $item->company_id))->ignore($item->id),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'specification' => ['sometimes', 'nullable', 'string', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:30'],
            'hs_code' => ['sometimes', 'nullable', 'string', 'max:30'],
        ]);

        $item->update($data);
        $this->audit($request, 'UPDATE_ITEM', "Memperbarui barang {$item->item_code}");

        return response()->json(['data' => $item->fresh()->load('company:id,code,name')]);
    }

    public function destroyItem(Request $request, Item $item): JsonResponse
    {
        if (InventoryTransactionItem::where('item_id', $item->id)->exists()) {
            return response()->json(['message' => 'Barang tidak dapat dihapus karena sudah digunakan dalam transaksi.'], 409);
        }

        $code = $item->item_code;
        $item->delete();
        $this->audit($request, 'DELETE_ITEM', "Menghapus barang {$code}");

        return response()->json(['message' => 'Barang berhasil dihapus.']);
    }

    private function audit(Request $request, string $action, string $description): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
