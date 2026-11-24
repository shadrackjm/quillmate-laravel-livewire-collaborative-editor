# Quillmate: a Real-Time Collaborative Editor with Laravel 13, Livewire 4, Reverb and Yjs

Code for the video course **Build a Real-Time Collaborative Editor (Like Google Docs) with Laravel, Livewire, Reverb
and Yjs** on the Code with SJM YouTube channel. Quillmate is a shared document editor: many people write in the same
document at the same time, see each other's cursors, share documents as editors or viewers, and keep writing offline.
Built step by step over 11 episodes.

What is inside:
- Livewire 4 single file components: the dashboard (`resources/views/pages/documents/⚡index.blade.php`, `#[Url]`
  search, computed properties) and the document page (`documents/⚡show.blade.php`)
- A Tiptap 3 editor in an Alpine component inside `wire:ignore` (`resources/js/editor.js`)
- Yjs: the document is a CRDT; every change is a small binary update, saved through a `#[Renderless]` Livewire method
  (`app/Actions/SaveDocumentUpdate.php`) and rebuilt on load
- Real time with Laravel Reverb + Echo: `DocumentUpdated` on a private channel, sent `toOthers()`
  (the X-Socket-ID header is added to Livewire requests in `resources/js/app.js`)
- Who's here and live cursors: a presence channel with Livewire `echo-presence` listeners, Yjs awareness over Echo whisper
- Sharing with roles (owner, editor, viewer): a Livewire form object (`app/Livewire/Forms/ShareForm.php`), a policy
  (`app/Policies/DocumentPolicy.php`), and live role changes (`AccessChanged`)
- Robust sync: catching up after reconnecting, offline edits merged on return, big changes fetched instead of broadcast
  (Reverb's ~10 KB message limit), compaction (`app/Actions/CompactDocument.php`), a plain-text copy for search
- Pest tests (`tests/Feature/DocumentPolicyTest.php`, `DocumentsDashboardTest.php`, `EditorTest.php`)

## What you need
- PHP 8.3 or newer (Laravel Herd works), Composer, Node.js 22+ and npm
- Windows, macOS or Linux

## Setup
```bash
git clone https://github.com/shadrackjm/quillmate-laravel-livewire-collaborative-editor.git
cd quillmate-laravel-livewire-collaborative-editor
composer install
npm install
copy .env.example .env        # macOS/Linux: cp .env.example .env
php artisan key:generate
npm run build                 # after .env: the Reverb settings are built into the JavaScript
php artisan migrate --seed
```

Run the app and the real-time server, each in its own terminal:
```bash
php artisan serve
php artisan reverb:start
```
Open http://127.0.0.1:8000 in two different browsers (or one normal and one private window), log in as two of the
demo people, open the same document, and write together.

## Demo people (every password is `password`)
| Person | Email | Documents |
|---|---|---|
| Alice Carter | alice@quillmate.test | owns "Product launch plan" (Ben can edit, Carmen can view) and "Team offsite agenda" |
| Ben Brooks | ben@quillmate.test | owns "Weekly notes" (Alice can edit) |
| Carmen Diaz | carmen@quillmate.test | owns "Reading list" |

## Follow the course episode by episode
Every episode has a git tag, so you can see the code exactly as it is at the end of that episode:
```bash
git checkout ep06        # the code at the end of episode 6
git checkout main        # back to the finished app
```

| Tag | Episode |
|---|---|
| (none) | 1. What we build, and how real-time co-editing works (CRDTs, Yjs, Reverb) |
| ep02 | 2. Tools + create Quillmate with the Livewire starter kit |
| ep03 | 3. Data design: documents, members with roles, updates; models, policy, seeders |
| ep04 | 4. The documents dashboard with Livewire: create, rename, search, delete |
| ep05 | 5. The editor page: Tiptap inside Livewire (wire:ignore), toolbar |
| ep06 | 6. Yjs: the shared document, saved through Livewire, loaded back |
| ep07 | 7. Real time with Laravel Reverb: everyone sees every keystroke |
| ep08 | 8. Who's here: presence channels and live cursors |
| ep09 | 9. Sharing and permissions: invite by email, editor vs viewer |
| ep10 | 10. Robust sync: offline, reconnecting, big changes, compaction, search |
| ep11 | 11. Testing with Pest + the production checklist |

## Versions used (November 2026)
Laravel 13, Livewire 4.4, Flux (free), Laravel Reverb 1.x, Laravel Echo 2, Tiptap 3.35, Yjs 13.6, Pest, PHP 8.4 (Laravel Herd).

## License
MIT. Use it to learn, change it, build your own.
