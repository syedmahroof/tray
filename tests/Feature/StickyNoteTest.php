<?php

use App\Models\StickyNote;
use App\Models\User;

test('guests cannot open the notes board', function () {
    $this->get(route('sticky-notes.index'))->assertRedirect(route('login'));
});

test('users can create edit and delete their own sticky notes', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post(route('sticky-notes.store'), [
        'body' => 'Call supplier',
        'color' => 'blue',
        'user_id' => $other->id,
    ])->assertSessionHasNoErrors()->assertRedirect(route('sticky-notes.index'));
    $note = StickyNote::query()->sole();
    expect($note->user_id)->toBe($user->id);

    $this->put(route('sticky-notes.update', $note), ['body' => 'Call tomorrow', 'color' => 'peach'])
        ->assertSessionHasNoErrors()->assertRedirect(route('sticky-notes.index'));
    $this->get(route('sticky-notes.index'))->assertInertia(fn ($page) => $page
        ->component('StickyNotes')->has('notes', 1)->where('notes.0.body', 'Call tomorrow')->where('notes.0.color', 'peach'));
    $this->delete(route('sticky-notes.destroy', $note))->assertRedirect(route('sticky-notes.index'));
    $this->assertModelMissing($note);
});

test('another user cannot list change or delete a private note', function () {
    $note = StickyNote::factory()->create();
    $this->actingAs(User::factory()->create());
    $this->get(route('sticky-notes.index'))->assertInertia(fn ($page) => $page->has('notes', 0));
    $this->put(route('sticky-notes.update', $note), ['body' => 'Changed', 'color' => 'yellow'])->assertNotFound();
    $this->delete(route('sticky-notes.destroy', $note))->assertNotFound();
    $this->assertModelExists($note);
});

test('note input requires text and a supported color', function () {
    $this->actingAs(User::factory()->create())->post(route('sticky-notes.store'), ['body' => ' ', 'color' => 'unknown'])
        ->assertSessionHasErrors(['body', 'color']);
    expect(StickyNote::count())->toBe(0);
});
