<?php

use App\Enums\DocumentRole;
use App\Events\AccessChanged;
use App\Events\DocumentUpdated;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

// a real Yjs update is binary; for the server it is just base64 text
function anUpdate(int $bytes = 40): string
{
    return base64_encode(random_bytes($bytes));
}

it('saves a change and sends it to everyone else', function () {
    Event::fake([DocumentUpdated::class]);
    $document = Document::factory()->create();
    $this->actingAs($document->owner);

    $update = anUpdate();

    Livewire::test('pages::documents.show', ['document' => $document])
        ->call('saveUpdate', $update)
        ->assertOk();

    expect($document->updates()->sole()->payload)->toBe($update);
    Event::assertDispatched(DocumentUpdated::class, fn ($event) => $event->broadcastWith()['update'] === $update);
});

it('refuses changes from a viewer', function () {
    Event::fake([DocumentUpdated::class]);
    $document = Document::factory()->create();
    $viewer = User::factory()->create();
    $document->members()->attach($viewer, ['role' => DocumentRole::Viewer]);
    $this->actingAs($viewer);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->call('saveUpdate', anUpdate())
        ->assertForbidden();

    expect($document->updates()->count())->toBe(0);
    Event::assertNotDispatched(DocumentUpdated::class);
});

it('refuses people the document is not shared with', function () {
    $document = Document::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('documents.show', $document))->assertForbidden();
});

it('rejects anything that is not a document update', function () {
    $document = Document::factory()->create();
    $this->actingAs($document->owner);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->call('saveUpdate', 'not base64 at all!')
        ->assertHasErrors('update');
});

it('broadcasts a big change without its bytes', function () {
    Event::fake([DocumentUpdated::class]);
    $document = Document::factory()->create();
    $this->actingAs($document->owner);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->call('saveUpdate', anUpdate(20_000));

    Event::assertDispatched(DocumentUpdated::class, fn ($event) => $event->broadcastWith()['update'] === null
        && $event->broadcastWith()['id'] === $document->updates()->sole()->id);
});

it('compacts old changes into one and keeps newer ones', function () {
    $document = Document::factory()->create();
    $old = collect(range(1, 3))->map(fn () => $document->updates()->create(['payload' => anUpdate()]));
    $newer = $document->updates()->create(['payload' => anUpdate()]);
    $this->actingAs($document->owner);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->call('compact', anUpdate(100), $old->last()->id);

    expect($document->updates()->count())->toBe(2)
        ->and($document->updates()->whereKey($newer->id)->exists())->toBeTrue();
});

it('shares the document by email and tells the open editors', function () {
    Event::fake([AccessChanged::class]);
    $document = Document::factory()->create();
    $ben = User::factory()->create(['email' => 'ben@example.com']);
    $this->actingAs($document->owner);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->set('form.email', 'ben@example.com')
        ->set('form.role', 'viewer')
        ->call('share')
        ->assertHasNoErrors();

    expect($document->roleFor($ben))->toBe(DocumentRole::Viewer);
    Event::assertDispatched(AccessChanged::class, fn ($event) => $event->userId === $ben->id && $event->role === 'viewer');
});

it('only shares with people who have an account', function () {
    $document = Document::factory()->create();
    $this->actingAs($document->owner);

    Livewire::test('pages::documents.show', ['document' => $document])
        ->set('form.email', 'nobody@example.com')
        ->call('share')
        ->assertHasErrors(['form.email' => 'exists']);
});
