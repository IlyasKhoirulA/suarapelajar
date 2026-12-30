import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const form = document.querySelector('[data-event-form]');
const toolbar = form?.querySelector('[data-editor-toolbar]');
const editorElement = form?.querySelector('[data-event-editor]');
const contentField = form?.querySelector('[data-event-content]');

if (form && toolbar && editorElement && contentField) {
    const quill = new Quill(editorElement, {
        theme: 'snow',
        modules: {
            toolbar: {
                container: toolbar,
                handlers: {
                    undo() {
                        this.quill.history.undo();
                    },
                    redo() {
                        this.quill.history.redo();
                    },
                },
            },
            history: { delay: 1000, maxStack: 100, userOnly: true },
        },
        formats: ['header', 'bold', 'italic', 'underline', 'list', 'blockquote', 'link'],
        placeholder: 'Mulai menulis informasi agenda...',
    });

    contentField.hidden = true;
    contentField.required = false;
    editorElement.classList.remove('hidden');

    const syncContent = () => {
        contentField.value = quill.getText().trim() ? quill.root.innerHTML : '';
    };

    quill.on('text-change', syncContent);
    syncContent();

    form.addEventListener('submit', (event) => {
        syncContent();

        if (!contentField.value) {
            event.preventDefault();
            quill.focus();
            return;
        }

        const button = form.querySelector('[data-event-submit]');
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.querySelector('[data-submit-label]')?.replaceChildren('Menyimpan...');
            button.querySelector('[data-submit-spinner]')?.classList.remove('hidden');
        }
    });

    const statusSelect = form.querySelector('[data-event-status]');
    const publicationFields = form.querySelector('[data-publication-fields]');
    const publicationDate = form.querySelector('[data-published-at]');
    const submitLabel = form.querySelector('[data-submit-label]');

    const updateStatusFields = () => {
        const published = statusSelect?.value === 'published';

        if (publicationFields) publicationFields.hidden = !published;
        if (publicationDate) publicationDate.required = published;

        if (submitLabel && statusSelect) {
            submitLabel.textContent = statusSelect.value === 'draft'
                ? 'Simpan Draf'
                : 'Simpan Agenda';
        }
    };

    statusSelect?.addEventListener('change', updateStatusFields);
    updateStatusFields();

    const excerpt = form.querySelector('[data-excerpt]');
    const excerptCount = form.querySelector('[data-excerpt-count]');

    excerpt?.addEventListener('input', () => {
        if (excerptCount) excerptCount.textContent = String(excerpt.value.length);
    });

    const imageInput = form.querySelector('[data-event-image]');
    const previewImage = form.querySelector('[data-image-preview-img]');
    const imagePlaceholder = form.querySelector('[data-image-placeholder]');
    let previewUrl = null;

    imageInput?.addEventListener('change', () => {
        const image = imageInput.files?.[0];
        if (!image || !previewImage || !imagePlaceholder) return;

        if (previewUrl) URL.revokeObjectURL(previewUrl);

        previewUrl = URL.createObjectURL(image);
        previewImage.src = previewUrl;
        previewImage.hidden = false;
        previewImage.classList.remove('hidden');
        imagePlaceholder.hidden = true;
        imagePlaceholder.classList.add('hidden');
    });

    window.addEventListener('pagehide', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    }, { once: true });
}
