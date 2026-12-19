document.addEventListener('DOMContentLoaded', function () {
    const imageInput = document.getElementById('image');
    const preview = document.getElementById('image-preview');
    if (!imageInput || !preview) return;
    let previewUrl = null;
    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.removeAttribute('src');
        preview.hidden = true;
    }
    imageInput.addEventListener('change', function () {
        clearPreview();
        imageInput.setCustomValidity('');
        const file = imageInput.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
            imageInput.setCustomValidity('Maximum file size is 5 MB.');
        } else if (file.type && !['image/jpeg', 'image/png', 'image/gif'].includes(file.type)) {
            imageInput.setCustomValidity('Select a JPEG, PNG or GIF image.');
        } else {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        }
        if (!imageInput.validity.valid) imageInput.reportValidity();
    });
    imageInput.form.addEventListener('reset', function () {
        clearPreview();
        imageInput.setCustomValidity('');
    });
});
