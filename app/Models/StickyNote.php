<?php

namespace App\Models;

use Database\Factories\StickyNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @property int $user_id */
#[Fillable(['user_id', 'body', 'color'])]
class StickyNote extends Model
{
    /** @use HasFactory<StickyNoteFactory> */
    use HasFactory;

    public const array COLORS = ['yellow', 'blue', 'purple', 'peach'];
}
