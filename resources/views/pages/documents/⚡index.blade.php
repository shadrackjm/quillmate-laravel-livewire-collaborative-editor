<?php

use App\Models\Document;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Documents')] class extends Component {
    // kept in the address bar: a refresh or a shared link keeps the search and the filter
    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $show = 'all';

    // the list, built once per request and only when the page needs it
    #[Computed]
    public function documents(): Collection
    {
        $user = auth()->user();

        return Document::query()
            ->visibleTo($user)
            ->when($this->show === 'mine', fn ($query) => $query->where('owner_id', $user->id))
            ->when($this->show === 'shared', fn ($query) => $query->where('owner_id', '!=', $user->id))
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('content_text', 'like', "%{$this->search}%")))
            ->with('owner')
            ->latest('updated_at')
            ->get();
    }

    public function create(): void
    {
        $document = auth()->user()->ownedDocuments()->create(['title' => 'Untitled']);

        $this->redirectRoute('documents.show', $document, navigate: true);
    }

    public function delete(int $id): void
    {
        $document = Document::findOrFail($id);

        $this->authorize('delete', $document);

        $document->delete();

        Flux::toast(variant: 'success', text: __('Document deleted.'));
    }
};
?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Documents') }}</flux:heading>
            <flux:text>{{ __('Write together, in real time.') }}</flux:text>
        </div>

        <flux:button variant="primary" icon="document-plus" wire:click="create">{{ __('New document') }}</flux:button>
    </div>

    <div class="flex flex-wrap items-center gap-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search documents')" class="max-w-sm" clearable />

        <flux:radio.group wire:model.live="show" variant="segmented" class="w-auto">
            <flux:radio value="all" :label="__('All')" />
            <flux:radio value="mine" :label="__('Mine')" />
            <flux:radio value="shared" :label="__('Shared with me')" />
        </flux:radio.group>
    </div>

    @if ($this->documents->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-12 text-center dark:border-zinc-600">
            <flux:heading>{{ $search !== '' ? __('No documents match your search.') : __('No documents yet.') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Create one with the New document button.') }}</flux:text>
        </div>
    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Title') }}</flux:table.column>
                <flux:table.column>{{ __('Owner') }}</flux:table.column>
                <flux:table.column>{{ __('Last edited') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->documents as $document)
                    <flux:table.row :key="$document->id">
                        <flux:table.cell>
                            <a href="{{ route('documents.show', $document) }}" wire:navigate class="flex items-center gap-3 font-medium text-zinc-800 hover:underline dark:text-white">
                                <flux:icon.document-text class="size-5 text-zinc-400" />
                                {{ $document->title }}
                            </a>
                            @if ($document->content_text)
                                <flux:text class="ms-8 mt-1 max-w-md truncate">{{ Str::limit($document->content_text, 90) }}</flux:text>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($document->owner_id === auth()->id())
                                <flux:badge size="sm" color="emerald">{{ __('You') }}</flux:badge>
                            @else
                                {{ $document->owner->name }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $document->updated_at->diffForHumans() }}</flux:table.cell>
                        <flux:table.cell align="end">
                            @can('delete', $document)
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $document->id }})" wire:confirm="{{ __('Delete this document for everyone?') }}" :aria-label="__('Delete')" />
                            @endcan
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</div>
