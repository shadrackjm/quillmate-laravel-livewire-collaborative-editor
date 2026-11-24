<?php

namespace App\Actions;

use App\Events\DocumentUpdated;
use App\Models\Document;
use App\Models\DocumentUpdate;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveDocumentUpdate
{
    // the largest update we accept: a long paste is a few hundred kilobytes at most
    public const MAX_BYTES = 512_000;

    // stores one Yjs update (binary, sent as base64 text) for a document
    public function handle(Document $document, User $user, string $update): DocumentUpdate
    {
        $bytes = base64_decode($update, strict: true);

        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['update' => 'This is not a valid document update.']);
        }

        $saved = $document->updates()->create(['user_id' => $user->id, 'payload' => $update]);

        $document->touch(); // "last edited" on the dashboard

        // everyone else with the document open gets the change; the sender already has it
        broadcast(new DocumentUpdated($document, $update))->toOthers();

        return $saved;
    }
}
