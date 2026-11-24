<?php

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// a private channel per document: whoever may open the document may listen to its changes
Broadcast::channel('documents.{document}', fn (User $user, Document $document) => $user->can('view', $document));
