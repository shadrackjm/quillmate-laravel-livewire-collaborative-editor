<?php

use App\Actions\CompactDocument;
use App\Actions\SaveDocumentUpdate;
use App\Enums\DocumentRole;
use App\Events\AccessChanged;
use App\Livewire\Forms\ShareForm;
use App\Models\Document;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Document')] class extends Component {
    // a model property is locked: the browser can't swap it for another document
    public Document $document;

    public string $title = '';

    // everyone who has this document open right now (filled by the presence channel)
    public array $people = [];

    public ShareForm $form;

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

    // what the signed-in person may do here
    #[Computed]
    public function role(): DocumentRole
    {
        return $this->document->roleFor(auth()->user());
    }

    // the people the document is shared with
    #[Computed]
    public function members(): Collection
    {
        return $this->document->members()->orderBy('name')->get();
    }

    public function share(): void
    {
        $this->authorize('share', $this->document);

        $this->form->validate();

        $user = User::where('email', $this->form->email)->firstOrFail();

        if ($user->is($this->document->owner)) {
            $this->addError('form.email', __('You already own this document.'));

            return;
        }

        $this->document->members()->syncWithoutDetaching([$user->id => ['role' => $this->form->role]]);

        AccessChanged::dispatch($this->document, $user->id, $this->form->role);

        $this->form->reset('email');

        Flux::toast(variant: 'success', text: __(':name can open the document now.', ['name' => $user->name]));
    }

    public function changeRole(int $userId, string $role): void
    {
        $this->authorize('share', $this->document);

        validator(['role' => $role], ['role' => Rule::in([DocumentRole::Editor->value, DocumentRole::Viewer->value])])->validate();

        $this->document->members()->updateExistingPivot($userId, ['role' => $role]);

        AccessChanged::dispatch($this->document, $userId, $role);
    }

    public function removeMember(int $userId): void
    {
        $this->authorize('share', $this->document);

        $this->document->members()->detach($userId);

        AccessChanged::dispatch($this->document, $userId, null);
    }

    // Livewire joins the presence channel for us: "here" lists who is already in, then people join and leave
    #[On('echo-presence:documents.{document.id}.people,here')]
    public function here(array $users): void
    {
        $this->people = $users;
    }

    #[On('echo-presence:documents.{document.id}.people,joining')]
    public function joining(array $user): void
    {
        $this->people = collect($this->people)->reject(fn ($person) => $person['id'] === $user['id'])->push($user)->values()->all();
    }

    #[On('echo-presence:documents.{document.id}.people,leaving')]
    public function leaving(array $user): void
    {
        $this->people = collect($this->people)->reject(fn ($person) => $person['id'] === $user['id'])->values()->all();
    }

    // the saved changes with their numbers, oldest first, for the editor to rebuild the text
    public function savedUpdates(int $afterId = 0): array
    {
        return $this->document->updates()->where('id', '>', $afterId)->orderBy('id')->get(['id', 'payload'])->toArray();
    }

    // the editor asks for what it missed: after reconnecting, or for a change too big to broadcast
    #[Renderless]
    public function updatesAfter(int $id): array
    {
        $this->authorize('view', $this->document);

        return $this->savedUpdates($id);
    }

    // many small rows become one; the browser sends the whole text as a single Yjs update
    #[Renderless]
    public function compact(string $state, int $upToId, CompactDocument $compactDocument): void
    {
        $this->authorize('update', $this->document);

        $compactDocument->handle($this->document, $state, $upToId);
    }

    // the plain-text copy for search and previews
    #[Renderless]
    public function saveText(string $text): void
    {
        $this->authorize('update', $this->document);

        $this->document->update(['content_text' => Str::limit($text, 100_000, '')]);
    }

    // the editor sends every change here; nothing on the page needs to re-render, so Livewire skips rendering
    #[Renderless]
    public function saveUpdate(string $update, SaveDocumentUpdate $saveDocumentUpdate): int
    {
        $this->authorize('update', $this->document);

        return $saveDocumentUpdate->handle($this->document, auth()->user(), $update)->id;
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

        @if ($this->role === DocumentRole::Viewer)
            <flux:badge icon="eye" size="sm">{{ __('View only') }}</flux:badge>
        @endif

        {{-- who's here --}}
        <div class="flex -space-x-2">
            @foreach ($people as $person)
                <flux:tooltip :content="$person['name']" wire:key="person-{{ $person['id'] }}">
                    <span class="flex size-9 items-center justify-center rounded-full text-sm font-semibold text-white ring-2 ring-white dark:ring-zinc-800" style="background-color: {{ $person['color'] }}">
                        {{ $person['initials'] }}
                    </span>
                </flux:tooltip>
            @endforeach
        </div>

        @can('share', $document)
            <flux:modal.trigger name="share">
                <flux:button icon="user-plus" size="sm">{{ __('Share') }}</flux:button>
            </flux:modal.trigger>
        @endcan
    </div>

    <flux:error name="title" />

    {{-- Livewire leaves this part alone when it updates the page: the editor manages its own HTML --}}
    <div wire:ignore x-data="documentEditor({
        id: @js($document->id),
        me: @js(auth()->user()->presence()),
        editable: @js(auth()->user()->can('update', $document)),
        updates: @js($this->savedUpdates()),
    })">
        <div x-show="!online" x-cloak class="mb-3">
            <flux:callout icon="signal-slash" color="amber" :heading="__('You are offline. Keep writing: your changes are kept and sync when you are back.')" />
        </div>

        <div x-show="editable" class="sticky top-0 z-10 mb-4 flex flex-wrap gap-1 border-b border-zinc-200 bg-white py-2 dark:border-zinc-700 dark:bg-zinc-800">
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

    @can('share', $document)
        <flux:modal name="share" class="w-full max-w-lg">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Share ":title"', ['title' => $document->title]) }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Editors can change the text. Viewers can only read it.') }}</flux:text>
                </div>

                <form wire:submit="share" class="flex items-start gap-2">
                    <flux:input wire:model="form.email" type="email" :placeholder="__('Email address')" class="flex-1" />

                    <flux:select wire:model="form.role" class="max-w-32">
                        <flux:select.option value="editor">{{ __('Can edit') }}</flux:select.option>
                        <flux:select.option value="viewer">{{ __('Can view') }}</flux:select.option>
                    </flux:select>

                    <flux:button type="submit" variant="primary">{{ __('Share') }}</flux:button>
                </form>

                <flux:error name="form.email" />

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    <div class="flex items-center gap-3 py-3">
                        <flux:avatar size="sm" :name="$document->owner->name" :initials="$document->owner->initials()" />
                        <div class="flex-1">
                            <flux:heading>{{ $document->owner->name }}</flux:heading>
                            <flux:text>{{ $document->owner->email }}</flux:text>
                        </div>
                        <flux:text>{{ __('Owner') }}</flux:text>
                    </div>

                    @foreach ($this->members as $member)
                        <div class="flex items-center gap-3 py-3" wire:key="member-{{ $member->id }}">
                            <flux:avatar size="sm" :name="$member->name" :initials="$member->initials()" />
                            <div class="flex-1">
                                <flux:heading>{{ $member->name }}</flux:heading>
                                <flux:text>{{ $member->email }}</flux:text>
                            </div>

                            <flux:select size="sm" class="max-w-32" wire:change="changeRole({{ $member->id }}, $event.target.value)" :aria-label="__('Role')">
                                <flux:select.option value="editor" :selected="$member->pivot->role === 'editor'">{{ __('Can edit') }}</flux:select.option>
                                <flux:select.option value="viewer" :selected="$member->pivot->role === 'viewer'">{{ __('Can view') }}</flux:select.option>
                            </flux:select>

                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeMember({{ $member->id }})" :aria-label="__('Remove')" />
                        </div>
                    @endforeach
                </div>
            </div>
        </flux:modal>
    @endcan
</div>
