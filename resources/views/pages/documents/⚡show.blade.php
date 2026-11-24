<?php

use App\Models\Document;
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

    <div class="rounded-xl border border-dashed border-zinc-300 p-12 text-center dark:border-zinc-600">
        <flux:text>{{ __('The editor goes here.') }}</flux:text>
    </div>
</div>
