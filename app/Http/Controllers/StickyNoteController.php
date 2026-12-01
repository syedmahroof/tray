<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStickyNoteRequest;
use App\Models\StickyNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StickyNoteController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('StickyNotes', [
            'notes' => StickyNote::query()->where('user_id', $request->user()->id)->latest('id')->get(['id', 'body', 'color']),
        ]);
    }

    public function store(SaveStickyNoteRequest $request): RedirectResponse
    {
        StickyNote::create([...$request->validated(), 'user_id' => $request->user()->id]);

        return to_route('sticky-notes.index');
    }

    public function update(SaveStickyNoteRequest $request, StickyNote $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);
        $note->update($request->validated());

        return to_route('sticky-notes.index');
    }

    public function destroy(Request $request, StickyNote $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);
        $note->delete();

        return to_route('sticky-notes.index');
    }
}
