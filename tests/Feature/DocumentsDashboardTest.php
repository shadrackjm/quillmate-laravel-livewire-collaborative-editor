<?php

use App\Enums\DocumentRole;
use App\Models\Document;
use App\Models\User;
use Livewire\Livewire;

it('lists my documents and the ones shared with me, but nobody else\'s', function () {
    $me = User::factory()->create();
    Document::factory()->for($me, 'owner')->create(['title' => 'My plan']);
    $shared = Document::factory()->create(['title' => 'Shared notes']);
    $shared->members()->attach($me, ['role' => DocumentRole::Viewer]);
    Document::factory()->create(['title' => 'Secret budget']);

    $this->actingAs($me);

    Livewire::test('pages::documents.index')
        ->assertSee('My plan')
        ->assertSee('Shared notes')
        ->assertDontSee('Secret budget');
});

it('searches titles and the text inside documents', function () {
    $me = User::factory()->create();
    Document::factory()->for($me, 'owner')->create(['title' => 'Launch', 'content_text' => 'Who writes the press release?']);
    Document::factory()->for($me, 'owner')->create(['title' => 'Reading list', 'content_text' => 'Refactoring UI']);

    $this->actingAs($me);

    Livewire::test('pages::documents.index')
        ->set('search', 'press release')
        ->assertSee('Launch')
        ->assertDontSee('Reading list');
});

it('creates a document and opens it', function () {
    $me = User::factory()->create();
    $this->actingAs($me);

    Livewire::test('pages::documents.index')
        ->call('create')
        ->assertRedirect(route('documents.show', $me->ownedDocuments()->first()));
});

it('does not let an editor delete the document', function () {
    $document = Document::factory()->create();
    $editor = User::factory()->create();
    $document->members()->attach($editor, ['role' => DocumentRole::Editor]);

    $this->actingAs($editor);

    Livewire::test('pages::documents.index')
        ->call('delete', $document->id)
        ->assertForbidden();

    expect($document->fresh())->not->toBeNull();
});
