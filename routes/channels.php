<?php

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// a private channel per document: whoever may open the document may listen to its changes
Broadcast::channel('documents.{document}', fn (User $user, Document $document) => $user->can('view', $document));

// a presence channel per document: who has it open right now (and where their cursor is)
Broadcast::channel('documents.{document}.people', function (User $user, Document $document) {
    return $user->can('view', $document) ? $user->presence() : false;
});
