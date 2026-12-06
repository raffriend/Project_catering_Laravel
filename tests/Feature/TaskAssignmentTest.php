<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Task;
use Mockery;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected $owner;
    protected $admin;
    protected $cook;
    protected $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        // Create users with needed roles
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->cook = User::factory()->create(['role' => 'cook']);
        $this->cashier = User::factory()->create(['role' => 'cashier']);
    }

    /** @test */
    public function owner_can_change_assignee_and_history_is_recorded()
    {
        $cook2 = User::factory()->create(['role' => 'cook']);
        $task = Task::factory()->create([
            'type' => 'cooking',
            'assignee_id' => $this->cook->id,
        ]);
        $this->actingAs($this->owner);
        $response = $this->patchJson(route('admin.tasks.assignee', $task), [
            'assignee_id' => $cook2->id,
        ]);
        $response->assertOk();
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => $cook2->id,
        ]);
        $this->assertDatabaseHas('task_histories', [
            'task_id' => $task->id,
            'old_assignee_id' => $this->cook->id,
            'new_assignee_id' => $cook2->id,
        ]);
    }

    /** @test */
    public function transaction_is_rolled_back_on_history_failure()
    {
        $cook2 = User::factory()->create(['role' => 'cook']);
        $task = Task::factory()->create([
            'type' => 'cooking',
            'assignee_id' => $this->cook->id,
        ]);

        $this->actingAs($this->owner);

        // Mock TaskHistory to throw an exception when create is called
        Mockery::mock('overload:App\\Models\\TaskHistory')
            ->shouldReceive('create')
            ->andThrow(new \Exception('Forced failure'));

        $response = $this->patchJson(route('admin.tasks.assignee', $task), [
            'assignee_id' => $cook2->id,
        ]);
        // Expect server error due to exception
        $response->assertStatus(500);

        // Verify that the task's assignee was not changed
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => $this->cook->id,
        ]);
    }
}
