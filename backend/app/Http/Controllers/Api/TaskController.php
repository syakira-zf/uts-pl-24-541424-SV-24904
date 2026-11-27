<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // GET /api/tasks
    public function index(Request $request): JsonResponse
    {
        $tasks = Task::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Daftar tugas berhasil diambil',
            'data' => $tasks,
        ], 200);
    }

    // POST /api/tasks
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            Log::warning('TASK_VALIDATION_FAILED', [
                'actor' => 'authenticated_user',
                'action' => 'create_task',
                'reason' => 'validation_failed',
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'result' => 'rejected',
            ]);

            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $task = Task::create([
                ...$validator->validated(),
                'user_id' => $request->user()->id,
            ]);

            Log::info('TASK_CREATED', [
                'actor' => 'authenticated_user',
                'action' => 'create_task',
                'reason' => 'validation_passed',
                'result' => 'success',
            ]);

            return response()->json([
                'message' => 'Tugas berhasil ditambahkan',
                'data' => $task,
            ], 201);
        } catch (\Throwable $e) {
            Log::error('TASK_CREATE_FAILED', [
                'actor' => 'authenticated_user',
                'action' => 'create_task',
                'reason' => 'task_storage_failed',
                'error_type' => get_class($e),
                'error_code' => (string) $e->getCode(),
                'result' => 'failed',
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat menyimpan tugas.',
            ], 500);
        }
    }

    // GET /api/tasks/{task}
    public function show(Request $request, string $task): JsonResponse
    {
        $item = $this->findOwnedTask($request, $task);
        $item->load('closingNote');

        return response()->json([
            'message' => 'Detail tugas berhasil diambil',
            'data' => $item,
        ], 200);
    }

    // POST /api/tasks/{task}/closing-note
    public function storeClosingNote(Request $request, string $task): JsonResponse
    {
        try {
            return DB::transaction(function () use ($request, $task): JsonResponse {
                $item = $this->findOwnedTask($request, $task, lock: true);

                $validated = $request->validate([
                    'note' => ['required', 'string', 'max:250'],
                ]);

                if ($item->status !== 'completed') {
                    return response()->json([
                        'message' => 'Catatan hanya bisa ditambahkan pada tugas yang sudah selesai.',
                        'errors' => [
                            'status' => ['Tugas harus berstatus completed.'],
                        ],
                    ], 422);
                }

                $closingNote = $item->closingNote()->create([
                    'note' => $validated['note'],
                ]);

                return response()->json([
                    'data' => $closingNote->only(['id', 'task_id', 'note']),
                ], 201);
            });
        } catch (UniqueConstraintViolationException $exception) {
            return response()->json([
                'message' => 'Tugas sudah memiliki catatan penutupan.',
            ], 409);
        }
    }

    // PUT /api/tasks/{task}
    public function update(Request $request, string $task): JsonResponse
    {
        $item = $this->findOwnedTask($request, $task);
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            Log::warning('TASK_VALIDATION_FAILED', [
                'actor' => 'authenticated_user',
                'action' => 'update_task',
                'reason' => 'validation_failed',
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'result' => 'rejected',
            ]);

            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->update($validator->validated());

        Log::info('TASK_UPDATED', [
            'actor' => 'authenticated_user',
            'action' => 'update_task',
            'reason' => 'validation_passed',
            'result' => 'success',
        ]);

        return response()->json([
            'message' => 'Tugas berhasil diperbarui',
            'data' => $item->fresh(),
        ], 200);
    }

    // DELETE /api/tasks/{task}
    public function destroy(Request $request, string $task): JsonResponse
    {
        $item = $this->findOwnedTask($request, $task);
        $item->delete();

        Log::info('TASK_DELETED', [
            'actor' => 'authenticated_user',
            'action' => 'delete_task',
            'reason' => 'delete_completed',
            'result' => 'success',
        ]);

        return response()->json([
            'message' => 'Tugas berhasil dihapus',
        ], 200);
    }

    private function findOwnedTask(
        Request $request,
        string $id,
        bool $lock = false
    ): Task {
        $query = Task::where('user_id', $request->user()->id);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => [
                'required',
                Rule::in(['task', 'meeting', 'event', 'study', 'personal']),
            ],
            'activity_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'deadline' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed'])],
        ];
    }
}