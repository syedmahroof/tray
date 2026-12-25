<?php

use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Enquiry;
use App\Models\User;
use App\Models\VisitReport;
use Database\Seeders\RolePermissionSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
});

test('a user with no permissions sees no counts or charts', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn ($page) => $page
        ->where('counts.contacts', null)
        ->where('counts.enquiries', null)
        ->where('enquiriesByStatus', null)
        ->where('enquiriesByMonth', null)
        ->where('contactsByType', null));
});

test('an admin sees counts and chart data reflecting the seeded records', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->assignRole('Admin');
    $contactType = ContactType::factory()->create(['name' => 'Lead']);
    $contact = Contact::factory()->create(['branch_id' => $branch->id, 'contact_type_id' => $contactType->id]);
    Enquiry::factory()->create(['branch_id' => $branch->id, 'contact_id' => $contact->id, 'status' => 'new']);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertInertia(fn ($page) => $page
        ->where('counts.contacts', 1)
        ->where('counts.enquiries', 1)
        ->where('counts.branches', 1)
        ->has('enquiriesByStatus', 4)
        ->has('enquiriesByMonth', 6)
        ->has('contactsByType', 1)
        ->where('contactsByType.0.type', 'Lead')
        ->where('contactsByType.0.count', 1));
});

test('admins can filter dashboard activity by user and inclusive creation dates', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->assignRole('Admin');
    $member = User::factory()->create(['branch_id' => $branch->id]);
    $contact = Contact::factory()->create(['branch_id' => $branch->id, 'created_by' => $member->id, 'created_at' => '2025-03-10 23:59:59']);
    Contact::factory()->create(['branch_id' => $branch->id, 'created_by' => $member->id, 'created_at' => '2025-03-11 00:00:00']);
    Contact::factory()->create(['branch_id' => $branch->id, 'created_by' => $admin->id, 'created_at' => '2025-03-10 12:00:00']);
    Enquiry::factory()->create(['branch_id' => $branch->id, 'contact_id' => $contact->id, 'assigned_to' => $member->id, 'created_at' => '2025-03-10 23:59:59']);
    Enquiry::factory()->create(['branch_id' => $branch->id, 'contact_id' => $contact->id, 'assigned_to' => $admin->id, 'created_at' => '2025-03-10 12:00:00']);

    $this->actingAs($admin)->get(route('dashboard', ['user_id' => $member->id, 'from' => '2025-03-10', 'to' => '2025-03-10']))
        ->assertInertia(fn ($page) => $page
            ->has('filterUsers', 2)
            ->where('counts.contacts', 1)
            ->where('counts.enquiries', 1)
            ->where('contactsByType.0.count', 1)
            ->where('enquiriesByMonth', [['month' => 'Mar 2025', 'count' => 1]]));

    $this->get(route('dashboard', ['from' => '2025-03-11', 'to' => '2025-03-10']))
        ->assertSessionHasErrors('to');
});

test('non administrators cannot apply dashboard filters by changing the URL', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['branch_id' => $branch->id]);
    $manager->assignRole('Manager');
    Contact::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($manager)->get(route('dashboard', ['user_id' => 999999, 'from' => '2099-01-01']))
        ->assertInertia(fn ($page) => $page->where('filterUsers', null)->where('counts.contacts', 1));
});

test('follow-ups say who to meet or call, with the details of the last visit', function () {
    // 20:00 UTC on the 24th is already the 25th in India.
    $this->travelTo('2026-12-24 20:00:00');
    $branch = Branch::factory()->create();
    $user = User::factory()->create(['branch_id' => $branch->id]);
    $contact = Contact::factory()->create(['branch_id' => $branch->id, 'name' => 'Anju', 'phone' => '98470 00000']);
    $visit = function (?string $meet, ?string $call, ?User $by = null) use ($branch, $user, $contact): VisitReport {
        $visit = VisitReport::factory()->create([
            'branch_id' => $branch->id, 'user_id' => ($by ?? $user)->id, 'visit_date' => '2026-12-20', 'visit_type' => 'Site Visit',
            'objective' => 'Whatsapp', 'report' => 'Wants a new price', 'next_meeting_date' => $meet, 'next_call_date' => $call,
        ]);
        $visit->contacts()->sync([$contact->id]);

        return $visit;
    };

    $today = $visit('2026-12-25', '2026-12-25');
    $visit('2026-12-25', null, User::factory()->create(['branch_id' => $branch->id]));
    $meetLater = $visit('2026-12-30', null);
    // The meeting has passed; only the call is still to come.
    $callNext = $visit('2026-12-10', '2026-12-26');
    $both = $visit('2026-12-29', '2026-12-28');
    $visit('2026-12-10', null);

    $response = $this->actingAs($user)->get(route('dashboard'));

    expect($response->inertiaProps('todayFollowups'))->toBe(['items' => [[
        'id' => $today->id,
        'due_on' => '2026-12-25',
        'actions' => ['meet', 'call'],
        'parties' => [['type' => 'contact', 'id' => $contact->id, 'name' => 'Anju', 'phone' => '98470 00000']],
        'objective' => 'Whatsapp',
        'report' => 'Wants a new price',
        'visit_type' => 'Site Visit',
        'visit_date' => '2026-12-20',
        'location' => null,
    ]], 'total' => 1]);

    expect(collect($response->inertiaProps('upcomingFollowups.items'))->map(fn ($item) => [$item['id'], $item['due_on'], $item['actions']])->all())->toBe([
        [$callNext->id, '2026-12-26', ['call']],
        [$both->id, '2026-12-28', ['call']],
        [$meetLater->id, '2026-12-30', ['meet']],
    ])->and($response->inertiaProps('upcomingFollowups.total'))->toBe(3);
});

test('the dashboard lists the next 20 follow-ups and counts them all', function () {
    $branch = Branch::factory()->create();
    $user = User::factory()->create(['branch_id' => $branch->id]);
    $contact = Contact::factory()->create(['branch_id' => $branch->id]);
    VisitReport::factory()->count(22)->hasAttached($contact)->create([
        'branch_id' => $branch->id, 'user_id' => $user->id, 'next_meeting_date' => now()->addDays(3), 'next_call_date' => null,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    expect($response->inertiaProps('upcomingFollowups.items'))->toHaveCount(20)
        ->and($response->inertiaProps('upcomingFollowups.total'))->toBe(22);
});
