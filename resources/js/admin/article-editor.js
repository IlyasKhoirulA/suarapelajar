import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const form = document.querySelector('[data-article-form]');
const toolbar = form?.querySelector('[data-article-editor-toolbar]');
const editorElement = form?.querySelector('[data-article-editor]');
const contentField = form?.querySelector('[data-article-content]');

if (form && toolbar && editorElement && contentField) {
    const quill = new Quill(editorElement, {
        theme: 'snow',
        modules: { toolbar: { container: toolbar } },
        formats: ['header', 'bold', 'italic', 'underline', 'list', 'blockquote', 'link'],
        placeholder: 'Mulai menulis isi artikel di sini...',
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

        const submitButton = form.querySelector('[data-article-submit]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.querySelector('[data-article-submit-label]')?.replaceChildren('Menyimpan...');
            submitButton.querySelector('[data-article-submit-spinner]')?.classList.remove('hidden');
        }
    });

    const statusSelect = form.querySelector('[data-article-status]');
    const publicationFields = form.querySelector('[data-article-publication-fields]');
    const publicationDate = form.querySelector('[data-article-published-at]');
    const submitLabel = form.querySelector('[data-article-submit-label]');

    const updateStatusFields = () => {
        const isPublished = statusSelect?.value === 'published';
        if (publicationFields) publicationFields.hidden = !isPublished;
        if (publicationDate) publicationDate.required = Boolean(isPublished);
        if (publicationDate) publicationDate.disabled = !isPublished;
        if (submitLabel && statusSelect) {
            submitLabel.textContent = statusSelect.value === 'draft' ? 'Simpan Draf' : 'Simpan Artikel';
        }
    };

    statusSelect?.addEventListener('change', updateStatusFields);
    updateStatusFields();

    const excerptField = form.querySelector('[data-article-excerpt]');
    const excerptCount = form.querySelector('[data-article-excerpt-count]');
    excerptField?.addEventListener('input', () => {
        if (excerptCount) excerptCount.textContent = String(excerptField.value.length);
    });

    const imageInput = form.querySelector('[data-article-image]');
    const previewImage = form.querySelector('[data-article-image-preview]');
    const imagePlaceholder = form.querySelector('[data-article-image-placeholder]');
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
