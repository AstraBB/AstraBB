import { Editor, Node, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import { TextStyle } from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import Highlight from '@tiptap/extension-highlight';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import { Table } from '@tiptap/extension-table';
import TableRow from '@tiptap/extension-table-row';
import TableCell from '@tiptap/extension-table-cell';
import TableHeader from '@tiptap/extension-table-header';
import TaskList from '@tiptap/extension-task-list';
import TaskItem from '@tiptap/extension-task-item';
import CharacterCount from '@tiptap/extension-character-count';
import Placeholder from '@tiptap/extension-placeholder';

/**
 * Lossless Spoiler Block Node for AstraBB Visual Editor ([spoiler] / [spoiler=Title]).
 */
const BbcodeSpoiler = Node.create({
    name: 'bbcodeSpoiler',
    group: 'block',
    content: 'block+',
    defining: true,
    addAttributes() {
        return {
            title: {
                default: '',
                parseHTML: (el) => el.getAttribute('data-spoiler-title') || '',
                renderHTML: (attrs) => (attrs.title ? { 'data-spoiler-title': attrs.title } : {}),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'div[data-bbcode-spoiler="1"]' }];
    },
    renderHTML({ HTMLAttributes }) {
        return ['div', mergeAttributes({ 'data-bbcode-spoiler': '1', class: 'astra-spoiler-node' }, HTMLAttributes), 0];
    },
    addCommands() {
        return {
            toggleSpoiler:
                (attrs = {}) =>
                ({ commands }) =>
                    commands.toggleWrap(this.name, attrs),
        };
    },
});

/**
 * Reusable AstraBB CMS WYSIWYG Editor (Tiptap / ProseMirror, MIT License).
 * Loaded ONLY on CMS editor views (zero JS overhead on regular forum pages).
 */
window.initAstraCmsEditor = function initAstraCmsEditor(opts) {
    const mountEl = document.querySelector(opts.mountSelector || '#cms-editor-mount');
    const hiddenInput = document.querySelector(opts.inputSelector || '#cms-content-input');
    const formatInput = document.querySelector(opts.formatSelector || '#cms-format-input');
    const bbcodeTextarea = document.querySelector(opts.bbcodeSelector || '#cms-bbcode-textarea');
    const shellEl = document.querySelector(opts.shellSelector || '#cms-editor-shell');
    const wordCountEl = document.querySelector(opts.wordCountSelector || '#cms-word-count');

    if (!mountEl || !hiddenInput) {
        return null;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const uploadUrl = opts.uploadUrl || '';

    const editor = new Editor({
        element: mountEl,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: false,
                underline: false,
            }),
            BbcodeSpoiler,
            Underline,
            TextStyle,
            Color,
            Highlight.configure({ multicolor: true }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            Link.configure({
                openOnClick: false,
                autolink: true,
                HTMLAttributes: { rel: 'noopener noreferrer' },
            }),
            Image.configure({
                inline: false,
                allowBase64: false,
            }),
            Table.configure({ resizable: false }),
            TableRow,
            TableHeader,
            TableCell,
            TaskList,
            TaskItem.configure({ nested: true }),
            CharacterCount,
            Placeholder.configure({
                placeholder: 'Beginne hier mit dem Inhalt deiner Seite … (Bilder können auch per Drag-and-drop oder Strg+V eingefügt werden)',
            }),
        ],
        content: opts.initialHtml || '<p></p>',
        editorProps: {
            handleDrop(view, event) {
                const files = Array.from(event.dataTransfer?.files || []).filter((f) => f.type.startsWith('image/'));
                if (!files.length || !uploadUrl) return false;
                event.preventDefault();
                uploadAndInsertImages(files);
                return true;
            },
            handlePaste(view, event) {
                const files = Array.from(event.clipboardData?.files || []).filter((f) => f.type.startsWith('image/'));
                if (!files.length || !uploadUrl) return false;
                event.preventDefault();
                uploadAndInsertImages(files);
                return true;
            },
        },
        onUpdate({ editor: ed }) {
            if (!formatInput || formatInput.value === 'html') {
                hiddenInput.value = ed.getHTML();
            }
            updateWordCount(ed);
            updateToolbarState(ed);
            if (typeof opts.onChange === 'function') {
                opts.onChange(ed.getHTML());
            }
        },
        onSelectionUpdate({ editor: ed }) {
            updateToolbarState(ed);
        },
    });

    function updateWordCount(ed) {
        if (!wordCountEl) return;
        const words = ed.storage.characterCount?.words?.() ?? 0;
        const chars = ed.storage.characterCount?.characters?.() ?? 0;
        wordCountEl.textContent = `${words} Wörter · ${chars} Zeichen`;
    }

    function updateToolbarState(ed) {
        if (!shellEl) return;
        shellEl.querySelectorAll('[data-cmd]').forEach((btn) => {
            const cmd = btn.getAttribute('data-cmd');
            let active = false;
            if (cmd === 'bold') active = ed.isActive('bold');
            else if (cmd === 'italic') active = ed.isActive('italic');
            else if (cmd === 'underline') active = ed.isActive('underline');
            else if (cmd === 'strike') active = ed.isActive('strike');
            else if (cmd === 'h2') active = ed.isActive('heading', { level: 2 });
            else if (cmd === 'h3') active = ed.isActive('heading', { level: 3 });
            else if (cmd === 'h4') active = ed.isActive('heading', { level: 4 });
            else if (cmd === 'paragraph') active = ed.isActive('paragraph');
            else if (cmd === 'bulletList') active = ed.isActive('bulletList');
            else if (cmd === 'orderedList') active = ed.isActive('orderedList');
            else if (cmd === 'taskList') active = ed.isActive('taskList');
            else if (cmd === 'blockquote') active = ed.isActive('blockquote');
            else if (cmd === 'code') active = ed.isActive('code');
            else if (cmd === 'codeBlock') active = ed.isActive('codeBlock');
            else if (cmd === 'link') active = ed.isActive('link');
            else if (cmd === 'alignLeft') active = ed.isActive({ textAlign: 'left' });
            else if (cmd === 'alignCenter') active = ed.isActive({ textAlign: 'center' });
            else if (cmd === 'alignRight') active = ed.isActive({ textAlign: 'right' });
            else if (cmd === 'alignJustify') active = ed.isActive({ textAlign: 'justify' });
            btn.classList.toggle('is-active', active);
        });
    }

    async function uploadAndInsertImages(files) {
        if (!uploadUrl) return;
        const formData = new FormData();
        files.forEach((f) => formData.append('files[]', f));
        try {
            const resp = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await resp.json();
            if (!resp.ok) {
                alert(data.message || 'Bildupload fehlgeschlagen.');
                return;
            }
            (data.uploaded || []).forEach((item) => {
                if (item.is_image) {
                    editor.chain().focus().setImage({ src: item.url, alt: item.alt_text || item.display_name }).run();
                } else {
                    editor.chain().focus().insertContent(`<a href="${item.url}">${item.display_name}</a>`).run();
                }
            });
        } catch (e) {
            alert('Bildupload konnte nicht durchgeführt werden.');
        }
    }

    // Bind toolbar buttons
    if (shellEl) {
        shellEl.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-cmd]');
            if (!btn) return;
            e.preventDefault();
            const cmd = btn.getAttribute('data-cmd');
            const c = editor.chain().focus();

            switch (cmd) {
                case 'undo': c.undo().run(); break;
                case 'redo': c.redo().run(); break;
                case 'bold': c.toggleBold().run(); break;
                case 'italic': c.toggleItalic().run(); break;
                case 'underline': c.toggleUnderline().run(); break;
                case 'strike': c.toggleStrike().run(); break;
                case 'paragraph': c.setParagraph().run(); break;
                case 'h2': c.toggleHeading({ level: 2 }).run(); break;
                case 'h3': c.toggleHeading({ level: 3 }).run(); break;
                case 'h4': c.toggleHeading({ level: 4 }).run(); break;
                case 'alignLeft': c.setTextAlign('left').run(); break;
                case 'alignCenter': c.setTextAlign('center').run(); break;
                case 'alignRight': c.setTextAlign('right').run(); break;
                case 'alignJustify': c.setTextAlign('justify').run(); break;
                case 'bulletList': c.toggleBulletList().run(); break;
                case 'orderedList': c.toggleOrderedList().run(); break;
                case 'taskList': c.toggleTaskList().run(); break;
                case 'blockquote': c.toggleBlockquote().run(); break;
                case 'hr': c.setHorizontalRule().run(); break;
                case 'code': c.toggleCode().run(); break;
                case 'codeBlock': c.toggleCodeBlock().run(); break;
                case 'clearFormat': c.unsetAllMarks().clearNodes().run(); break;
                case 'tableInsert': c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(); break;
                case 'tableAddRow': c.addRowAfter().run(); break;
                case 'tableDelRow': c.deleteRow().run(); break;
                case 'tableAddCol': c.addColumnAfter().run(); break;
                case 'tableDelCol': c.deleteColumn().run(); break;
                case 'tableDelete': c.deleteTable().run(); break;
                case 'link': {
                    const prev = editor.getAttributes('link').href || '';
                    const url = window.prompt('Link-URL eingeben (leer lassen zum Entfernen):', prev);
                    if (url === null) break;
                    if (url.trim() === '') {
                        c.extendMarkRange('link').unsetLink().run();
                    } else {
                        c.extendMarkRange('link').setLink({ href: url.trim() }).run();
                    }
                    break;
                }
                case 'fullscreen': {
                    shellEl.classList.toggle('is-fullscreen');
                    break;
                }
                case 'mediaPicker': {
                    if (typeof opts.onOpenMediaPicker === 'function') {
                        opts.onOpenMediaPicker((item) => {
                            if (item.is_image) {
                                editor.chain().focus().setImage({ src: item.url, alt: item.alt_text || item.display_name }).run();
                            } else {
                                editor.chain().focus().insertContent(`<a href="${item.url}">${item.display_name}</a>`).run();
                            }
                        });
                    }
                    break;
                }
                case 'imageUpload': {
                    const picker = document.createElement('input');
                    picker.type = 'file';
                    picker.accept = 'image/*';
                    picker.multiple = true;
                    picker.onchange = () => {
                        if (picker.files?.length) uploadAndInsertImages(Array.from(picker.files));
                    };
                    picker.click();
                    break;
                }
            }
        });

        const colorInput = shellEl.querySelector('[data-color-input]');
        if (colorInput) {
            colorInput.addEventListener('input', (e) => {
                editor.chain().focus().setColor(e.target.value).run();
            });
        }

        const bgColorInput = shellEl.querySelector('[data-bgcolor-input]');
        if (bgColorInput) {
            bgColorInput.addEventListener('input', (e) => {
                editor.chain().focus().toggleHighlight({ color: e.target.value }).run();
            });
        }
    }

    updateWordCount(editor);
    updateToolbarState(editor);

    return {
        editor,
        setHtml(html) {
            editor.commands.setContent(html || '<p></p>');
            if (!formatInput || formatInput.value === 'html') {
                hiddenInput.value = editor.getHTML();
            }
            updateWordCount(editor);
        },
        getHtml() {
            return editor.getHTML();
        },
        insertLink(url, label) {
            if (!url) return;
            const { empty } = editor.state.selection;
            if (empty && label) {
                editor.chain().focus().insertContent(`<a href="${url}">${label}</a>`).run();
            } else {
                editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
            }
        },
    };
};
