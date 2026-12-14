<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CctvCamera;
use App\Models\ExportProject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ExportProject::with('cameras:id,project_id,name,zone,is_active,status')
                ->withCount('cameras')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:export_projects,code'],
            'name' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:100'],
            'customs_doc_label' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'completed'])],
        ]);

        $project = ExportProject::create($data);
        $this->audit($request, 'CREATE_PROJECT', "Menambahkan proyek {$project->name} ({$project->code})");

        return response()->json(['data' => $project], 201);
    }

    public function show(ExportProject $project): JsonResponse
    {
        return response()->json([
            'data' => $project->load('cameras:id,project_id,name,zone,is_active,status'),
        ]);
    }

    public function update(Request $request, ExportProject $project): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('export_projects', 'code')->ignore($project->id)],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'destination' => ['sometimes', 'required', 'string', 'max:100'],
            'customs_doc_label' => ['sometimes', 'required', 'string', 'max:100'],
            'status' => ['sometimes', 'required', Rule::in(['active', 'completed'])],
        ]);

        $project->update($data);
        $this->audit($request, 'UPDATE_PROJECT', "Memperbarui proyek {$project->name} ({$project->code})");

        return response()->json(['data' => $project->fresh()]);
    }

    public function destroy(Request $request, ExportProject $project): JsonResponse
    {
        if ($project->inventoryTransactions()->exists()) {
            return response()->json([
                'message' => 'Proyek tidak dapat dihapus karena sudah memiliki transaksi.',
            ], 409);
        }

        $project->delete();
        $this->audit($request, 'DELETE_PROJECT', "Menghapus proyek {$project->name} ({$project->code})");

        return response()->json(['message' => 'Proyek berhasil dihapus.']);
    }

    public function cameras(ExportProject $project): JsonResponse
    {
        return response()->json([
            'data' => $project->cameras()->orderBy('name')->get([
                'id', 'project_id', 'name', 'zone', 'stream_path', 'is_active', 'status',
            ]),
        ]);
    }

    public function storeCamera(Request $request, ExportProject $project): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'zone' => ['nullable', 'string', 'max:100'],
            'rtsp_url' => ['required', 'string', 'max:2048', 'regex:~^rtsps?://~i'],
            'stream_path' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $camera = $project->cameras()->create([
            ...$data,
            'rtsp_url' => encrypt($data['rtsp_url']),
            'is_active' => $request->boolean('is_active'),
        ]);
        $this->audit($request, 'CREATE_CAMERA', "Menambahkan kamera {$camera->name}");

        return response()->json([
            'data' => $camera->only(['id', 'project_id', 'name', 'zone', 'stream_path', 'is_active', 'status']),
        ], 201);
    }

    public function updateCamera(Request $request, CctvCamera $camera): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'zone' => ['sometimes', 'nullable', 'string', 'max:100'],
            'rtsp_url' => ['sometimes', 'required', 'string', 'max:2048', 'regex:~^rtsps?://~i'],
            'stream_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('rtsp_url', $data)) {
            $data['rtsp_url'] = encrypt($data['rtsp_url']);
        }

        $camera->update($data);
        $this->audit($request, 'UPDATE_CAMERA', "Memperbarui kamera {$camera->name}");

        return response()->json([
            'data' => $camera->only(['id', 'project_id', 'name', 'zone', 'stream_path', 'is_active', 'status']),
        ]);
    }

    public function destroyCamera(Request $request, CctvCamera $camera): JsonResponse
    {
        $name = $camera->name;
        $camera->delete();
        $this->audit($request, 'DELETE_CAMERA', "Menghapus kamera {$name}");

        return response()->json(['message' => 'Kamera berhasil dihapus.']);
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
