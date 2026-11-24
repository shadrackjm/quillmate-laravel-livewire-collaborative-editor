import { Editor } from '@tiptap/core';
import Collaboration from '@tiptap/extension-collaboration';
import CollaborationCaret from '@tiptap/extension-collaboration-caret';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { fromBase64, toBase64 } from 'lib0/buffer';
import { Awareness, applyAwarenessUpdate, encodeAwarenessUpdate, removeAwarenessStates } from 'y-protocols/awareness';
import * as Y from 'yjs';

// The text editor on a document's page. Livewire renders the page around it; this Alpine component owns the editor.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('documentEditor', ({ id, me, editable, updates }) => {
        // kept outside Alpine's data on purpose: Tiptap and Yjs must not be wrapped in Alpine's reactive proxy
        let editor;
        let ydoc;
        let awareness;
        let pending = []; // local changes waiting to be sent
        let timer = null;
        let textTimer = null;
        let lastId = 0; // the newest saved change we have
        let wasOffline = false;

        return {
            // which toolbar buttons are switched on where the cursor is
            active: {},

            // false for viewers: no toolbar, and the text can't be changed
            editable,

            // the connection to Reverb is up
            online: true,

            init() {
                // the shared document: Yjs keeps the text, Tiptap only shows and edits it
                ydoc = new Y.Doc();

                // rebuild the text from every saved change
                this.apply(updates);

                // many small rows: replace them with one (only Yjs can merge them, so the browser does it)
                if (this.editable && updates.length > 50) {
                    this.$wire.compact(toBase64(Y.encodeStateAsUpdate(ydoc)), lastId);
                }

                // every change typed here becomes a small binary "update": collect them, send them together
                ydoc.on('update', (update, origin) => {
                    if (origin === 'server') return; // it came from the server: nothing to send back

                    pending.push(update);
                    timer ??= setTimeout(() => this.send(), 250);

                    // a readable copy for search, a moment after the typing stops
                    clearTimeout(textTimer);
                    textTimer = setTimeout(() => this.$wire.saveText(editor.getText()), 2000);
                });

                // changes from everyone else arrive through Reverb and go straight into the shared document
                window.Echo.private(`documents.${id}`)
                    .listen('DocumentUpdated', (event) => {
                        // a big change arrives without its bytes: fetch it
                        if (event.update === null) return this.pull();

                        this.apply([{ id: event.id, payload: event.update }]);
                    })
                    // the owner changed what we may do: follow it right away, without a refresh
                    .listen('AccessChanged', (event) => {
                        if (event.user !== me.id) return;
                        if (event.role === null) return window.Livewire.navigate('/dashboard');

                        this.editable = event.role !== 'viewer';
                        editor.setEditable(this.editable);
                        this.$wire.$refresh(); // the title box and the "View only" badge follow
                    });

                // the connection to Reverb drops (no network, a laptop wakes up) and comes back
                window.Echo.connector.pusher.connection.bind('state_change', ({ current }) => {
                    this.online = current === 'connected';
                    if (!this.online) wasOffline = true;
                    else this.resync();
                });
                // the browser knows about the network first
                window.addEventListener('offline', () => { this.online = false; wasOffline = true; });
                window.addEventListener('online', () => {
                    this.online = window.Echo.connector.pusher.connection.state === 'connected';
                    this.resync();
                });

                // cursors: "awareness" is Yjs's list of who is here and where their cursor is. It is not saved:
                // it goes straight from browser to browser over the presence channel (Echo "whisper")
                awareness = new Awareness(ydoc);
                const people = window.Echo.join(`documents.${id}.people`);
                const share = (clients) => people.whisper('awareness', { update: toBase64(encodeAwarenessUpdate(awareness, clients)) });

                awareness.on('update', ({ added, updated, removed }, origin) => {
                    if (origin !== 'remote') share([...added, ...updated, ...removed]);
                });
                people.listenForWhisper('awareness', (event) => {
                    applyAwarenessUpdate(awareness, fromBase64(event.update), 'remote');
                });
                // someone opened the document: show them where our cursor is
                people.joining(() => share([ydoc.clientID]));
                // someone closed it: remove their cursor
                people.leaving((user) => {
                    const gone = [...awareness.getStates()].filter(([, state]) => state.user?.id === user.id).map(([clientId]) => clientId);
                    removeAwarenessStates(awareness, gone, 'remote');
                });

                editor = new Editor({
                    element: this.$refs.editor,
                    editable: this.editable,
                    extensions: [
                        // Yjs brings its own undo history, so the starter kit's is switched off; and opening a document must not change it
                        StarterKit.configure({ undoRedo: false, trailingNode: false }),
                        Placeholder.configure({ placeholder: 'Start writing…' }),
                        Collaboration.configure({ document: ydoc }),
                        CollaborationCaret.configure({ provider: { awareness }, user: me }),
                    ],
                    editorProps: { attributes: { class: 'quill-text' } },
                    onTransaction: ({ editor }) => this.refreshToolbar(editor),
                });
            },

            // saved changes from the server; applying one we already have changes nothing
            apply(rows) {
                for (const { id, payload } of rows) {
                    Y.applyUpdate(ydoc, fromBase64(payload), 'server');
                    lastId = Math.max(lastId, id);
                }
            },

            // ask the server for every change after the newest one we have
            async pull() {
                this.apply(await this.$wire.updatesAfter(lastId));
            },

            // back online: get what others wrote, then send everything we have. The parts the server already
            // has change nothing; the parts typed offline are new. Yjs merges both without conflicts.
            async resync() {
                if (!navigator.onLine) return;
                await this.pull();

                if (wasOffline && this.editable) {
                    pending = [];
                    this.$wire.saveUpdate(toBase64(Y.encodeStateAsUpdate(ydoc)));
                }
                wasOffline = false;
            },

            // merge the waiting updates into one and give it to Livewire's saveUpdate method
            send() {
                timer = null;
                if (pending.length === 0 || !this.online) return; // offline: resync sends it all later

                const update = Y.mergeUpdates(pending);
                pending = [];

                // saveUpdate answers with the saved change's number; no answer means it was not saved
                this.$wire.saveUpdate(toBase64(update))
                    .then((id) => { if (!id) wasOffline = true; })
                    .catch(() => { wasOffline = true; });
            },

            destroy() {
                this.send();
                clearTimeout(textTimer);
                window.Echo.leave(`documents.${id}`);
                window.Echo.leave(`documents.${id}.people`);
                awareness?.destroy();
                editor?.destroy();
                ydoc?.destroy();
            },

            // toolbar buttons call a Tiptap command, e.g. run('toggleBold') or run('toggleHeading', { level: 1 })
            run(command, options) {
                editor.chain().focus()[command](options).run();
            },

            refreshToolbar(editor) {
                this.active = {
                    bold: editor.isActive('bold'),
                    italic: editor.isActive('italic'),
                    strike: editor.isActive('strike'),
                    h1: editor.isActive('heading', { level: 1 }),
                    h2: editor.isActive('heading', { level: 2 }),
                    bulletList: editor.isActive('bulletList'),
                    orderedList: editor.isActive('orderedList'),
                };
            },
        };
    });
});
