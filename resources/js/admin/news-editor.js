import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const form = document.querySelector('[data-news-form]');
const toolbar = form?.querySelector('[data-editor-toolbar]');
const editorElement = form?.querySelector('[data-news-editor]');
const contentField = form?.querySelector('[data-news-content]');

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
        placeholder: 'Mulai menulis isi berita di sini...',
    });

    contentField.hidden = true;
    contentField.required = false;
    editorElement.classList.remove('hidden');
    editorElement.setAttribute('role', 'textbox');
    editorElement.setAttribute('aria-multiline', 'true');
    editorElement.setAttribute('aria-labelledby', 'content-label');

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

        const submitButton = form.querySelector('[data-news-submit]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.querySelector('[data-submit-label]')?.replaceChildren('Menyimpan...');
            submitButton.querySelector('[data-submit-spinner]')?.classList.remove('hidden');
        }
    });

    const statusSelect = form.querySelector('[data-news-status]');
    const publicationFields = form.querySelector('[data-publication-fields]');
    const publicationDate = form.querySelector('[data-published-at]');
    const submitLabel = form.querySelector('[data-submit-label]');

    const updateStatusFields = () => {
        const isPublished = statusSelect?.value === 'published';
        if (publicationFields) publicationFields.hidden = !isPublished;
        if (publicationDate) publicationDate.required = Boolean(isPublished);
        if (submitLabel && statusSelect) {
            submitLabel.textContent = statusSelect.value === 'draft' ? 'Simpan Draf' : 'Simpan Berita';
        }
    };

    statusSelect?.addEventListener('change', updateStatusFields);
    updateStatusFields();

    const excerptField = form.querySelector('[data-excerpt]');
    const excerptCount = form.querySelector('[data-excerpt-count]');
    excerptField?.addEventListener('input', () => {
        if (excerptCount) excerptCount.textContent = String(excerptField.value.length);
    });

    const imageInput = form.querySelector('[data-news-image]');
    const previewImage = form.querySelector('[data-image-preview-img]');
    const imagePlaceholder = form.querySelector('[data-image-placeholder]');
    let activePreviewUrl = null;

    imageInput?.addEventListener('change', () => {
        const image = imageInput.files?.[0];
        if (!image || !previewImage || !imagePlaceholder) return;

        if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
        activePreviewUrl = URL.createObjectURL(image);
        previewImage.src = activePreviewUrl;
        previewImage.hidden = false;
        previewImage.classList.remove('hidden');
        imagePlaceholder.hidden = true;
        imagePlaceholder.classList.add('hidden');
    });

    window.addEventListener('pagehide', () => {
        if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
    }, { once: true });
}
