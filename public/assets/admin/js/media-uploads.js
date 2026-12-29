(() => {
    const form = document.getElementById('uploadMediaForm');
    const zone = document.getElementById('dropzoneBox');
    const input = document.getElementById('mediaFileInput');
    if (!form || !zone || !input) return;

    const maxSize = 50 * 1024 * 1024;
    let pending = Promise.resolve();
    let batchTotal = 0;
    let batchDone = 0;
    let batchSuccess = 0;

    function onBatchFileFinished() {
        batchDone++;
        if (batchDone >= batchTotal && batchTotal > 0) {
            const totalUploaded = batchSuccess;
            batchTotal = 0;
            batchDone = 0;
            batchSuccess = 0;
            if (typeof window.showAdminToast === 'function' && totalUploaded > 0) {
                window.showAdminToast(
                    totalUploaded === 1
                        ? '1 file uploaded to Media Library.'
                        : `${totalUploaded} files uploaded to Media Library.`,
                    'success'
                );
            }
        }
    }

    function transfer(url, body, progress, blob = false) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.responseType = blob ? 'blob' : 'json';
            xhr.setRequestHeader('Accept', 'application/json');
            (blob ? xhr : xhr.upload).onprogress = event => {
                progress(event.lengthComputable ? Math.round(event.loaded / event.total * 100) : null);
            };
            xhr.upload.onload = () => { if (!blob) progress(100); };
            xhr.onload = () => {
                if (xhr.status >= 200 && xhr.status < 300 && (blob || xhr.response?.success)) resolve(xhr.response);
                else reject(new Error(xhr.response?.message || (blob ? 'Could not fetch this image. Try pasting the copied image.' : 'Upload failed.')));
            };
            xhr.onerror = () => reject(new Error('Connection lost. Please try again.'));
            xhr.send(body);
        });
    }

    async function fromUrl(source, progress) {
        const url = new URL(source);
        let blob;
        if (url.protocol === 'data:' || url.protocol === 'blob:' || url.origin === location.origin) {
            const result = await fetch(url);
            if (!result.ok) throw new Error('Could not read the image.');
            blob = await result.blob();
        } else {
            const body = new FormData();
            body.set('_token', form.elements._token.value);
            body.set('url', source);
            blob = await transfer(form.dataset.importUrl, body, progress, true);
        }
        const extensions = {'image/jpeg':'jpg', 'image/png':'png', 'image/webp':'webp', 'image/gif':'gif', 'image/avif':'avif'};
        const extension = extensions[blob.type];
        if (!extension) throw new Error('Choose a JPEG, PNG, WebP, GIF or AVIF image.');
        const stem = /^https?:$/.test(url.protocol) && url.pathname.split('/').pop().replace(/\.[^.]*$/, '');
        return new File([blob], (stem || 'browser-image') + '.' + extension, {type: blob.type});
    }

    function startBatch(sources) {
        if (!sources.length) return;
        // Switch immediately to Media Library so skeleton thumbnails & progress show live in the grid
        if (typeof window.switchMediaTab === 'function') {
            window.switchMediaTab('library');
        }
        sources.forEach(enqueue);
    }

    function enqueue(source) {
        batchTotal++;
        const skeleton = typeof window.createUploadSkeletonTile === 'function'
            ? window.createUploadSkeletonTile(source.name || 'Browser image')
            : null;

        pending = pending.then(async () => {
            skeleton?.update('Preparing…', null);
            const file = typeof source === 'string' ? await fromUrl(source, n => skeleton?.update('Reading', n)) : source;
            skeleton?.setName(file.name);
            if (file.size > maxSize) throw new Error('File exceeds the 50 MB limit.');
            const body = new FormData();
            body.set('_token', form.elements._token.value);
            body.set('file', file);
            skeleton?.update('Uploading', 0);
            const result = await transfer(
                form.action,
                body,
                n => n === 100 ? skeleton?.update('Saving…', 100) : skeleton?.update('Uploading', n)
            );
            batchSuccess++;
            skeleton?.resolve(result.media);
        }).catch(error => {
            skeleton?.fail(error.message);
        }).finally(() => {
            onBatchFileFinished();
        });
    }

    function readTransfer(data) {
        const files = Array.from(data.files);
        if (files.length) return files;
        const template = document.createElement('template');
        template.innerHTML = data.getData('text/html');
        const images = Array.from(template.content.querySelectorAll('img[src]'), img => img.getAttribute('src'));
        const links = (data.getData('text/uri-list') || data.getData('text/plain')).split(/\r?\n/);
        return [...new Set((images.length ? images : links).map(s => s.trim()).filter(s => /^(https?:\/\/|data:image\/|blob:)/i.test(s)))];
    }

    input.addEventListener('change', () => {
        startBatch(Array.from(input.files));
        input.value = '';
    });
    document.addEventListener('paste', event => {
        if (event.target.closest?.('input, textarea, [contenteditable=true]') || !event.clipboardData) return;
        const sources = readTransfer(event.clipboardData);
        if (sources.length) {
            event.preventDefault();
            startBatch(sources);
        }
    });
    zone.addEventListener('dragover', event => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    });
    zone.addEventListener('dragleave', event => {
        if (!zone.contains(event.relatedTarget)) zone.classList.remove('is-dragging');
    });
    zone.addEventListener('drop', event => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
        startBatch(readTransfer(event.dataTransfer));
    });
})();
