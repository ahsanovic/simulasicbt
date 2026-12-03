import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import QuillTableBetter from 'quill-table-better';
import 'quill-table-better/dist/quill-table-better.css';
import katex from 'katex';
import 'katex/dist/katex.min.css';

window.katex = katex;

Quill.register({ 'modules/table-better': QuillTableBetter }, true);

const BaseImage = Quill.import('formats/image');

class StorageImage extends BaseImage {
    static sanitize(url) {
        if (typeof url === 'string' && (url.startsWith('/') || url.startsWith('http://') || url.startsWith('https://'))) {
            return url;
        }

        return BaseImage.sanitize(url);
    }
}

Quill.register(StorageImage, true);

function appUrl() {
    return document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') ?? window.location.origin;
}

function editorImageUrl(path) {
    if (typeof path !== 'string' || path === '') {
        return '';
    }

    if (path.startsWith('http://') || path.startsWith('https://')) {
        return path;
    }

    const normalized = path.replace(/^\/+/, '');

    return `${appUrl()}/${normalized}`;
}

function resolveStorageUrlsInHtml(html) {
    if (typeof html !== 'string' || html === '') {
        return html;
    }

    const base = appUrl();

    return html.replace(/\bsrc=(["'])(?!https?:\/\/)(\/?storage\/[^"']+)\1/gi, (match, quote, path) => {
        const normalized = path.replace(/^\/+/, '');

        return `src=${quote}${base}/${normalized}${quote}`;
    });
}

function insertImage(quill, index, path) {
    const url = editorImageUrl(path);

    if (! url) {
        return false;
    }

    quill.insertEmbed(index, 'image', url, 'user');
    quill.setSelection(index + 1);

    return true;
}

/**
 * Clean HTML for saving: semantic markup (real <ul>/<ol>, plain <table>) without
 * the helper <temporary> nodes the table plugin keeps inside tables while editing.
 */
function editorHtml(quill) {
    return quill.getSemanticHTML()
        // helper nodes the table plugin keeps inside a table while editing
        .replace(/<temporary[^>]*>[\s\S]*?<\/temporary>/gi, '')
        // editing-only highlight classes
        .replace(/\s*class="ql-cell-(?:focused|selected)"/g, '')
        // getSemanticHTML turns every space into &nbsp;, which stops lines from wrapping
        .replace(/&nbsp;/g, ' ');
}

function syncContent(quill, wire) {
    wire.$set('content', editorHtml(quill), false);
}

window.syncQuestionContentEditor = function syncQuestionContentEditor(wire) {
    const quill = document.getElementById('question-content-editor')?.__questionQuill;

    return quill ? editorHtml(quill) : '';
};

window.saveQuestionForm = async function saveQuestionForm(wire) {
    const content = window.syncQuestionContentEditor(wire);

    await wire.save(content);
};

function pickImage(quill, wire) {
    const input = document.createElement('input');
    input.setAttribute('type', 'file');
    input.setAttribute('accept', 'image/jpeg,image/png,image/webp,image/gif');
    input.click();

    input.onchange = () => {
        const file = input.files?.[0];

        if (! file) {
            return;
        }

        const range = quill.getSelection(true) ?? { index: Math.max(0, quill.getLength() - 1), length: 0 };

        wire.$upload(
            'editorImage',
            file,
            async () => {
                try {
                    const path = await wire.processEditorImage();

                    if (! insertImage(quill, range.index, path)) {
                        window.alert('URL gambar tidak valid.');

                        return;
                    }

                    syncContent(quill, wire);
                } catch (error) {
                    const message = error?.message
                        ?? Object.values(error?.errors ?? {})[0]?.[0]
                        ?? 'Gagal mengunggah gambar.';

                    window.alert(message);
                }
            },
            () => {
                window.alert('Gagal mengunggah gambar.');
            },
        );
    };
}

window.initQuestionContentEditor = function initQuestionContentEditor(editorEl, wire) {
    if (! editorEl || ! wire) {
        return null;
    }

    editorEl.innerHTML = '';

    const quill = new Quill(editorEl, {
        theme: 'snow',
        modules: {
            toolbar: {
                container: [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link', 'image', 'table-better'],
                    ['clean'],
                ],
                handlers: {
                    image() {
                        pickImage(quill, wire);
                    },
                },
            },
            table: false,
            'table-better': {
                language: 'en_US',
                menus: ['column', 'row', 'merge', 'table', 'cell', 'wrap', 'delete'],
                toolbarTable: true,
            },
            keyboard: {
                bindings: QuillTableBetter.keyboardBindings,
            },
        },
    });

    const initial = wire.$get('content') || '';

    let isBooting = true;

    if (initial !== '') {
        // Tables only load correctly through the clipboard converter + updateContents.
        quill.updateContents(quill.clipboard.convert({ html: resolveStorageUrlsInHtml(initial) }), 'silent');
    }

    isBooting = false;

    quill.on('text-change', () => {
        if (isBooting) {
            return;
        }

        syncContent(quill, wire);
    });

    editorEl.__questionQuill = quill;

    return quill;
};

export default {};
