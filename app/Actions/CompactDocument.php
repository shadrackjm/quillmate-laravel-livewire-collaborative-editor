<?php

namespace App\Actions;

use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompactDocument
{
    // replaces every update up to $upToId with one update that holds the same text (made by the browser,
    // because only Yjs can merge Yjs updates). Updates saved after $upToId are kept.
    public function handle(Document $document, string $state, int $upToId): void
    {
        $bytes = base64_decode($state, strict: true);

        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages(['state' => 'This is not a valid document state.']);
        }

        // both steps or neither: the document can never lose its text half way
        DB::transaction(function () use ($document, $state, $upToId) {
            $document->updates()->where('id', '<=', $upToId)->delete();
            $document->updates()->create(['payload' => $state]);
        });
    }
}
