<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskClosingNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_add_a_closing_note_to_a_pending_task(): void
    {
        $owner = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Kumpulkan laporan KEPL',
            'type' => 'task',
            'activity_date' => '2026-11-27',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/tasks/{$task->id}/closing-note",
            ['note' => 'Laporan sudah dikumpulkan ke LMS.']
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseMissing('task_closing_notes', [
            'task_id' => $task->id,
        ]);
    }
}