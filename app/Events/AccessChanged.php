<?php

namespace App\Events;

use App\Models\Document;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// someone's access to a document changed: a new role, or removed (role null)
class AccessChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public Document $document, public int $userId, public ?string $role) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("documents.{$this->document->id}")];
    }

    public function broadcastWith(): array
    {
        return ['user' => $this->userId, 'role' => $this->role];
    }
}
