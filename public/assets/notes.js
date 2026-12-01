'use strict';

const noteState = { search: '', filter: 'all', images: [], processing: false, version: 0, detailId: null };

function noteDate(date) {
    const label = formatDate(localDate(date), { day: 'numeric', month: 'short', year: 'numeric' });
    return `<time class="whitespace-nowrap" datetime="${escapeHtml(date)}">${escapeHtml(label)}</time>`;
}

function noteMetadata(note) {
    const tags = (note.tags || '').split(',').map(tag => tag.trim()).filter(Boolean);
    return `<div class="flex flex-wrap items-center gap-x-2 gap-y-1 break-words text-xs text-base-content/70">
        ${noteDate(note.date)}
        ${note.commerce ? `<span>Comercio: ${escapeHtml(note.commerce)}</span>` : ''}
        ${tags.length ? '<span>Etiquetas:</span>' : ''}
        ${tags.map(tag => `<span class="badge badge-ghost badge-xs h-auto whitespace-normal break-all">${escapeHtml(tag)}</span>`).join('')}
    </div>`;
}

function renderNotes() {
    const notes = state.data.notes || [];
    const documented = notes.filter(note => note.steps).length;
    const totals = { all: notes.length, documented, undocumented: notes.length - documented };
    const filters = $('#note-filters');
    filters.disabled = false;
    filters.querySelectorAll('[data-note-filter]').forEach(button => {
        const filter = button.dataset.noteFilter;
        const active = filter === noteState.filter;
        button.classList.toggle('btn-primary', active);
        button.setAttribute('aria-pressed', String(active));
        button.querySelector('.badge').textContent = totals[filter];
    });

    const search = normalize(noteState.search);
    const visible = notes.filter(note => {
        const solution = note.steps ? 'documented' : 'undocumented';
        return (noteState.filter === 'all' || noteState.filter === solution)
            && normalize(`${note.title} ${note.details} ${note.steps} ${note.tags} ${note.commerce || ''}`).includes(search);
    })
        .sort((a, b) => b.date.localeCompare(a.date) || a.title.localeCompare(b.title, 'es'));
    $('#note-count').textContent = `${visible.length} de ${notes.length} ${notes.length === 1 ? 'incidencia' : 'incidencias'}`;

    const list = $('#note-list');
    if (!visible.length) {
        let message = 'Todavía no hay incidencias. Usa «Nueva nota» para registrar la primera.';
        if (notes.length) message = search ? 'No hay incidencias que coincidan con esta búsqueda y este filtro.' : 'No hay incidencias en este filtro.';
        list.innerHTML = `<tr><td class="text-center text-sm text-base-content/70" colspan="4">${message}</td></tr>`;
        return;
    }

    list.innerHTML = visible.map(note => {
        const id = escapeHtml(note.id);
        const solution = note.steps
            ? '<span class="badge badge-sm badge-soft badge-success text-base-content">Con solución</span>'
            : '<span class="badge badge-sm badge-soft badge-warning text-base-content">Por documentar</span>';
        const date = noteDate(note.date);
        return `<tr class="cursor-pointer hover:bg-base-300 focus-within:bg-base-300" data-note-id="${id}">
            <th scope="row">
                <button class="block w-full cursor-pointer text-left font-semibold wrap-anywhere hover:underline" type="button" aria-haspopup="dialog" aria-controls="note-detail-dialog">${escapeHtml(note.title)}</button>
                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-normal text-base-content/70 sm:hidden">${solution} ${date}</div>
            </th>
            <td class="hidden sm:table-cell">${solution}</td>
            <td class="hidden text-xs text-base-content/70 sm:table-cell">${date}</td>
            <td class="text-right text-lg leading-none text-primary"><span aria-hidden="true">›</span></td>
        </tr>`;
    }).join('');
}

function renderNoteImages() {
    $('#note-image-previews').innerHTML = noteState.images.map((image, index) => `<div class="overflow-hidden rounded-box border border-base-300 bg-base-200"><button class="block w-full" type="button" data-preview-note-image="${index}" aria-label="Ampliar ${escapeHtml(image.name)}"><img class="h-32 w-full object-contain" src="${escapeHtml(image.data)}" alt="${escapeHtml(image.name)}"></button><div class="flex items-center gap-2 p-2"><span class="min-w-0 flex-1 truncate text-xs">${escapeHtml(image.name)}</span><button class="btn btn-ghost btn-xs text-error" type="button" data-remove-note-image="${index}" aria-label="Quitar ${escapeHtml(image.name)}">Quitar</button></div></div>`).join('');
}

function openNote(note = null) {
    if (!state.data || state.saving) return;
    const form = $('#note-form');
    form.reset();
    noteState.version++;
    noteState.processing = false;
    noteState.images = (note?.images || []).map(image => ({ ...image }));
    form.elements.id.value = note?.id || '';
    for (const name of ['title', 'commerce', 'details', 'steps', 'tags']) form.elements[name].value = note?.[name] || '';
    form.elements.date.value = note?.date || dateKey(new Date());
    form.elements.status.value = note?.status || 'pending';
    $('#note-dialog-title').textContent = note ? 'Editar nota' : 'Nueva nota';
    $('#note-error').textContent = '';
    $('#note-submit').disabled = false;
    $('#note-images').disabled = false;
    renderNoteImages();
    $('#note-dialog').showModal();
    form.elements.title.focus();
}

function showNoteImage(image) {
    $('#note-image-title').textContent = image.name;
    $('#note-full-image').src = image.data;
    $('#note-full-image').alt = image.name;
    $('#note-image-dialog').showModal();
}

function openNoteDetail(note) {
    noteState.detailId = note.id;
    $('#note-detail-title').textContent = note.title;
    $('#note-detail-content').innerHTML = `${noteMetadata(note)}
        <section class="mt-3 border-t border-base-300 pt-3">
            <h3 class="mb-1 font-semibold">Problema</h3>
            <p class="whitespace-pre-wrap break-words text-base-content/80">${escapeHtml(note.details)}</p>
        </section>
        <section class="mt-3">
            <h3 class="mb-1 font-semibold">Solución</h3>
            <p class="whitespace-pre-wrap break-words text-base-content/80">${escapeHtml(note.steps || 'Todavía no se han documentado los pasos de solución.')}</p>
        </section>
        ${note.images.length ? `<section class="mt-3">
            <h3 class="mb-2 font-semibold">Capturas</h3>
            <div class="grid gap-3 sm:grid-cols-2">${note.images.map((image, index) => `<button class="overflow-hidden rounded-box border border-base-300 bg-base-200 text-left" type="button" data-detail-note-image="${index}" aria-label="Ampliar ${escapeHtml(image.name)}"><img class="h-56 w-full object-contain" src="${escapeHtml(image.data)}" alt="${escapeHtml(image.name)}" loading="lazy"><span class="block truncate p-2 text-xs text-base-content/60">${escapeHtml(image.name)} · Ampliar</span></button>`).join('')}</div>
        </section>` : ''}`;
    $('#note-detail-dialog').showModal();
}

async function prepareNoteImage(file) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        throw new Error('Selecciona imágenes JPG, PNG o WebP de hasta 5 MB cada una.');
    }
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode();
        if (image.naturalWidth * image.naturalHeight > 40000000) throw new Error('La imagen es demasiado grande. Usa una captura de menor resolución.');
        const scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d');
        if (!context) throw new Error('No se pudo preparar la captura.');
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        let data;
        for (const quality of [0.85, 0.7, 0.5]) {
            data = canvas.toDataURL('image/jpeg', quality);
            if (data.length <= 1398127) break;
        }
        if (data.length > 1398127) throw new Error('La captura sigue siendo muy grande. Recórtala antes de adjuntarla.');
        return { name: `${(file.name || 'captura').replace(/\.[^.]*$/, '').slice(0, 110)}.jpg`, data };
    } finally {
        URL.revokeObjectURL(url);
    }
}

async function addNoteImages(files) {
    if (!files.length || state.saving || noteState.processing) return;
    $('#note-error').textContent = '';
    if (noteState.images.length + files.length > 3) {
        $('#note-error').textContent = 'Cada nota admite hasta 3 imágenes. Quita alguna antes de agregar otra.';
        return;
    }
    const version = noteState.version;
    noteState.processing = true;
    $('#note-submit').disabled = true;
    $('#note-images').disabled = true;
    try {
        const images = [];
        for (const file of files) {
            images.push(await prepareNoteImage(file));
            if (version !== noteState.version) return;
        }
        noteState.images.push(...images);
        renderNoteImages();
    } catch (error) {
        if (version === noteState.version) $('#note-error').textContent = error.name === 'EncodingError' ? 'No se pudo abrir la imagen. Prueba otra captura.' : error.message;
    } finally {
        if (version === noteState.version) {
            noteState.processing = false;
            $('#note-submit').disabled = false;
            $('#note-images').disabled = false;
            $('#note-images').value = '';
        }
    }
}

function initializeNotes() {
    $('#nav-notes').addEventListener('click', () => showView('notes'));
    $('#note-search').addEventListener('input', event => { noteState.search = event.target.value.trim(); renderNotes(); });
    $('#note-filters').addEventListener('click', event => {
        const button = event.target.closest('[data-note-filter]');
        if (!button || button.dataset.noteFilter === noteState.filter) return;
        noteState.filter = button.dataset.noteFilter;
        renderNotes();
    });
    $('#note-images').addEventListener('change', event => addNoteImages([...event.target.files]));
    $('#note-form').addEventListener('paste', event => {
        const files = [...(event.clipboardData?.files || [])];
        if (!files.length) return;
        event.preventDefault();
        addNoteImages(files);
    });
    $('#note-image-previews').addEventListener('click', event => {
        if (state.saving || noteState.processing) return;
        const remove = event.target.closest('[data-remove-note-image]');
        if (remove) {
            noteState.images.splice(Number(remove.dataset.removeNoteImage), 1);
            renderNoteImages();
        }
        const preview = event.target.closest('[data-preview-note-image]');
        if (preview) showNoteImage(noteState.images[Number(preview.dataset.previewNoteImage)]);
    });
    $('#note-form').addEventListener('submit', async event => {
        event.preventDefault();
        if (noteState.processing) return;
        const form = event.currentTarget;
        const input = Object.fromEntries(new FormData(form));
        if (await save({ ...input, images: noteState.images, action: input.id ? 'note.update' : 'note.create' }, form, $('#note-error'))) {
            $('#note-dialog').close();
            toast(input.id ? 'Nota actualizada.' : 'Nota guardada con sus capturas.');
        }
    });
    $('#note-dialog').addEventListener('close', () => {
        noteState.version++;
        noteState.processing = false;
        noteState.images = [];
        $('#note-image-previews').replaceChildren();
    });
    $('#note-image-dialog').addEventListener('close', () => $('#note-full-image').removeAttribute('src'));
    $('#note-list').addEventListener('click', event => {
        const row = event.target.closest('tr[data-note-id]');
        if (!row || state.saving) return;
        const note = state.data.notes.find(item => item.id === row.dataset.noteId);
        if (note) openNoteDetail(note);
    });
    $('#note-detail-edit').addEventListener('click', () => {
        if (state.saving) return;
        const note = state.data.notes.find(item => item.id === noteState.detailId);
        if (!note) return;
        $('#note-detail-dialog').close();
        openNote(note);
    });
    $('#note-detail-delete').addEventListener('click', () => {
        if (state.saving) return;
        const note = state.data.notes.find(item => item.id === noteState.detailId);
        if (!note) return;
        $('#note-delete-description').textContent = `Se eliminará «${note.title}», junto con sus capturas y solución. Esta acción no se puede deshacer.`;
        $('#note-delete-error').textContent = '';
        $('#note-delete-dialog').showModal();
    });
    $('#note-detail-content').addEventListener('click', event => {
        const button = event.target.closest('[data-detail-note-image]');
        const note = state.data.notes.find(item => item.id === noteState.detailId);
        if (button && note) showNoteImage(note.images[Number(button.dataset.detailNoteImage)]);
    });
    $('#confirm-note-delete').addEventListener('click', async () => {
        if (await save({ action: 'note.delete', id: noteState.detailId, confirmed: true }, $('#note-delete-dialog'), $('#note-delete-error'))) {
            $('#note-delete-dialog').close();
            $('#note-detail-dialog').close();
            noteState.detailId = null;
            toast('Nota eliminada.');
        }
    });
}
