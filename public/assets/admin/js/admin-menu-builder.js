const menuTree = document.getElementById('menuItemsTree');

window.menuToggleSelectAll = function(master, panelId) {
    const panel = document.getElementById(panelId);
    if (!panel) return;
    const activePane = panel.querySelector('.tab-pane.active') || panel;
    activePane.querySelectorAll('.menu-item-chk').forEach(cb => {
        const row = cb.closest('.menu-search-choice');
        if (!row || row.style.display !== 'none') {
            cb.checked = master.checked;
        }
    });
};

window.menuFilterChoices = function(input) {
    const q = input.value.toLowerCase().trim();
    const list = input.parentElement.querySelector('.menu-search-list');
    if (!list) return;
    list.querySelectorAll('.menu-search-choice').forEach(choice => {
        choice.style.display = choice.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
};

try {
    const savedPanels = JSON.parse(localStorage.getItem('menu_screen_options') || '{}');
    document.querySelectorAll('[data-menu-panel]').forEach(input => {
        const key = input.dataset.menuPanel;
        if (Object.prototype.hasOwnProperty.call(savedPanels, key)) {
            input.checked = Boolean(savedPanels[key]);
        }
        const target = document.getElementById(key);
        if (target) target.hidden = !input.checked;
        input.addEventListener('change', () => {
            if (target) target.hidden = !input.checked;
            try {
                const current = JSON.parse(localStorage.getItem('menu_screen_options') || '{}');
                current[key] = input.checked;
                localStorage.setItem('menu_screen_options', JSON.stringify(current));
            } catch (e) {}
        });
    });
} catch (e) {}

if (menuTree) {
    const form = document.getElementById('saveMenuForm');
    const items = () => [...menuTree.querySelectorAll('.menu-builder-item')];
    const parentOf = item => item.parentElement.closest('.menu-builder-item');
    const childList = item => item.querySelector(':scope > .menu-builder-list');
    const inputFor = item => item.querySelector(':scope > .menu-item-fields .menu-label-input');
    const classFor = item => item.querySelector(':scope > .menu-item-fields .menu-class-input');
    let dragging = null;
    let startX = 0;
    let dropTarget = null;
    let nextTempId = -1;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function createStagedItemElement(data) {
        const tempId = nextTempId--;
        const typeLabel = (data.type || 'custom').charAt(0).toUpperCase() + (data.type || 'custom').slice(1);
        const li = document.createElement('li');
        li.className = 'menu-builder-item';
        li.dataset.id = String(tempId);
        li.dataset.new = '1';
        li.dataset.url = data.url || '#';
        li.dataset.type = data.type || 'custom';
        if (data.model_type) li.dataset.modelType = data.model_type;
        if (data.model_id !== null && data.model_id !== undefined) li.dataset.modelId = String(data.model_id);

        const safeTitle = escapeHtml(data.title);
        const safeUrl = escapeHtml(data.url);

        li.innerHTML = `
            <div class="menu-builder-row">
                <span class="menu-drag-handle" draggable="true" title="Drag to move" aria-hidden="true">&#8942;&#8942;</span>
                <button type="button" class="menu-item-toggle" aria-expanded="false" aria-controls="menu-item-${tempId}">
                    <span class="menu-item-title">${safeTitle}</span>
                    <small class="menu-sub-item text-muted" hidden>Submenu item</small>
                    <span class="menu-item-type">${escapeHtml(typeLabel)}</span>
                    <span class="menu-item-arrow" aria-hidden="true"></span>
                </button>
            </div>
            <div class="menu-item-fields" id="menu-item-${tempId}" hidden>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="menu-label-${tempId}">Navigation label</label>
                    <input class="form-control menu-label-input" id="menu-label-${tempId}"
                           value="${safeTitle}" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="menu-class-${tempId}">CSS Classes (optional)</label>
                    <input class="form-control menu-class-input" id="menu-class-${tempId}"
                           value="" maxlength="255" placeholder="e.g. nav-highlight badge-pill">
                </div>
                <div class="row g-2 mb-3">
                    <label class="col-sm-6">
                        <span class="form-label fw-semibold d-block">Menu parent</span>
                        <select class="form-select menu-parent-select" aria-label="Menu parent for ${safeTitle}"></select>
                    </label>
                    <label class="col-sm-6">
                        <span class="form-label fw-semibold d-block">Menu order</span>
                        <select class="form-select menu-order-select" aria-label="Menu order for ${safeTitle}"></select>
                    </label>
                </div>
                <div class="small text-muted text-break mb-3">Destination: ${safeUrl}</div>
                <button type="button" class="btn btn-sm btn-outline-danger menu-remove-item">Remove</button>
            </div>
            <ul class="menu-builder-list"></ul>
        `;
        return li;
    }

    document.querySelectorAll('.menu-add-item-form').forEach(addForm => {
        addForm.addEventListener('submit', async event => {
            event.preventDefault();
            const submitBtn = addForm.querySelector('button[type="submit"]');
            const typeInput = addForm.querySelector('input[name="type"]');
            if (typeInput && typeInput.value !== 'custom') {
                const checked = addForm.querySelectorAll('.menu-item-chk:checked');
                if (checked.length === 0) return;
            }

            const formData = new FormData(addForm);
            formData.append('preview_only', '1');

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await fetch(addForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });
                if (!response.ok) return;
                const payload = await response.json();
                const added = Array.isArray(payload.items) ? payload.items : [];
                if (added.length > 0) {
                    const emptyMsg = document.getElementById('menuEmptyMsg');
                    if (emptyMsg) emptyMsg.remove();
                    added.forEach(itemData => {
                        menuTree.append(createStagedItemElement(itemData));
                    });
                    addForm.querySelectorAll('.menu-item-chk').forEach(cb => { cb.checked = false; });
                    addForm.querySelectorAll('input[type="checkbox"]').forEach(cb => { cb.checked = false; });
                    if (typeInput && typeInput.value === 'custom') {
                        addForm.querySelectorAll('input[type="text"]').forEach(inp => { inp.value = ''; });
                    }
                    moved();
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    function syncControls() {
        const all = items();
        all.forEach(item => {
            const parent = parentOf(item);
            const siblings = [...item.parentElement.children];
            const parentSelect = item.querySelector(':scope > .menu-item-fields .menu-parent-select');
            const orderSelect = item.querySelector(':scope > .menu-item-fields .menu-order-select');
            parentSelect.replaceChildren(new Option('No parent', ''));
            all.filter(candidate => !item.contains(candidate)).forEach(candidate => {
                parentSelect.add(new Option(inputFor(candidate).value, candidate.dataset.id));
            });
            parentSelect.value = parent?.dataset.id ?? '';
            orderSelect.replaceChildren(...siblings.map((sibling, index) =>
                new Option((index + 1) + ' of ' + siblings.length, index, false, sibling === item)
            ));
            item.querySelector(':scope > .menu-builder-row .menu-sub-item').hidden = !parent;
        });
    }

    function moved() {
        syncControls();
        form.elements.namedItem('name').dispatchEvent(new Event('change', { bubbles: true }));
    }

    menuTree.addEventListener('click', event => {
        const toggle = event.target.closest('.menu-item-toggle');
        if (toggle) {
            const fields = document.getElementById(toggle.getAttribute('aria-controls'));
            fields.hidden = !fields.hidden;
            toggle.setAttribute('aria-expanded', String(!fields.hidden));
        }

        const remove = event.target.closest('.menu-remove-item');
        if (remove) {
            const item = remove.closest('.menu-builder-item');
            if (item && item.dataset.new === '1') {
                showCustomConfirm('Remove menu item?', 'Any submenu items will move up one level.',
                    () => {
                        const parentList = item.parentElement;
                        const children = [...childList(item).children];
                        children.forEach(child => parentList.insertBefore(child, item));
                        item.remove();
                        moved();
                    }, { confirmText: 'Remove' });
            } else {
                showCustomConfirm('Remove menu item?', 'Any submenu items will move up one level.',
                    () => document.getElementById(remove.dataset.removeForm).submit(), { confirmText: 'Remove' });
            }
        }
    });

    menuTree.addEventListener('input', event => {
        if (!event.target.matches('.menu-label-input')) return;
        const item = event.target.closest('.menu-builder-item');
        item.querySelector(':scope > .menu-builder-row .menu-item-title').textContent = event.target.value;
    });

    menuTree.addEventListener('change', event => {
        const control = event.target;
        const item = control.closest('.menu-builder-item');
        if (control.matches('.menu-parent-select')) {
            const parent = items().find(candidate => candidate.dataset.id === control.value);
            (parent ? childList(parent) : menuTree).append(item);
            moved();
        } else if (control.matches('.menu-order-select')) {
            const siblings = [...item.parentElement.children].filter(sibling => sibling !== item);
            item.parentElement.insertBefore(item, siblings[Number(control.value)] ?? null);
            moved();
        } else if (control.matches('.menu-label-input')) {
            syncControls();
        }
    });

    function clearDropTarget() {
        dropTarget?.row.removeAttribute('data-drop-position');
        dropTarget = null;
    }

    menuTree.addEventListener('dragstart', event => {
        const handle = event.target.closest('.menu-drag-handle');
        if (!handle) return;
        dragging = handle.closest('.menu-builder-item');
        startX = event.clientX;
        event.dataTransfer.setData('text/plain', dragging.dataset.id);
        event.dataTransfer.effectAllowed = 'move';
    });

    menuTree.addEventListener('dragover', event => {
        clearDropTarget();
        if (!dragging) return;

        let row = event.target.closest('.menu-builder-row');
        const distance = event.clientX - startX;

        // If cursor is in the left indentation margin while swiping left, resolve to dragging's row (for outdent) or nearest vertical row
        if (!row) {
            if (distance <= -20 && parentOf(dragging)) {
                row = dragging.querySelector(':scope > .menu-builder-row');
            } else {
                const allRows = [...menuTree.querySelectorAll('.menu-builder-row')];
                row = allRows.find(r => {
                    const b = r.getBoundingClientRect();
                    return event.clientY >= b.top - 6 && event.clientY <= b.bottom + 6;
                }) || dragging.querySelector(':scope > .menu-builder-row');
            }
        }
        if (!row) return;

        const target = row.closest('.menu-builder-item');
        const prevSibling = dragging.previousElementSibling;
        const indentSelf = target === dragging && distance >= 24 && prevSibling && prevSibling.classList.contains('menu-builder-item');
        const outdentSelf = distance <= -20 && parentOf(dragging) && (target === dragging || dragging.contains(target) || event.clientX < row.getBoundingClientRect().left + 12);
        if (dragging.contains(target) && !indentSelf && !outdentSelf) return;

        event.preventDefault();
        const bounds = row.getBoundingClientRect();
        let position;
        let effectiveTarget = target;
        if (indentSelf) {
            position = 'indent';
        } else if (outdentSelf) {
            position = 'out';
            effectiveTarget = dragging;
        } else if (distance <= -20 && parentOf(target)) {
            position = 'out';
        } else if (distance >= 24 || (target !== dragging && event.clientX - bounds.left >= 60)) {
            position = 'inside';
        } else {
            position = event.clientY < bounds.top + bounds.height / 2 ? 'before' : 'after';
        }
        row.dataset.dropPosition = position;
        dropTarget = { row, target: effectiveTarget, position };
    });

    menuTree.addEventListener('drop', event => {
        if (!dragging || !dropTarget) return;
        event.preventDefault();
        const { target, position } = dropTarget;
        if (position === 'indent' && dragging.previousElementSibling) {
            childList(dragging.previousElementSibling).append(dragging);
        } else if (position === 'inside') {
            childList(target).append(dragging);
        } else if (position === 'out' && parentOf(target)) {
            parentOf(target).after(dragging);
        } else if (position === 'before') {
            target.before(dragging);
        } else if (position === 'after') {
            target.after(dragging);
        }
        clearDropTarget();
        dragging = null;
        moved();
    });

    menuTree.addEventListener('dragend', () => {
        clearDropTarget();
        dragging = null;
    });

    form.addEventListener('submit', () => {
        document.getElementById('menuStructureInput').value = JSON.stringify(items().map(item => {
            const entry = {
                id: Number(item.dataset.id),
                parent_id: parentOf(item) ? Number(parentOf(item).dataset.id) : null,
                title: inputFor(item).value.trim(),
                css_class: classFor(item)?.value.trim() || null,
            };
            if (item.dataset.new === '1') {
                entry.url = item.dataset.url || '#';
                entry.type = item.dataset.type || 'custom';
                entry.model_type = item.dataset.modelType || null;
                entry.model_id = item.dataset.modelId ? Number(item.dataset.modelId) : null;
            }
            return entry;
        }));
    });

    // Expose a hidden label before native validation tries to focus it.
    form.addEventListener('invalid', event => {
        const fields = event.target.closest('.menu-item-fields');
        if (!fields) return;
        fields.hidden = false;
        fields.previousElementSibling.querySelector('.menu-item-toggle').setAttribute('aria-expanded', 'true');
    }, true);

    syncControls();
}
