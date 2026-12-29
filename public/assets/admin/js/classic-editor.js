function safeEditorUrl(value, link = true) {
    if (/[\x00-\x20\\]/.test(value)) return false;
    return /^https?:\/\/[^/]+/i.test(value) || /^\/(?!\/)/.test(value)
        || (link && /^(?:#|mailto:|tel:)/i.test(value));
}

function cleanEditorHtml(html) {
    const body = new DOMParser().parseFromString(html, 'text/html').body;
    const allowed = new Set('p div br h1 h2 h3 h4 h5 h6 b strong i em u s blockquote ul ol li a img hr pre code table thead tbody tr th td'.split(' '));
    body.querySelectorAll('script,style,iframe,object,svg,math,template').forEach(node => node.remove());
    body.querySelectorAll('*').forEach(node => {
        const tag = node.localName;
        if (!allowed.has(tag)) {
            node.replaceWith(...node.childNodes);
            return;
        }
        [...node.attributes].forEach(attribute => {
            const { name, value } = attribute;
            const safe = (name === 'style' && /^text-align:\s*(left|right|center|justify);?$/i.test(value))
                || (tag === 'a' && name === 'href' && safeEditorUrl(value))
                || (tag === 'a' && name === 'target' && value === '_blank')
                || (tag === 'a' && name === 'rel' && value === 'noopener noreferrer')
                || (tag === 'img' && ((name === 'src' && safeEditorUrl(value, false)) || name === 'alt'));
            if (!safe) node.removeAttribute(name);
        });
    });
    return body.innerHTML;
}

document.querySelectorAll('.classic-editor').forEach(editor => {
    const textarea = editor.querySelector('textarea');
    const visual = editor.querySelector('[data-rich-visual]');
    const toolbar = editor.querySelector('[data-rich-controls]');
    const format = editor.querySelector('[data-rich-format]');
    const status = editor.querySelector('[data-rich-status]');
    const mediaButton = editor.querySelector('[data-rich-media]');
    let mode = 'visual';
    let range = null;

    function updateWords() {
        const text = mode === 'visual' ? visual.innerText :
            new DOMParser().parseFromString(textarea.value, 'text/html').body.textContent;
        const count = text.trim().split(/\s+/).filter(Boolean).length;
        status.textContent = count + (count === 1 ? ' word' : ' words');
    }

    function syncVisual() {
        textarea.value = visual.textContent.trim() || visual.querySelector('img') ? cleanEditorHtml(visual.innerHTML) : '';
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function setMode(next, focus = true) {
        if (next !== mode) {
            if (next === 'code') {
                syncVisual();
            } else {
                visual.innerHTML = cleanEditorHtml(textarea.value);
                range = null;
            }
            mode = next;
        }
        visual.hidden = next !== 'visual';
        textarea.hidden = next !== 'code';
        format.hidden = next !== 'visual';
        if (mediaButton) mediaButton.hidden = next !== 'visual';
        editor.querySelectorAll('[data-rich-mode]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.richMode === mode));
        });
        updateWords();
        if (focus) (mode === 'visual' ? visual : textarea).focus();
    }

    function restoreSelection() {
        visual.focus();
        const selection = window.getSelection();
        if (range && visual.contains(range.commonAncestorContainer)) {
            selection.removeAllRanges();
            selection.addRange(range);
        }
    }

    const blockSelect = editor.querySelector('[data-rich-block]');

    function syncBlockFormat() {
        if (!blockSelect || mode !== 'visual') return;
        const selection = window.getSelection();
        if (!selection || !selection.rangeCount || !visual.contains(selection.anchorNode)) return;
        const el = selection.anchorNode.nodeType === 1 ? selection.anchorNode : selection.anchorNode.parentElement;
        const block = el ? el.closest('h1, h2, h3, h4, h5, h6, blockquote, p') : null;
        const tag = (block && visual.contains(block)) ? block.localName : 'p';
        if (blockSelect.value !== tag) {
            blockSelect.value = tag;
        }
    }

    function command(name, value = null) {
        restoreSelection();
        document.execCommand(name, false, value);
        syncVisual();
        syncBlockFormat();
    }

    toolbar.hidden = false;
    status.hidden = false;
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch {}
    setMode('visual', false);
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (selection.rangeCount && visual.contains(selection.anchorNode) && visual.contains(selection.focusNode)) {
            range = selection.getRangeAt(0).cloneRange();
            syncBlockFormat();
        }
    });
    visual.addEventListener('keyup', syncBlockFormat);
    visual.addEventListener('mouseup', syncBlockFormat);
    editor.querySelectorAll('[data-rich-mode]').forEach(button => {
        button.addEventListener('click', () => setMode(button.dataset.richMode));
    });
    editor.querySelectorAll('[data-rich-command]').forEach(button => {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => command(button.dataset.richCommand));
    });
    blockSelect.addEventListener('change', event => {
        command('formatBlock', event.target.value);
    });

    visual.addEventListener('input', syncVisual);
    visual.addEventListener('paste', event => {
        event.preventDefault();
        command('insertText', event.clipboardData.getData('text/plain'));
    });
    visual.addEventListener('drop', event => event.preventDefault());
    textarea.addEventListener('input', updateWords);
    textarea.addEventListener('invalid', () => setMode('code', false));

    function openLinkModal(anchor = null) {
        if (!window.__openRichLinkModal) return;
        window.__openRichLinkModal({
            anchor,
            onApply: (url, newTab) => {
                restoreSelection();
                if (anchor && visual.contains(anchor)) {
                    anchor.setAttribute('href', url);
                    if (newTab) {
                        anchor.setAttribute('target', '_blank');
                        anchor.setAttribute('rel', 'noopener noreferrer');
                    } else {
                        anchor.removeAttribute('target');
                        anchor.removeAttribute('rel');
                    }
                    syncVisual();
                    return;
                }
                const selNow = window.getSelection();
                if (!selNow || selNow.isCollapsed) {
                    const a = document.createElement('a');
                    a.href = url;
                    a.textContent = url;
                    if (newTab) {
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                    }
                    command('insertHTML', a.outerHTML);
                } else {
                    command('createLink', url);
                    const afterNode = selNow.anchorNode?.nodeType === 1 ? selNow.anchorNode : selNow.anchorNode?.parentElement;
                    const created = afterNode?.closest('a');
                    if (created && visual.contains(created)) {
                        if (newTab) {
                            created.setAttribute('target', '_blank');
                            created.setAttribute('rel', 'noopener noreferrer');
                        } else {
                            created.removeAttribute('target');
                            created.removeAttribute('rel');
                        }
                        syncVisual();
                    }
                }
            },
            onRemove: () => {
                restoreSelection();
                if (anchor && visual.contains(anchor)) {
                    anchor.replaceWith(...anchor.childNodes);
                    syncVisual();
                } else {
                    command('unlink');
                }
            },
        });
    }

    editor.querySelector('[data-rich-link]').addEventListener('click', () => {
        const sel = window.getSelection();
        let anchor = null;
        if (sel && sel.rangeCount > 0) {
            const node = sel.getRangeAt(0).commonAncestorContainer;
            const el = node.nodeType === 1 ? node : node.parentElement;
            anchor = el ? el.closest('a') : null;
            if (anchor && !visual.contains(anchor)) anchor = null;
        }
        openLinkModal(anchor);
    });

    visual.addEventListener('click', e => {
        const a = e.target.closest('a');
        if (a && visual.contains(a)) {
            e.preventDefault();
            openLinkModal(a);
        }
    });

    if (mediaButton) {
        const mediaInput = editor.querySelector('input[type="hidden"]');
        mediaButton.addEventListener('click', () => openMediaPicker(mediaInput.id));
        mediaInput.addEventListener('change', () => {
            if (!mediaInput.value) return;
            const source = new URL(mediaInput.value, editor.dataset.mediaBase).href;
            if (safeEditorUrl(source, false)) command('insertImage', source);
            mediaInput.value = '';
        });
    }

    const fullscreen = editor.querySelector('[data-rich-fullscreen]');
    const toggleScreen = () => {
        const active = editor.classList.toggle('rich-editor-fullscreen');
        fullscreen.setAttribute('aria-pressed', String(active));
        const label = active ? 'Exit full screen' : 'Full screen';
        fullscreen.title = label;
        fullscreen.setAttribute('aria-label', label);
        fullscreen.querySelector('[data-fullscreen-enter]').hidden = active;
        fullscreen.querySelector('[data-fullscreen-exit]').hidden = !active;
    };
    fullscreen.addEventListener('click', toggleScreen);
    editor.addEventListener('keydown', event => {
        if (event.key === 'Escape' && editor.classList.contains('rich-editor-fullscreen')) toggleScreen();
    });
});
document.querySelectorAll('.cms-editor-layout').forEach(layout => {
    const form = layout.closest('form');
    let openingTab = false;
    form.addEventListener('invalid', event => {
        if (openingTab) return;
        openingTab = true;
        queueMicrotask(() => { openingTab = false; });
        const pane = event.target.closest('.tab-pane');
        if (!pane || pane.classList.contains('active')) return;
        const tab = layout.querySelector('[data-bs-target="#' + pane.id + '"]');
        if (!tab) return;
        const focusField = () => event.target.focus();
        tab.addEventListener('shown.bs.tab', focusField, { once: true });
        bootstrap.Tab.getOrCreateInstance(tab).show();
    }, true);
});

document.querySelectorAll('[data-editor-sidebar], [data-editor-main]').forEach(sidebar => {
    const panels = [...sidebar.querySelectorAll(':scope > [data-editor-panel]')];
    const isMain = sidebar.hasAttribute('data-editor-main');
    const key = (isMain ? 'sayo.editor.main.' : 'sayo.editor.sidebar.') + (isMain ? sidebar.dataset.editorMain : sidebar.dataset.editorSidebar);
    const movablePanels = panels.filter(panel => !panel.hasAttribute('data-editor-locked'));
    if (movablePanels.length < 1 || (panels.length < 2 && !isMain)) return;

    try {
        const savedOrder = JSON.parse(localStorage.getItem(key) || '[]');
        const lockedTop = panels.filter(panel => panel.getAttribute('data-editor-locked') === 'top');
        const ordered = savedOrder.map(id => movablePanels.find(panel => panel.dataset.editorPanel === id)).filter(Boolean);
        lockedTop
            .concat(ordered)
            .concat(movablePanels.filter(panel => !ordered.includes(panel)))
            .forEach(panel => sidebar.append(panel));
    } catch {
        // The default panel order is used when storage is unavailable.
    }

    function saveOrder() {
        try {
            const container = sidebar.querySelector(':scope > .inner-wrapper-sticky') || sidebar;
            localStorage.setItem(key, JSON.stringify([...container.children].map(panel => panel.dataset.editorPanel).filter(Boolean)));
        } catch {
            // Ordering still works for this page when storage is unavailable.
        }
    }

    panels.forEach(panel => {
        if (panel.hasAttribute('data-editor-locked')) return;
        const header = panel.querySelector('.apex-card-header');
        if (!header) return;
        header.classList.add('editor-panel-handle', 'd-flex', 'align-items-center', 'justify-content-between', 'gap-2');
        header.tabIndex = 0;
        header.setAttribute('aria-label', header.textContent.trim().replace(/\s+/g, ' ') + '. Click to collapse or drag to reorder.');
        header.setAttribute('aria-keyshortcuts', 'Alt+ArrowUp Alt+ArrowDown');

        // Add Up/Down reorder buttons + collapse indicator in the top-right of each panel header
        if (!header.querySelector('.editor-panel-controls')) {
            const controls = document.createElement('div');
            controls.className = 'editor-panel-controls d-inline-flex align-items-center gap-2 ms-auto';
            controls.innerHTML = `
                <button type="button" class="btn btn-sm btn-link text-secondary p-0 editor-panel-btn editor-panel-move-up" title="Move panel up" aria-label="Move panel up">
                    <i class="fa-solid fa-chevron-up" style="font-size: 0.78rem;"></i>
                </button>
                <button type="button" class="btn btn-sm btn-link text-secondary p-0 editor-panel-btn editor-panel-move-down" title="Move panel down" aria-label="Move panel down">
                    <i class="fa-solid fa-chevron-down" style="font-size: 0.78rem;"></i>
                </button>
                <button type="button" class="btn btn-sm btn-link text-secondary p-0 editor-panel-btn editor-panel-collapse" title="Toggle panel" aria-label="Toggle panel" aria-expanded="true">
                    <i class="fa-solid fa-caret-up" style="font-size: 0.85rem;"></i>
                </button>
            `;
            header.appendChild(controls);
            const editLink = header.querySelector('.acf-group-edit-link');
            if (editLink) {
                editLink.classList.remove('ms-auto');
                controls.appendChild(editLink);
            }

            controls.querySelector('.editor-panel-collapse').addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                const collapsed = panel.classList.toggle('is-panel-collapsed');
                const btn = controls.querySelector('.editor-panel-collapse');
                const icon = btn?.querySelector('i');
                if (btn) btn.setAttribute('aria-expanded', String(!collapsed));
                if (icon) {
                    icon.classList.toggle('fa-caret-up', !collapsed);
                    icon.classList.toggle('fa-caret-down', collapsed);
                }
            });

            controls.querySelector('.editor-panel-move-up').addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                const prev = panel.previousElementSibling;
                if (prev && !prev.hasAttribute('data-editor-locked')) {
                    prev.before(panel);
                    saveOrder();
                }
            });

            controls.querySelector('.editor-panel-move-down').addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                const next = panel.nextElementSibling;
                if (next && !next.hasAttribute('data-editor-locked')) {
                    next.after(panel);
                    saveOrder();
                }
            });
        }

        const bodyEl = [...panel.children].find(el => el !== header);
        if (bodyEl) {
            bodyEl.classList.add('editor-panel-body');
        }

        let pointer = null;
        let startY = 0;
        let dragging = false;
        let dropTarget = null;
        let dropAfter = false;

        function clearDropMarker() {
            dropTarget?.removeAttribute('data-editor-drop');
            dropTarget = null;
        }

        header.addEventListener('pointerdown', event => {
            if (event.button !== 0 || event.target.closest('button, a, input, select')) return;
            pointer = event.pointerId;
            startY = event.clientY;
            header.setPointerCapture(pointer);
        });

        header.addEventListener('pointermove', event => {
            if (pointer !== event.pointerId) return;
            const distance = event.clientY - startY;
            if (!dragging && Math.abs(distance) < 6) return;
            dragging = true;
            panel.classList.add('editor-panel-dragging');
            clearDropMarker();

            const siblings = [...sidebar.children];
            const index = siblings.indexOf(panel);
            dropAfter = distance > 0;
            dropTarget = dropAfter
                ? siblings.slice(index + 1).filter(item => !item.hasAttribute('data-editor-locked') && event.clientY >= item.getBoundingClientRect().top).at(-1)
                : siblings.slice(0, index).find(item => !item.hasAttribute('data-editor-locked') && event.clientY <= item.getBoundingClientRect().bottom);
            if (dropTarget) dropTarget.dataset.editorDrop = dropAfter ? 'after' : 'before';
        });

        function stop(event) {
            if (pointer !== event.pointerId) return;
            pointer = null;
            const target = dropTarget;
            const wasDragging = dragging;
            clearDropMarker();
            panel.classList.remove('editor-panel-dragging');
            dragging = false;

            if (event.type === 'pointerup' && !wasDragging && !event.target.closest('button, a, input, select')) {
                panel.classList.toggle('is-panel-collapsed');
                return;
            }

            if (event.type !== 'pointerup' || !target) return;
            if (dropAfter) target.after(panel);
            else target.before(panel);
            saveOrder();
        }

        header.addEventListener('pointerup', stop);
        header.addEventListener('pointercancel', stop);
        header.addEventListener('lostpointercapture', stop);
        header.addEventListener('keydown', event => {
            if (!event.altKey || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
            event.preventDefault();
            const sibling = event.key === 'ArrowUp' ? panel.previousElementSibling : panel.nextElementSibling;
            if (!sibling || sibling.hasAttribute('data-editor-locked')) return;
            if (event.key === 'ArrowUp') sibling.before(panel);
            else sibling.after(panel);
            header.focus();
            saveOrder();
        });
    });
});

(function () {
    const modalEl = document.getElementById('richEditorLinkModal');
    if (!modalEl) return;
    if (modalEl.parentElement !== document.body) {
        document.body.appendChild(modalEl);
    }

    const urlInput = document.getElementById('richEditorLinkUrl');
    const newTabCb = document.getElementById('richEditorLinkNewTab');
    const searchInput = document.getElementById('richEditorLinkSearch');
    const listEl = document.getElementById('richEditorLinkList');
    const applyBtn = document.getElementById('richEditorLinkApply');
    const removeBtn = document.getElementById('richEditorLinkRemove');
    const suggestionsUrl = modalEl.dataset.suggestionsUrl;
    let activeCallbacks = null;
    let searchTimer = null;

    async function loadSuggestions(query = '') {
        if (!suggestionsUrl || !listEl) return;
        listEl.innerHTML = '<div class="p-3 text-center text-muted small">Loading...</div>';
        try {
            const res = await fetch(suggestionsUrl + '?q=' + encodeURIComponent(query), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const items = res.ok ? await res.json() : [];
            listEl.replaceChildren();
            if (!items.length) {
                listEl.innerHTML = '<div class="p-3 text-center text-muted small">No matching pages or posts found.</div>';
                return;
            }
            items.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2 py-2 px-3';
                const left = document.createElement('div');
                left.className = 'text-truncate flex-grow-1';
                left.style.minWidth = '0';
                const title = document.createElement('div');
                title.className = 'small fw-semibold text-truncate';
                title.textContent = item.title;
                const urlText = document.createElement('div');
                urlText.className = 'text-muted text-truncate';
                urlText.style.fontSize = '0.72rem';
                urlText.textContent = item.url;
                left.append(title, urlText);

                const badge = document.createElement('span');
                badge.className = 'badge bg-light text-secondary border flex-shrink-0';
                badge.style.fontSize = '0.68rem';
                badge.textContent = item.type;

                btn.append(left, badge);
                btn.addEventListener('click', () => {
                    urlInput.value = item.url;
                    urlInput.setCustomValidity('');
                });
                listEl.appendChild(btn);
            });
        } catch {
            listEl.innerHTML = '<div class="p-3 text-center text-danger small">Could not load suggestions.</div>';
        }
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadSuggestions(searchInput.value.trim()), 200);
    });

    applyBtn?.addEventListener('click', () => {
        const url = urlInput.value.trim();
        if (!safeEditorUrl(url)) {
            urlInput.setCustomValidity('Enter an HTTP(S) URL, site path, email, phone or page anchor.');
            urlInput.reportValidity();
            urlInput.setCustomValidity('');
            return;
        }
        const newTab = Boolean(newTabCb?.checked);
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        activeCallbacks?.onApply(url, newTab);
    });

    removeBtn?.addEventListener('click', () => {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        activeCallbacks?.onRemove();
    });

    window.__openRichLinkModal = function (opts) {
        activeCallbacks = opts;
        const anchor = opts?.anchor || null;
        urlInput.value = anchor ? (anchor.getAttribute('href') || '') : '';
        urlInput.setCustomValidity('');
        if (newTabCb) {
            newTabCb.checked = anchor ? anchor.getAttribute('target') === '_blank' : false;
        }
        if (removeBtn) {
            removeBtn.classList.toggle('d-none', !anchor);
        }
        if (searchInput) searchInput.value = '';
        loadSuggestions('');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        setTimeout(() => urlInput.focus(), 180);
    };
})();
