<?php

namespace App\Events;

use App\Models\Document;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// one saved change, sent to everyone else who has the document open
class DocumentUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Document $document, public string $update) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("documents.{$this->document->id}")];
    }

    // send only the change itself, not the whole document model
    public function broadcastWith(): array
    {
        return ['update' => $this->update];
    }
}
