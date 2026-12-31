function safeEditorUrl(value, link = true) {
    if (/[\x00-\x20\\]/.test(value)) return false;
    return /^https?:\/\/[^/]+/i.test(value) || /^\/(?!\/)/.test(value)
        || (link && /^(?:#|mailto:|tel:)/i.test(value));
}

function cleanEditorHtml(html) {
    const body = new DOMParser().parseFromString(html || '', 'text/html').body;
    const allowed = new Set('p div br h1 h2 h3 h4 h5 h6 b strong i em u s blockquote ul ol li a img hr pre code table thead tbody tr th td'.split(' '));
    body.querySelectorAll('script,style,iframe,object,svg,math,template,meta,link').forEach(node => node.remove());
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

    // Unwrap inline formatting tags that wrap block elements so block tags always stay outer (e.g. <h2><strong>...</strong></h2>)
    const blockSelector = 'p, div, h1, h2, h3, h4, h5, h6, ul, ol, li, blockquote, table, pre';
    const inlineWrapTags = new Set(['b', 'strong', 'i', 'em', 'u', 's']);
    body.querySelectorAll('b, strong, i, em, u, s').forEach(inlineNode => {
        if (!inlineNode.querySelector(blockSelector)) return;
        const tagName = inlineNode.localName;
        const fragment = document.createDocumentFragment();
        [...inlineNode.childNodes].forEach(child => {
            if (child.nodeType === 1 && child.matches(blockSelector)) {
                const wrapper = document.createElement(tagName);
                while (child.firstChild) wrapper.appendChild(child.firstChild);
                child.appendChild(wrapper);
                fragment.appendChild(child);
            } else if (child.nodeType === 3 && child.textContent.trim() === '') {
                fragment.appendChild(child);
            } else if (inlineWrapTags.has(child.localName)) {
                fragment.appendChild(child);
            } else {
                const wrapper = document.createElement(tagName);
                wrapper.appendChild(child);
                fragment.appendChild(wrapper);
            }
        });
        inlineNode.replaceWith(fragment);
    });

    // Convert <div> blocks (without nested block children) to <p> like WordPress Classic Editor
    body.querySelectorAll('div').forEach(div => {
        if (div.querySelector('p, div, h1, h2, h3, h4, h5, h6, ul, ol, blockquote, table, pre')) {
            div.replaceWith(...div.childNodes);
        } else {
            const p = document.createElement('p');
            while (div.firstChild) p.appendChild(div.firstChild);
            div.replaceWith(p);
        }
    });

    // Normalize top-level loose text / <br><br> into proper <p> blocks while keeping single <br>
    const blockTags = new Set(['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'pre', 'table', 'hr']);
    const out = document.createElement('div');
    let currentP = null;
    const flushP = () => {
        if (!currentP) return;
        while (currentP.firstChild && currentP.firstChild.nodeName === 'BR') currentP.firstChild.remove();
        while (currentP.lastChild && currentP.lastChild.nodeName === 'BR') currentP.lastChild.remove();
        if (currentP.textContent.trim() !== '' || currentP.querySelector('img')) {
            out.appendChild(currentP);
        }
        currentP = null;
    };

    const nodes = [...body.childNodes];
    for (let i = 0; i < nodes.length; i++) {
        const n = nodes[i];
        if (n.nodeType === 1 && blockTags.has(n.localName)) {
            flushP();
            // Remove stray leading/trailing <br> inside blocks
            while (n.firstChild && n.firstChild.nodeName === 'BR') n.firstChild.remove();
            while (n.lastChild && n.lastChild.nodeName === 'BR') n.lastChild.remove();
            if (n.localName === 'hr' || n.textContent.trim() !== '' || n.querySelector('img, hr')) {
                out.appendChild(n);
            }
            continue;
        }
        if (n.nodeType === 1 && n.localName === 'br') {
            // Double <br> -> paragraph break
            let next = nodes[i + 1];
            while (next && next.nodeType === 3 && next.textContent.trim() === '') {
                i++;
                next = nodes[i + 1];
            }
            if (next && next.nodeType === 1 && next.localName === 'br') {
                flushP();
                i++;
                continue;
            }
            if (currentP) currentP.appendChild(n);
            continue;
        }
        if (n.nodeType === 3 && n.textContent.trim() === '' && !currentP) {
            continue;
        }
        if (!currentP) currentP = document.createElement('p');
        currentP.appendChild(n);
    }
    flushP();

    return out.innerHTML;
}

function formatEditorCode(html) {
    let out = cleanEditorHtml(html);
    out = out
        .replace(/<\/(p|h[1-6]|blockquote|pre|table)>\s*/gi, '</$1>\n\n')
        .replace(/<(ul|ol)([^>]*)>\s*/gi, '<$1$2>\n')
        .replace(/\s*<\/(ul|ol)>\s*/gi, '\n</$1>\n\n')
        .replace(/<li([^>]*)>/gi, '  <li$1>')
        .replace(/<\/li>\s*/gi, '</li>\n')
        .replace(/<hr\s*\/?>\s*/gi, '<hr>\n\n')
        .replace(/<br\s*\/?>\s*/gi, '<br>\n')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
    return out;
}

function wpAutop(text) {
    const raw = String(text || '').replace(/\r\n?/g, '\n').trim();
    if (!raw) return '';
    if (/<(?:p|h[1-6]|ul|ol|blockquote|pre|table)\b/i.test(raw)) {
        return raw;
    }
    return raw
        .split(/\n{2,}/)
        .map(block => '<p>' + block.trim().replace(/\n/g, '<br>') + '</p>')
        .join('\n');
}

window.initClassicEditors = function (root = document) {
root.querySelectorAll('.classic-editor').forEach(editor => {
    if (editor.dataset.classicInit === '1') return;
    editor.dataset.classicInit = '1';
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
        const hasContent = visual.textContent.trim() || visual.querySelector('img, hr');
        textarea.value = hasContent ? formatEditorCode(visual.innerHTML) : '';
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function setMode(next, focus = true) {
        if (next !== mode) {
            if (next === 'code') {
                syncVisual();
            } else {
                const rawCode = textarea.value;
                const htmlForVisual = /<(?:p|h[1-6]|ul|ol|blockquote|pre|table)\b/i.test(rawCode)
                    ? cleanEditorHtml(rawCode)
                    : cleanEditorHtml(wpAutop(rawCode));
                visual.innerHTML = htmlForVisual;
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
        if (document.activeElement !== visual) {
            visual.focus();
        }
        const selection = window.getSelection();
        if (selection && selection.rangeCount && visual.contains(selection.anchorNode)) {
            return;
        }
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

    function toggleBoldInHeading() {
        const selection = window.getSelection();
        if (!selection || !selection.rangeCount) return false;
        const selRange = selection.getRangeAt(0);
        if (!visual.contains(selRange.commonAncestorContainer)) return false;

        const startEl = selRange.startContainer.nodeType === 1 ? selRange.startContainer : selRange.startContainer.parentElement;
        const heading = startEl?.closest('h1, h2, h3, h4, h5, h6');
        if (!heading || !visual.contains(heading)) return false;

        const endEl = selRange.endContainer.nodeType === 1 ? selRange.endContainer : selRange.endContainer.parentElement;
        if (endEl?.closest('h1, h2, h3, h4, h5, h6') !== heading) return false;

        const existingBold = startEl.closest('strong, b');
        if (existingBold && heading.contains(existingBold)) {
            const nodes = [...existingBold.childNodes];
            existingBold.replaceWith(...nodes);
            if (nodes.length) {
                const newRange = document.createRange();
                newRange.setStartBefore(nodes[0]);
                newRange.setEndAfter(nodes[nodes.length - 1]);
                selection.removeAllRanges();
                selection.addRange(newRange);
                range = newRange.cloneRange();
            }
            return true;
        }

        if (selRange.collapsed) {
            const strong = document.createElement('strong');
            while (heading.firstChild) strong.appendChild(heading.firstChild);
            heading.appendChild(strong);
            const newRange = document.createRange();
            newRange.selectNodeContents(strong);
            selection.removeAllRanges();
            selection.addRange(newRange);
            range = newRange.cloneRange();
            return true;
        }

        const strong = document.createElement('strong');
        const fragment = selRange.extractContents();
        fragment.querySelectorAll('strong, b').forEach(el => el.replaceWith(...el.childNodes));
        strong.appendChild(fragment);
        selRange.insertNode(strong);

        const newRange = document.createRange();
        newRange.selectNodeContents(strong);
        selection.removeAllRanges();
        selection.addRange(newRange);
        range = newRange.cloneRange();
        return true;
    }

    function command(name, value = null) {
        restoreSelection();
        if (name === 'bold' && toggleBoldInHeading()) {
            syncVisual();
            syncBlockFormat();
            return;
        }
        document.execCommand(name, false, value);
        syncVisual();
        syncBlockFormat();
    }

    toolbar.hidden = false;
    status.hidden = false;
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch {}
    // Initialize Visual view cleanly with normalized <p> blocks
    if (textarea.value.trim() !== '') {
        visual.innerHTML = cleanEditorHtml(wpAutop(textarea.value));
        syncVisual();
    }
    setMode('visual', false);
    const parentForm = editor.closest('form');
    if (parentForm) {
        parentForm.addEventListener('submit', () => {
            if (mode === 'visual') {
                syncVisual();
            }
        });
    }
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

    visual.addEventListener('keydown', event => {
        const mod = event.ctrlKey || event.metaKey;
        if (!mod || event.altKey) return;

        const key = event.key.toLowerCase();
        if (key === 'b' && !event.shiftKey) {
            event.preventDefault();
            command('bold');
        } else if (key === 'i' && !event.shiftKey) {
            event.preventDefault();
            command('italic');
        } else if (key === 'u' && !event.shiftKey) {
            event.preventDefault();
            command('underline');
        } else if (key === 'k' && !event.shiftKey) {
            event.preventDefault();
            event.stopPropagation();
            editor.querySelector('[data-rich-link]')?.click();
        } else if (event.shiftKey && key === '7') {
            event.preventDefault();
            command('insertOrderedList');
        } else if (event.shiftKey && key === '8') {
            event.preventDefault();
            command('insertUnorderedList');
        } else if (event.shiftKey && key === 'x') {
            event.preventDefault();
            command('removeFormat');
        }
    });

    visual.addEventListener('input', syncVisual);
    visual.addEventListener('paste', event => {
        event.preventDefault();
        const htmlData = event.clipboardData?.getData('text/html') || '';
        const textData = event.clipboardData?.getData('text/plain') || '';
        if (htmlData.trim()) {
            const cleaned = cleanEditorHtml(htmlData);
            if (cleaned.trim()) {
                command('insertHTML', cleaned);
                return;
            }
        }
        if (textData) {
            const hasMultiLine = /\r?\n/.test(textData);
            if (hasMultiLine) {
                command('insertHTML', wpAutop(textData));
            } else {
                command('insertText', textData);
            }
        }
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
        document.body.classList.toggle('has-rich-editor-fullscreen', active);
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
};
window.initClassicEditors(document);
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

window.initEditorPanels = function (sidebar) {
    if (!sidebar) return;
    const panels = [...sidebar.querySelectorAll(':scope > [data-editor-panel]')];
    const isMain = sidebar.hasAttribute('data-editor-main');
    const scope = isMain ? sidebar.dataset.editorMain : sidebar.dataset.editorSidebar;
    const userId = document.querySelector('meta[name="admin-user-id"]')?.content || '0';
    const key = (isMain ? 'sayo.editor.main.' : 'sayo.editor.sidebar.') + scope + '.u' + userId;
    const collapseKey = 'sayo.editor.collapsed.' + (isMain ? 'main.' : 'sidebar.') + scope + '.u' + userId;
    const movablePanels = panels.filter(panel => !panel.hasAttribute('data-editor-locked'));
    if (panels.length < 1) return;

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

    function saveCollapsed() {
        try {
            const collapsedIds = panels
                .filter(p => p.classList.contains('is-panel-collapsed'))
                .map(p => p.dataset.editorPanel)
                .filter(Boolean);
            localStorage.setItem(collapseKey, JSON.stringify(collapsedIds));
        } catch {
            // Collapse state still works for this page when storage is unavailable.
        }
    }

    function applyCollapseState(panel, collapsed) {
        panel.classList.toggle('is-panel-collapsed', collapsed);
        const btn = panel.querySelector('.editor-panel-collapse');
        const icon = btn?.querySelector('i');
        if (btn) btn.setAttribute('aria-expanded', String(!collapsed));
        if (icon) {
            icon.classList.toggle('fa-caret-up', !collapsed);
            icon.classList.toggle('fa-caret-down', collapsed);
        }
    }

    let savedCollapsedIds = [];
    try {
        savedCollapsedIds = JSON.parse(localStorage.getItem(collapseKey) || '[]');
    } catch {
        savedCollapsedIds = [];
    }

    panels.forEach(panel => {
        if (panel.hasAttribute('data-editor-locked') || panel.dataset.panelInit === '1') return;
        panel.dataset.panelInit = '1';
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
                applyCollapseState(panel, !panel.classList.contains('is-panel-collapsed'));
                saveCollapsed();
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

        if (panel.dataset.editorPanel && savedCollapsedIds.includes(panel.dataset.editorPanel)) {
            applyCollapseState(panel, true);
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
                applyCollapseState(panel, !panel.classList.contains('is-panel-collapsed'));
                saveCollapsed();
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
};
document.querySelectorAll('[data-editor-sidebar], [data-editor-main]').forEach(window.initEditorPanels);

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
