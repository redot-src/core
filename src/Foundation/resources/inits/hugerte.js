/**
 * Get the page's theme from the data-bs-theme attribute.
 *
 * @returns {string}
 */
const currentTheme = () => {
    const theme = $('html').attr('data-bs-theme');

    if (theme !== 'auto') return theme;

    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
};

/**
 * Initialize the HugeRTE editor.
 *
 * @param {string} selector
 * @param {object} options
 * @returns {object}
 * @see https://github.com/hugerte/hugerte-docs
 */
const initialize = async (selector, options = {}) => {
    if (typeof hugerte === 'undefined') {
        console.error('HugeRTE is not loaded.');
        return;
    }

    const theme = currentTheme();

    // Resolve Tabler tokens for the iframe body (parent CSS cannot style it).
    // Tabler defines them with var() and light-dark(), which only resolve in
    // this document, so read each one back as a computed color.
    const probe = document.body.appendChild(document.createElement('span'));
    const css = {};

    for (const property of ['--tblr-bg-forms', '--tblr-body-bg', '--tblr-body-color', '--tblr-primary']) {
        probe.style.color = `var(${property})`;
        css[property] = getComputedStyle(probe).color;
    }

    probe.remove();

    // Uploads go to the URL the component passes; without one, image uploads are off.
    const uploadUrl = $(selector).attr('hugerte-upload-url');

    const config = Object.assign({}, options, {
        selector: '#' + $(selector).attr('id'),
        language: document.documentElement.lang,
        directionality: document.documentElement.dir,
        height: 300,
        menubar: false,
        branding: false,
        skin: theme === 'dark' ? 'oxide-dark' : 'oxide',
        content_css: theme === 'dark' ? 'dark' : 'default',
        content_style: `body { color-scheme: ${theme}; background-color: ${css['--tblr-bg-forms'] || css['--tblr-body-bg']}; color: ${css['--tblr-body-color']}; } a { color: ${css['--tblr-primary']}; }`,
        plugins: 'advlist autolink code directionality link lists table image',
        toolbar:
            'undo redo | styles | bold italic underline forecolor backcolor | alignleft aligncenter alignright alignjustify outdent indent ltr rtl | bullist numlist | table image',
        toolbar_mode: 'sliding',
        image_title: true,
        automatic_uploads: Boolean(uploadUrl),
        images_upload_handler: (blobInfo, progress) =>
            new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.withCredentials = false;
                xhr.open('POST', uploadUrl);
                xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));

                xhr.upload.onprogress = (e) => {
                    progress((e.loaded / e.total) * 100);
                };

                xhr.onload = () => {
                    if (xhr.status === 403) {
                        reject({ message: 'HTTP Error: ' + xhr.status, remove: true });
                        return;
                    }

                    if (xhr.status < 200 || xhr.status >= 300) {
                        reject('HTTP Error: ' + xhr.status);
                        return;
                    }

                    const json = JSON.parse(xhr.responseText);

                    if (!json || typeof json.location != 'string') {
                        reject('Invalid JSON: ' + xhr.responseText);
                        return;
                    }

                    resolve(json.location);
                };

                xhr.onerror = () => {
                    reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
                };

                const formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());

                xhr.send(formData);
            }),
        file_picker_types: uploadUrl ? 'image' : '',
        file_picker_callback: (cb, value, meta) => {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/*');

            input.onchange = () => {
                const file = input.files[0];
                const reader = new FileReader();

                reader.onload = () => {
                    const id = 'blobid' + new Date().getTime();
                    const blobCache = hugerte.activeEditor.editorUpload.blobCache;
                    const base64 = reader.result.split(',')[1];
                    const blobInfo = blobCache.create(id, file, base64);
                    blobCache.add(blobInfo);

                    cb(blobInfo.blobUri(), { title: file.name });
                };

                reader.readAsDataURL(file);
            };

            input.click();
        },
    });

    const [instance] = await hugerte.init(config);
    $(selector).data('hugerte', instance);

    if (!instance) return;

    // The skin and content colors are fixed at init, so rebuild the editor in the new theme.
    const rebuild = () => {
        instance.save();
        instance.remove();
        initialize(selector, options);
    };

    // A theme change while the editor was loading had no listener yet.
    if (currentTheme() !== theme) {
        rebuild();
        return;
    }

    document.addEventListener('theme:changed', rebuild, { once: true });
};

return initialize;
