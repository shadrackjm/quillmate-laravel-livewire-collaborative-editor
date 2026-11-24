<?php

namespace App\Enums;

enum DocumentRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Editor => 'Can edit',
            self::Viewer => 'Can view',
        };
    }

    // owners and editors may change the text; viewers may only read it
    public function canEdit(): bool
    {
        return $this !== self::Viewer;
    }
}
