<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $branch = Branch::factory()->create();
    $this->admin = User::factory()->create(['branch_id' => $branch->id, 'name' => 'Anu Admin']);
    $this->admin->assignRole('Admin');
    $this->customer = Customer::factory()->create(['branch_id' => $branch->id, 'name' => 'Acme Traders']);
    $this->project = Project::factory()->create(['branch_id' => $branch->id, 'name' => 'Sky Tower']);
    $this->actingAs($this->admin);
});

test('a task is created for a customer, assigned, and dragged to done', function () {
    $page = visit('/tasks');
    $page->click('@new-task')
        ->fill('title', 'Send statement')
        ->click('[data-test="task-link-customer"] button')
        ->click('[role="option"]:has-text("Acme Traders")')
        ->click('[data-test="task-link-project"] button')
        ->click('[role="option"]:has-text("Sky Tower")')
        ->click('Select a person')
        ->click('[role="option"]:has-text("Anu Admin")')
        ->click('@save-task')
        ->assertSee('Task created.')
        ->assertSee('Acme Traders')
        ->assertSee('Sky Tower');

    $task = Task::query()->sole();
    expect($task->customer_id)->toBe($this->customer->id)
        ->and($task->project_id)->toBe($this->project->id)
        ->and($task->assigned_to)->toBe($this->admin->id);

    $page->screenshot(true, 'task-board');
    $page->drag("@task-card-{$task->id}", '@task-column-done');
    $page->wait(1);

    // Browsers report a dropdown measured one frame late as an error; it is harmless.
    $errors = collect($page->script('window.__pestBrowser.jsErrors.map((error) => error.message)'))
        ->reject(fn (string $message): bool => str_contains($message, 'ResizeObserver loop'));

    expect($errors->all())->toBe([])
        ->and($task->refresh()->status)->toBe('done');
});

test('a task can be moved and edited from its menu, without dragging', function () {
    $task = Task::factory()->create(['title' => 'Send statement', 'customer_id' => $this->customer->id]);

    $page = visit('/tasks');
    $page->click("@task-menu-{$task->id}")->click('Move to In progress');
    $page->wait(1);
    expect($task->refresh()->status)->toBe('in_progress');

    $page->click("@task-menu-{$task->id}")
        ->click('Edit')
        ->screenshot(true, 'task-edit');
    $page->fill('title', 'Send December statement')
        ->click('@save-task')
        ->assertSee('Task updated.')
        ->assertSee('Send December statement')
        ->assertNoJavaScriptErrors();

    expect($task->refresh())->title->toBe('Send December statement')
        ->customer_id->toBe($this->customer->id)
        ->status->toBe('in_progress');
});

test('the bell shows a newly given task and clears once it is started', function () {
    $boss = User::factory()->create(['name' => 'Binu Boss']);
    $task = Task::factory()->create(['title' => 'Send statement', 'assigned_to' => $this->admin->id, 'created_by' => $boss->id]);

    $page = visit('/dashboard');
    $page->click('@notifications-toggle')
        ->assertSee('Tasks for you')
        ->assertSee('From Binu Boss')
        ->click('View all tasks')
        ->assertPathIs('/tasks');

    $page->click("@task-menu-{$task->id}")->click('Move to In progress');
    $page->wait(1);
    $page->click('@notifications-toggle')
        ->assertSee("You're all caught up.")
        ->assertDontSee('Tasks for you')
        ->assertNoJavaScriptErrors();
});
