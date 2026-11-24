<?php

use App\Actions\SaveDocumentUpdate;
use App\Models\Document;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Document')] class extends Component {
    // a model property is locked: the browser can't swap it for another document
    public Document $document;

    public string $title = '';

    public function mount(Document $document): void
    {
        $this->authorize('view', $document);

        $this->title = $document->title;
    }

    // runs after the title box loses focus (wire:model.live.blur: live sends it to the server)
    public function updatedTitle(): void
    {
        $this->authorize('update', $this->document);

        $this->validate(['title' => ['required', 'string', 'max:120']]);

        $this->document->update(['title' => $this->title]);
    }

    // the saved changes, oldest first, for the editor to rebuild the text (read once, when the page loads)
    public function savedUpdates(): array
    {
        return $this->document->updates()->orderBy('id')->pluck('payload')->all();
    }

    // the editor sends every change here; nothing on the page needs to re-render, so Livewire skips rendering
    #[Renderless]
    public function saveUpdate(string $update, SaveDocumentUpdate $saveDocumentUpdate): void
    {
        $this->authorize('update', $this->document);

        $saveDocumentUpdate->handle($this->document, auth()->user(), $update);
    }
};
?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div class="flex items-center gap-3">
        <flux:button :href="route('dashboard')" icon="arrow-left" variant="ghost" size="sm" wire:navigate :aria-label="__('Back to documents')" />

        <input
            wire:model.live.blur="title"
            @cannot('update', $document) readonly @endcannot
            aria-label="{{ __('Title') }}"
            class="w-full bg-transparent text-3xl font-semibold text-zinc-900 outline-none dark:text-white"
        />
    </div>

    <flux:error name="title" />

    {{-- Livewire leaves this part alone when it updates the page: the editor manages its own HTML --}}
    <div wire:ignore x-data="documentEditor({
        id: @js($document->id),
        editable: @js(auth()->user()->can('update', $document)),
        updates: @js($this->savedUpdates()),
    })">
        <div class="sticky top-0 z-10 mb-4 flex flex-wrap gap-1 border-b border-zinc-200 bg-white py-2 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:button size="sm" variant="ghost" icon="bold" x-on:click="run('toggleBold')" x-bind:class="active.bold && 'bg-mint/25'" :aria-label="__('Bold')" />
            <flux:button size="sm" variant="ghost" icon="italic" x-on:click="run('toggleItalic')" x-bind:class="active.italic && 'bg-mint/25'" :aria-label="__('Italic')" />
            <flux:button size="sm" variant="ghost" icon="strikethrough" x-on:click="run('toggleStrike')" x-bind:class="active.strike && 'bg-mint/25'" :aria-label="__('Strikethrough')" />
            <flux:separator vertical class="mx-1 my-1" />
            <flux:button size="sm" variant="ghost" icon="h1" x-on:click="run('toggleHeading', { level: 1 })" x-bind:class="active.h1 && 'bg-mint/25'" :aria-label="__('Heading 1')" />
            <flux:button size="sm" variant="ghost" icon="h2" x-on:click="run('toggleHeading', { level: 2 })" x-bind:class="active.h2 && 'bg-mint/25'" :aria-label="__('Heading 2')" />
            <flux:separator vertical class="mx-1 my-1" />
            <flux:button size="sm" variant="ghost" icon="list-bullet" x-on:click="run('toggleBulletList')" x-bind:class="active.bulletList && 'bg-mint/25'" :aria-label="__('Bulleted list')" />
            <flux:button size="sm" variant="ghost" icon="numbered-list" x-on:click="run('toggleOrderedList')" x-bind:class="active.orderedList && 'bg-mint/25'" :aria-label="__('Numbered list')" />
        </div>

        <div x-ref="editor"></div>
    </div>
</div>
