<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    private function createCoupleWithWedding(): array
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Anuki & Malith Kandy Wedding',
            'bride_name' => 'Anuki',
            'groom_name' => 'Malith',
            'wedding_date' => now()->addDays(120)->toDateString(),
            'ceremony_type' => 'poruwa',
            'location' => 'kandy',
            'guest_count_target' => 200,
            'total_budget' => 1500000,
            'status' => 'active',
        ]);

        return [$couple, $wedding];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('workspace.checklist'))->assertRedirect(route('login'));
    }

    public function test_checklist_shows_real_empty_metrics_without_hardcoded_demo_copy(): void
    {
        [$couple] = $this->createCoupleWithWedding();

        $this->actingAs($couple)
            ->get(route('workspace.checklist'))
            ->assertOk()
            ->assertSee('0 of 0 Done')
            ->assertDontSee('34 of 48 Done')
            ->assertDontSee('Need an extra hand coordinating rituals?')
            ->assertDontSee('Assigned: Shenali');
    }

    public function test_couple_can_seed_starter_tasks_and_crud_syncs_kpis(): void
    {
        [$couple, $wedding] = $this->createCoupleWithWedding();

        // Seed starter tasks (6 items)
        $this->actingAs($couple)
            ->post(route('workspace.checklist.defaults', ['wedding_id' => $wedding->id]))
            ->assertRedirect(route('workspace.checklist', ['wedding_id' => $wedding->id]));

        $this->assertSame(6, $wedding->tasks()->count());

        // Add an overdue Poruwa task + a completed task
        $this->actingAs($couple)
            ->post(route('workspace.checklist.tasks.store'), [
                'wedding_id' => $wedding->id,
                'title' => 'Confirm Jayamangala Gatha choir',
                'category' => 'Poruwa & Rituals',
                'priority' => 'high',
                'due_date' => now()->subDays(2)->toDateString(),
            ])
            ->assertRedirect();

        $task = $wedding->tasks()->where('title', 'Confirm Jayamangala Gatha choir')->firstOrFail();

        // Toggle via JSON and verify live Milestone Velocity stats (1 of 7 = 14%)
        $this->actingAs($couple)
            ->patchJson(route('workspace.checklist.tasks.toggle', $task))
            ->assertOk()
            ->assertJson([
                'id' => $task->id,
                'is_completed' => true,
                'stats' => [
                    'total_count' => 7,
                    'done_count' => 1,
                    'velocity_pct' => 14,
                    'cultural_total' => 3,
                    'cultural_done' => 1,
                    'cultural_pct' => 33,
                ],
            ]);

        // Edit task
        $this->actingAs($couple)
            ->put(route('workspace.checklist.tasks.update', $task), [
                'title' => 'Confirm Ashtaka & Jayamangala Gatha choir',
                'category' => 'Poruwa & Rituals',
                'priority' => 'medium',
                'due_date' => now()->addDays(6)->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'title' => 'Confirm Ashtaka & Jayamangala Gatha choir',
            'priority' => 'medium',
        ]);

        // Re-check rendered KPI reflects 1 of 7 Done & 14%
        $this->actingAs($couple)
            ->get(route('workspace.checklist'))
            ->assertOk()
            ->assertSee('1 of 7 Done')
            ->assertSee('1 of 3 cultural');

        // Delete task -> drops back to 0 of 6 Done
        $this->actingAs($couple)
            ->delete(route('workspace.checklist.tasks.destroy', $task))
            ->assertRedirect();

        $this->assertDatabaseMissing('wedding_tasks', ['id' => $task->id]);
        $this->assertSame(6, $wedding->tasks()->count());
    }

    public function test_other_couple_cannot_modify_or_delete_tasks(): void
    {
        [$owner, $wedding] = $this->createCoupleWithWedding();
        $stranger = User::factory()->create(['role' => 'couple']);

        $task = WeddingTask::create([
            'wedding_id' => $wedding->id,
            'title' => 'Private fitting appointment',
            'category' => 'Attire & MUA',
            'priority' => 'high',
            'is_completed' => false,
        ]);

        $this->actingAs($stranger)
            ->patchJson(route('workspace.checklist.tasks.toggle', $task))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->put(route('workspace.checklist.tasks.update', $task), [
                'title' => 'Tampered title',
                'priority' => 'low',
            ])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->delete(route('workspace.checklist.tasks.destroy', $task))
            ->assertForbidden();
    }
}
