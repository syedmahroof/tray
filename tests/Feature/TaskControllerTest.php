<?php

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->admin->assignRole('Admin');
    $this->executive = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->executive->assignRole('Sales Executive');
});

test('users without permission cannot open or change the board', function () {
    $task = Task::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('tasks.index'))->assertForbidden();
    $this->post(route('tasks.store'), ['title' => 'Send statement'])->assertForbidden();
    $this->patch(route('tasks.status', $task), ['status' => 'done'])->assertForbidden();
    $this->delete(route('tasks.destroy', $task))->assertForbidden();
});

test('a task about a customer can be given to someone', function () {
    $customer = Customer::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)->post(route('tasks.store'), [
        'title' => 'Send statement',
        'customer_id' => $customer->id,
        'assigned_to' => $this->executive->id,
        'due_date' => '2027-01-05',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $task = Task::query()->sole();
    expect($task->status)->toBe('todo')
        ->and($task->created_by)->toBe($this->admin->id)
        ->and($task->company_id)->toBe($this->branch->company_id);

    $this->actingAs($this->executive)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page
            ->component('tasks/Index')
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Send statement')
            ->where('tasks.0.due_date', '2027-01-05')
            ->where('tasks.0.links.0', ['kind' => 'customer', 'id' => $customer->id, 'name' => $customer->name, 'url' => route('customers.show', $customer)])
            ->where('tasks.0.assignee.name', $this->executive->name));
});

test('a task needs a title and real choices', function () {
    $this->actingAs($this->admin)
        ->post(route('tasks.store'), ['title' => '', 'customer_id' => 999, 'assigned_to' => 999, 'due_date' => 'soon'])
        ->assertSessionHasErrors(['title', 'customer_id', 'assigned_to', 'due_date']);
});

test('people only see and change tasks they were given or created', function () {
    $given = Task::factory()->create(['assigned_to' => $this->executive->id]);
    $created = Task::factory()->create(['created_by' => $this->executive->id, 'assigned_to' => $this->admin->id]);
    $other = Task::factory()->create(['assigned_to' => $this->admin->id]);

    $this->actingAs($this->executive)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page->where('tasks', fn ($tasks) => $tasks->pluck('id')->sort()->values()->all() === [$given->id, $created->id]));

    $this->put(route('tasks.update', $other), ['title' => 'Mine now'])->assertNotFound();
    $this->patch(route('tasks.status', $other), ['status' => 'done'])->assertNotFound();
    $this->delete(route('tasks.destroy', $other))->assertNotFound();

    $this->actingAs($this->admin)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page->has('tasks', 3));
});

test('the customer is named even when it belongs to a branch the assignee cannot open', function () {
    $customer = Customer::factory()->create(['branch_id' => Branch::factory()->create(['company_id' => $this->branch->company_id])->id]);
    Task::factory()->create(['assigned_to' => $this->executive->id, 'customer_id' => $customer->id]);

    $this->actingAs($this->executive)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page
            ->where('tasks.0.links.0.name', $customer->name)
            ->where('tasks.0.links.0.url', null)
            ->loadDeferredProps(fn ($reload) => $reload->has('linkOptions.customer', 0)));
});

test('a task moves between columns', function () {
    $task = Task::factory()->create(['assigned_to' => $this->executive->id]);

    $this->actingAs($this->executive)->patch(route('tasks.status', $task), ['status' => 'done'])->assertRedirect();
    expect($task->fresh()->status)->toBe('done');

    $this->patch(route('tasks.status', $task), ['status' => 'nope'])->assertSessionHasErrors('status');
});

test('a task can be edited without losing its column, and deleted', function () {
    $task = Task::factory()->create(['status' => 'in_progress']);

    $this->actingAs($this->admin)
        ->put(route('tasks.update', $task), ['title' => 'Call back', 'assigned_to' => $this->executive->id])
        ->assertSessionHasNoErrors();

    expect($task->refresh())->title->toBe('Call back')
        ->assigned_to->toBe($this->executive->id)
        ->status->toBe('in_progress');

    $this->delete(route('tasks.destroy', $task))->assertRedirect();
    $this->assertModelMissing($task);
});

test('the board can be narrowed to one person', function () {
    $task = Task::factory()->create(['assigned_to' => $this->executive->id]);
    Task::factory()->create(['assigned_to' => $this->admin->id]);

    $this->actingAs($this->admin)->get(route('tasks.index', ['assigned_to' => $this->executive->id]))
        ->assertInertia(fn ($page) => $page->has('tasks', 1)->where('tasks.0.id', $task->id));
});

test('each company keeps its own tasks', function () {
    $longLast = Company::query()->where('name', 'Long Last')->sole();
    $theirs = Task::factory()->create(['company_id' => $longLast->id]);
    $theirBranch = Branch::factory()->create(['company_id' => $longLast->id]);
    $theirCustomer = Customer::factory()->create(['branch_id' => $theirBranch->id]);
    $theirUser = User::factory()->create(['branch_id' => $theirBranch->id]);

    $this->actingAs($this->admin)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page->has('tasks', 0));
    $this->delete(route('tasks.destroy', $theirs))->assertNotFound();
    $this->post(route('tasks.store'), ['title' => 'Send statement', 'customer_id' => $theirCustomer->id, 'assigned_to' => $theirUser->id])
        ->assertSessionHasErrors(['customer_id', 'assigned_to']);
});

test('someone viewing both companies says which one a new task is for', function () {
    $owner = User::factory()->hasAttached(Company::all())->create(['branch_id' => $this->branch->id]);
    $owner->assignRole('Super Admin');
    $longLast = Company::query()->where('name', 'Long Last')->sole();

    $this->actingAs($owner)->post(route('tasks.store'), ['title' => 'Send statement'])->assertSessionHasErrors('company_id');
    $this->post(route('tasks.store'), ['title' => 'Send statement', 'company_id' => $longLast->id])->assertSessionHasNoErrors();

    expect(Task::query()->withoutGlobalScopes()->sole()->company_id)->toBe($longLast->id);
});

test('the bell shows tasks others gave you until you start them', function () {
    $given = Task::factory()->create(['title' => 'Send statement', 'assigned_to' => $this->executive->id, 'created_by' => $this->admin->id]);
    Task::factory()->create(['assigned_to' => $this->executive->id, 'created_by' => $this->executive->id]);
    Task::factory()->create(['assigned_to' => $this->admin->id, 'created_by' => $this->executive->id]);
    Task::factory()->done()->create(['assigned_to' => $this->executive->id, 'created_by' => $this->admin->id]);

    $this->actingAs($this->executive)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('taskAlerts.total', 1)
            ->where('taskAlerts.items.0.title', 'Send statement')
            ->where('taskAlerts.items.0.from', $this->admin->name));

    $this->patch(route('tasks.status', $given), ['status' => 'in_progress']);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('taskAlerts.total', 0));
});

test('a task can be about a contact, builder, project, enquiry and quotation at once', function () {
    $in = ['branch_id' => $this->branch->id];
    $contact = Contact::factory()->create([...$in, 'name' => 'Ravi']);
    $builder = Builder::factory()->create([...$in, 'name' => 'Skyline']);
    $project = Project::factory()->create([...$in, 'name' => 'Tower', 'builder_id' => $builder->id]);
    $enquiry = Enquiry::factory()->create([...$in, 'contact_id' => $contact->id]);
    $quotation = Quotation::factory()->create([...$in, 'contact_id' => $contact->id]);

    $this->actingAs($this->admin)->post(route('tasks.store'), [
        'title' => 'Follow up',
        'assigned_to' => $this->executive->id,
        'contact_id' => $contact->id,
        'builder_id' => $builder->id,
        'project_id' => $project->id,
        'enquiry_id' => $enquiry->id,
        'quotation_id' => $quotation->id,
    ])->assertSessionHasNoErrors();

    $names = ['Ravi', 'Skyline', 'Tower', "#{$enquiry->id} — Ravi", $quotation->number];

    $this->actingAs($this->executive)->get(route('tasks.index'))->assertInertia(fn ($page) => $page
        ->where('tasks.0.links', fn ($links) => $links->pluck('name')->all() === $names
            && $links->pluck('url')->filter()->count() === 5)
        ->where('taskAlerts.items.0.about', implode(', ', $names))
        ->loadDeferredProps(fn ($reload) => $reload
            ->where('linkOptions.quotation.0.name', $quotation->number)
            ->where('linkOptions.project.0.name', 'Tower')));

    // The task outlives what it was about.
    $quotation->delete();
    expect(Task::query()->sole()->quotation_id)->toBeNull();
});

test('a task cannot be about the other company\'s records', function (string $field, string $model) {
    $longLast = Company::query()->where('name', 'Long Last')->sole();
    $theirs = $model::factory()->create(['branch_id' => Branch::factory()->create(['company_id' => $longLast->id])->id]);

    $this->actingAs($this->admin)
        ->post(route('tasks.store'), ['title' => 'Follow up', $field => $theirs->id])
        ->assertSessionHasErrors($field);
})->with([
    ['contact_id', Contact::class], ['builder_id', Builder::class], ['project_id', Project::class],
    ['enquiry_id', Enquiry::class], ['quotation_id', Quotation::class],
]);

test('an enquiry is named after its customer when it has no contact', function () {
    $customer = Customer::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Acme']);
    $enquiry = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_id' => $customer->id, 'contact_id' => null]);
    Task::factory()->create(['enquiry_id' => $enquiry->id]);

    $this->actingAs($this->admin)->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page->where('tasks.0.links.0.name', "#{$enquiry->id} — Acme"));
});
