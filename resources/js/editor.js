import { Editor } from '@tiptap/core';
import Collaboration from '@tiptap/extension-collaboration';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { fromBase64, toBase64 } from 'lib0/buffer';
import * as Y from 'yjs';

// The text editor on a document's page. Livewire renders the page around it; this Alpine component owns the editor.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('documentEditor', ({ id, editable, updates }) => {
        // kept outside Alpine's data on purpose: Tiptap and Yjs must not be wrapped in Alpine's reactive proxy
        let editor;
        let ydoc;
        let pending = []; // local changes waiting to be sent
        let timer = null;

        return {
            // which toolbar buttons are switched on where the cursor is
            active: {},

            init() {
                // the shared document: Yjs keeps the text, Tiptap only shows and edits it
                ydoc = new Y.Doc();

                // rebuild the text from every saved change
                for (const update of updates) {
                    Y.applyUpdate(ydoc, fromBase64(update), 'server');
                }

                // every change typed here becomes a small binary "update": collect them, send them together
                ydoc.on('update', (update, origin) => {
                    if (origin === 'server') return; // it came from the server: nothing to send back

                    pending.push(update);
                    timer ??= setTimeout(() => this.send(), 250);
                });

                // changes from everyone else arrive through Reverb and go straight into the shared document
                window.Echo.private(`documents.${id}`).listen('DocumentUpdated', (event) => {
                    Y.applyUpdate(ydoc, fromBase64(event.update), 'server');
                });

                editor = new Editor({
                    element: this.$refs.editor,
                    editable,
                    extensions: [
                        // Yjs brings its own undo history, so the starter kit's is switched off; and opening a document must not change it
                        StarterKit.configure({ undoRedo: false, trailingNode: false }),
                        Placeholder.configure({ placeholder: 'Start writing…' }),
                        Collaboration.configure({ document: ydoc }),
                    ],
                    editorProps: { attributes: { class: 'quill-text' } },
                    onTransaction: ({ editor }) => this.refreshToolbar(editor),
                });
            },

            // merge the waiting updates into one and give it to Livewire's saveUpdate method
            send() {
                timer = null;
                if (pending.length === 0) return;

                const update = Y.mergeUpdates(pending);
                pending = [];

                this.$wire.saveUpdate(toBase64(update));
            },

            destroy() {
                this.send();
                window.Echo.leave(`documents.${id}`);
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
