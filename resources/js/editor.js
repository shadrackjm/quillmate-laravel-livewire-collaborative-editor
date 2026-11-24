import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Placeholder } from '@tiptap/extensions';

// The text editor on a document's page. Livewire renders the page around it; this Alpine component owns the editor.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('documentEditor', ({ editable }) => {
        // kept outside Alpine's data on purpose: Tiptap must not be wrapped in Alpine's reactive proxy
        let editor;

        return {
            // which toolbar buttons are switched on where the cursor is
            active: {},

            init() {
                editor = new Editor({
                    element: this.$refs.editor,
                    editable,
                    extensions: [
                        StarterKit,
                        Placeholder.configure({ placeholder: 'Start writing…' }),
                    ],
                    editorProps: { attributes: { class: 'quill-text' } },
                    onTransaction: () => this.refreshToolbar(),
                });
            },

            destroy() {
                editor?.destroy();
            },

            // toolbar buttons call a Tiptap command, e.g. run('toggleBold') or run('toggleHeading', { level: 1 })
            run(command, options) {
                editor.chain().focus()[command](options).run();
            },

            refreshToolbar() {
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
