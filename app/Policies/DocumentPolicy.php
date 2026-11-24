<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    // the owner and everyone it is shared with may open it
    public function view(User $user, Document $document): bool
    {
        return $document->roleFor($user) !== null;
    }

    // owners and editors may change the text and the title
    public function update(User $user, Document $document): bool
    {
        return $document->roleFor($user)?->canEdit() ?? false;
    }

    // only the owner may share or delete it
    public function share(User $user, Document $document): bool
    {
        return $document->owner_id === $user->id;
    }

    public function delete(User $user, Document $document): bool
    {
        return $document->owner_id === $user->id;
    }
}
