<?php

namespace App\Events;

use App\Models\Document;
use App\Models\DocumentUpdate;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// one saved change, sent to everyone else who has the document open
class DocumentUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    // Reverb accepts messages of about 10 KB (REVERB_MAX_REQUEST_SIZE); keep well below it
    public const MAX_INLINE_BYTES = 8_000;

    public function __construct(public Document $document, public DocumentUpdate $update) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("documents.{$this->document->id}")];
    }

    // the change's number, and the change itself when it is small (typing);
    // a big one (a long paste) goes without it, and the browsers fetch it from the server
    public function broadcastWith(): array
    {
        $payload = $this->update->payload;

        return [
            'id' => $this->update->id,
            'update' => strlen($payload) <= self::MAX_INLINE_BYTES ? $payload : null,
        ];
    }
}
