<?php

namespace App\Models;

use App\Enums\DocumentRole;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'content_text'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // everyone the owner shared the document with, with their role
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function updates(): HasMany
    {
        return $this->hasMany(DocumentUpdate::class);
    }

    // Document::visibleTo($user): the documents this person owns, plus the ones shared with them
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('owner_id', $user->id)
            ->orWhereHas('members', fn (Builder $query) => $query->whereKey($user->id)));
    }

    // what this person may do here: owner, editor, viewer, or null (no access)
    public function roleFor(User $user): ?DocumentRole
    {
        if ($this->owner_id === $user->id) {
            return DocumentRole::Owner;
        }

        $role = $this->members()->whereKey($user->id)->first()?->pivot->role;

        return $role ? DocumentRole::from($role) : null;
    }
}
