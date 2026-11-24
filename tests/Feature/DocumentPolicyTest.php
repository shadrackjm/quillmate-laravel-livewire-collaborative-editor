<?php

use App\Enums\DocumentRole;
use App\Models\Document;
use App\Models\User;

// one document, four people: its owner, an editor, a viewer and a stranger
beforeEach(function () {
    $this->document = Document::factory()->create();
    $this->owner = $this->document->owner;
    $this->editor = User::factory()->create();
    $this->viewer = User::factory()->create();
    $this->stranger = User::factory()->create();

    $this->document->members()->attach($this->editor, ['role' => DocumentRole::Editor]);
    $this->document->members()->attach($this->viewer, ['role' => DocumentRole::Viewer]);
});

it('lets everyone it is shared with open the document', function () {
    expect($this->owner->can('view', $this->document))->toBeTrue()
        ->and($this->editor->can('view', $this->document))->toBeTrue()
        ->and($this->viewer->can('view', $this->document))->toBeTrue()
        ->and($this->stranger->can('view', $this->document))->toBeFalse();
});

it('lets only owners and editors change the text', function () {
    expect($this->owner->can('update', $this->document))->toBeTrue()
        ->and($this->editor->can('update', $this->document))->toBeTrue()
        ->and($this->viewer->can('update', $this->document))->toBeFalse()
        ->and($this->stranger->can('update', $this->document))->toBeFalse();
});

it('lets only the owner share and delete', function () {
    expect($this->owner->can('share', $this->document))->toBeTrue()
        ->and($this->editor->can('share', $this->document))->toBeFalse()
        ->and($this->editor->can('delete', $this->document))->toBeFalse();
});
