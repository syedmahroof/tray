<?php

use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Enquiry;
use App\Models\Reminder;
use App\Models\User;
use App\Models\VisitReport;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the dashboard renders stat cards and charts without errors', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->assignRole('Admin');
    $contactType = ContactType::factory()->create(['name' => 'Lead']);
    $contact = Contact::factory()->create(['branch_id' => $branch->id, 'contact_type_id' => $contactType->id]);
    Enquiry::factory()->create(['branch_id' => $branch->id, 'contact_id' => $contact->id, 'status' => 'new']);
    $this->actingAs($admin);

    $page = visit('/dashboard');

    $page->assertSee('Dashboard')
        ->assertSee('Contacts')
        ->assertSee('Enquiries')
        ->assertSee('Enquiries by status')
        ->assertSee('Enquiries per month')
        ->assertSee('Contacts by type')
        ->assertNoJavaScriptErrors();

    $page->screenshot(true, 'dashboard-overview');
});

test('the top bar theme toggle switches between light and dark mode', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $this->actingAs($admin);

    $page = visit('/dashboard');
    $page->assertNoJavaScriptErrors();

    // The toggle now switches light/dark directly on click (no dropdown).
    $page->click('@theme-toggle');
    $page->wait(0.5);
    $page->assertPresent('html.dark');

    $page->click('@theme-toggle');
    $page->wait(0.5);
    $page->assertMissing('html.dark');
});

test('the notifications dropdown shows the current user\'s due reminders', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->assignRole('Admin');
    $contact = Contact::factory()->create(['branch_id' => $branch->id, 'name' => 'Jane Prospect']);
    Reminder::factory()->create([
        'remindable_type' => Contact::class,
        'remindable_id' => $contact->id,
        'user_id' => $admin->id,
        'title' => 'Call Jane back',
        'remind_at' => now()->subHour(),
        'status' => 'pending',
    ]);
    $this->actingAs($admin);

    $page = visit('/dashboard');
    $page->assertNoJavaScriptErrors();

    $page->click('@notifications-toggle');
    $page->assertSee('Call Jane back');
    $page->assertSee('Jane Prospect');
    $page->assertSee('Overdue');
    $page->assertSee('View more');
});

test('the header profile dropdown shows settings and log out', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $this->actingAs($admin);

    $page = visit('/dashboard');
    $page->assertNoJavaScriptErrors();

    $page->click('@header-user-menu');
    $page->assertSee('Settings');
    $page->assertSee('Log out');
});

test('follow-ups unfold for more details and the cards stay folded', function () {
    $branch = Branch::factory()->create();
    $user = User::factory()->create(['branch_id' => $branch->id]);
    $user->assignRole('Sales Executive');
    $add = function (string $name, int $days, string $note) use ($branch, $user): VisitReport {
        $contact = Contact::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'phone' => '98470 00000']);
        $day = now('Asia/Kolkata')->addDays($days)->toDateString();
        $visit = VisitReport::factory()->create([
            'branch_id' => $branch->id, 'user_id' => $user->id, 'objective' => 'Whatsapp', 'report' => $note, 'visit_type' => 'Site Visit',
            'next_meeting_date' => $days % 2 ? null : $day, 'next_call_date' => $days % 2 ? $day : null,
        ]);
        $visit->contacts()->sync([$contact->id]);

        return $visit;
    };
    $first = $add('Universal Pipes', 0, 'Asked for a new price on the 4 inch covers');
    $add('Bombay Trading Company', 0, 'Sample to be provided');
    $add('Malabar Constructions', 1, 'Call about the order');
    $add('Hill View Builders', 2, 'Show the new catalogue');
    Reminder::factory()->create([
        'remindable_type' => Contact::class, 'remindable_id' => $first->contacts()->first()->id, 'user_id' => $user->id,
        'title' => 'Tax invoice to give', 'remind_at' => now()->subHour(), 'status' => 'pending',
    ]);
    $this->actingAs($user);

    $page = visit('/dashboard')->on()->desktop()
        ->assertSee('Universal Pipes')
        ->assertDontSee('New visit report')
        ->click("@follow-up-{$first->id}-toggle")
        ->assertSee('Last visit')
        ->assertSee('New visit report')
        ->screenshot(filename: 'dashboard-follow-ups')
        ->click('@upcoming-follow-ups-toggle')
        ->assertDontSee('Malabar Constructions')
        ->assertNoJavaScriptErrors();

    $page->navigate('/dashboard')->assertSee('Universal Pipes')->assertDontSee('Malabar Constructions');

    $page->click("@follow-up-{$first->id}-toggle")->click('New visit report')
        ->assertPathIs('/visit-reports/create')
        ->assertSee('Universal Pipes');

    visit('/dashboard')->on()->mobile()
        ->click("@follow-up-{$first->id}-toggle")
        ->assertSee('Last visit')
        ->screenshot(filename: 'dashboard-follow-ups-phone');
});
