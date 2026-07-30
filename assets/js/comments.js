function formatDoc(cmd, val) {
    document.execCommand(cmd, false, val);
}

function formatQuote() {
    const selection = window.getSelection();
    if (!selection.rangeCount) return;
    const range = selection.getRangeAt(0);
    let temp = range.commonAncestorContainer;
    if (temp.nodeType === 3) temp = temp.parentNode;
    let inQuote = false;
    while (temp && !temp.classList.contains('rich-editor')) {
        if (temp.nodeName === 'BLOCKQUOTE') { inQuote = true; break; }
        temp = temp.parentNode;
    }
    document.execCommand('formatBlock', false, inQuote ? 'p' : 'blockquote');
}

function formatSpoiler() {
    const selection = window.getSelection();
    if (!selection.rangeCount || selection.isCollapsed) return;
    const range = selection.getRangeAt(0);
    let container = range.commonAncestorContainer;
    if (container.nodeType === 3) container = container.parentNode;
    let isInsideEditor = false;
    let temp = container;
    while (temp && temp.nodeName !== 'BODY') {
        if (temp.classList && temp.classList.contains('rich-editor')) { isInsideEditor = true; break; }
        temp = temp.parentNode;
    }
    if (!isInsideEditor) return;
    const span = document.createElement('span');
    span.className = 'comment-spoiler';
    try {
        range.surroundContents(span);
    } catch (e) {
        const content = range.extractContents();
        span.appendChild(content);
        range.insertNode(span);
    }
}

function insertImagePlaceholder(file, inputId) {
    const reader = new FileReader();
    reader.onload = function (e) {
        let editor = document.getElementById('main-comment-editor');
        if (inputId.startsWith('inline-file-')) {
            const commentId = inputId.replace('inline-file-', '');
            editor = document.getElementById('inline-editor-' + commentId);
        }
        if (editor) {
            editor.focus();
            const imgHtml = '<img src="' + e.target.result + '" class="editor-image" style="max-width:100%; border-radius:8px; margin:10px 0; display:block;">';
            document.execCommand('insertHTML', false, imgHtml + '<br>');
        }
    };
    reader.readAsDataURL(file);
}

function editorToBBCode(container) {
    if (!container) return '';
    let bbcode = '';
    let imgIndex = 1;
    const walk = (node) => {
        if (node.nodeType === 3) {
            bbcode += node.nodeValue;
        } else if (node.nodeType === 1) {
            let start = '', end = '';
            const name = node.nodeName.toUpperCase();
            const style = node.getAttribute ? (node.getAttribute('style') || '') : '';
            const weight = window.getComputedStyle ? window.getComputedStyle(node).fontWeight : '';
            const isItalic = window.getComputedStyle ? window.getComputedStyle(node).fontStyle === 'italic' : false;
            const isUnderline = style.includes('underline') || (window.getComputedStyle && window.getComputedStyle(node).textDecoration.includes('underline'));
            const isStrike = style.includes('line-through') || (window.getComputedStyle && window.getComputedStyle(node).textDecoration.includes('line-through'));
            if (name === 'IMG') {
                const idx = node.getAttribute('data-index');
                bbcode += idx ? '{img' + idx + '}' : '{img' + imgIndex++ + '}';
                return;
            }
            if (name === 'BLOCKQUOTE') { start += '[quote]'; end = '[/quote]' + end; }
            if (name === 'SPAN' && node.classList.contains('comment-spoiler')) { start += '[spoiler]'; end = '[/spoiler]' + end; }
            if (name === 'STRONG' || name === 'B' || style.includes('bold') || weight === '700' || weight === '800' || weight === '900') { start += '[b]'; end = '[/b]' + end; }
            if (name === 'EM' || name === 'I' || style.includes('italic') || isItalic) { start += '[i]'; end = '[/i]' + end; }
            if (name === 'U' || isUnderline) { start += '[u]'; end = '[/u]' + end; }
            if (name === 'STRIKE' || name === 'DEL' || name === 'S' || isStrike) { start += '[s]'; end = '[/s]' + end; }
            if (name === 'BR') { bbcode += '\n'; return; }
            if (name === 'DIV' || name === 'P') {
                if (bbcode.length > 0 && !bbcode.endsWith('\n')) bbcode += '\n';
            }
            bbcode += start;
            for (let i = 0; i < node.childNodes.length; i++) walk(node.childNodes[i]);
            bbcode += end;
        }
    };
    for (let i = 0; i < container.childNodes.length; i++) walk(container.childNodes[i]);
    return bbcode.trim();
}

window.commentFileStore = {};

function resizeImage(file, maxWidth, maxHeight, quality) {
    maxWidth = maxWidth || 1200; maxHeight = maxHeight || 1200; quality = quality || 0.8;
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const canvas = document.createElement('canvas');
                let width = img.width, height = img.height;
                if (width > height) { if (width > maxWidth) { height *= maxWidth / width; width = maxWidth; } }
                else { if (height > maxHeight) { width *= maxHeight / height; height = maxHeight; } }
                canvas.width = width; canvas.height = height;
                canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                canvas.toBlob((blob) => {
                    resolve(new File([blob], file.name, { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', quality);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

async function previewImages(input, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    if (!window.commentFileStore[input.id]) window.commentFileStore[input.id] = new DataTransfer();
    if (input.files && input.files.length > 0) {
        input.disabled = true;
        const files = Array.from(input.files);
        for (const file of files) {
            if (window.commentFileStore[input.id].items.length < 5) {
                const optimizedFile = file.type.startsWith('image/') ? await resizeImage(file) : file;
                window.commentFileStore[input.id].items.add(optimizedFile);
                insertImagePlaceholder(optimizedFile, input.id);
            }
        }
        input.files = window.commentFileStore[input.id].files;
        input.disabled = false;
    }
    renderPreview(input, containerId);
}

function renderPreview(input, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '';
    if (input.files && input.files.length > 0) {
        container.style.display = 'flex';
        container.className = 'multi-preview-container';
        Array.from(input.files).forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function (e) {
                const div = document.createElement('div');
                div.className = 'comment-image-preview';
                div.innerHTML = '<img src="' + e.target.result + '" alt="Preview"><div class="preview-actions"><button type="button" class="remove-preview" onclick="removeImage(' + index + ', \'' + input.id + '\', \'' + containerId + '\')">&times;</button></div>';
                container.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    } else {
        container.style.display = 'none';
    }
}

function removeImage(index, inputId, containerId) {
    const input = document.getElementById(inputId);
    const store = window.commentFileStore[inputId];
    if (!store) return;
    const dt = new DataTransfer();
    for (let i = 0; i < store.files.length; i++) { if (i !== index) dt.items.add(store.files[i]); }
    window.commentFileStore[inputId] = dt;
    input.files = dt.files;
    renderPreview(input, containerId);
}

function removeAllImages() {
    const mainInput = document.getElementById('comment-image-input');
    const container = document.getElementById('image-preview-container');
    if (mainInput) { mainInput.value = ''; window.commentFileStore[mainInput.id] = new DataTransfer(); }
    if (container) { container.innerHTML = ''; container.style.display = 'none'; }
}

function setReply(commentId, username) {
    if (!window.isLoggedIn) { toggleOverlay('login-overlay'); return; }
    const existing = document.getElementById('reply-inline-' + commentId);
    if (existing) { existing.remove(); return; }
    document.querySelectorAll('.inline-comment-form').forEach(f => f.remove());
    const commentEl = document.getElementById('comment-' + commentId);
    const formHtml = '<div id="reply-inline-' + commentId + '" class="inline-comment-form">' +
        '<form onsubmit="handleInlineReply(event, ' + commentId + ')">' +
        '<div class="comment-body-row">' +
        '<img src="' + (window.userAvatar || 'assets/images/avatar.png') + '" class="comment-avatar">' +
        '<div id="inline-editor-' + commentId + '" class="rich-editor" contenteditable="true" data-placeholder="Responde a @' + username + '..."></div>' +
        '<input type="hidden" name="comment_text" id="inline-hidden-' + commentId + '">' +
        '</div>' +
        '<div id="inline-preview-' + commentId + '" class="multi-preview-container" style="display:none;"></div>' +
        '<div class="comment-footer-row">' +
        '<div class="footer-left">' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc(\'bold\')"><i class="fas fa-bold"></i></button>' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc(\'italic\')"><i class="fas fa-italic"></i></button>' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc(\'underline\')"><i class="fas fa-underline"></i></button>' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc(\'strikeThrough\')"><i class="fas fa-strikethrough"></i></button>' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatQuote()"><i class="fas fa-quote-left"></i></button>' +
        '<button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatSpoiler()"><i class="far fa-eye"></i></button>' +
        '<i class="far fa-image tool-btn" onclick="document.getElementById(\'inline-file-' + commentId + '\').click()" style="cursor:pointer;"></i>' +
        '<input type="file" name="image[]" id="inline-file-' + commentId + '" style="display:none;" accept="image/*" multiple onchange="previewImages(this, \'inline-preview-' + commentId + '\')">' +
        '</div>' +
        '<div style="display:flex; gap:10px;">' +
        '<button type="button" class="btn-expand-comment" style="display:block; padding:6px 15px; border:none; background:transparent;" onclick="this.closest(\'.inline-comment-form\').remove()">Cancelar</button>' +
        '<button type="submit" class="btn-publicar">Responder</button>' +
        '</div></div></form></div>';
    const target = commentEl.querySelector('.comment-footer-actions');
    target.insertAdjacentHTML('afterend', formHtml);
    const ed = commentEl.querySelector('.inline-comment-form .rich-editor');
    if (ed) ed.focus();
}

function previewInlineImage(input, commentId) { previewImages(input, 'inline-preview-' + commentId); }
function removeInlineImage(index, commentId) { removeImage(index, 'inline-file-' + commentId, 'inline-preview-' + commentId); }

function handleInlineReply(e, parentId) {
    e.preventDefault();
    const form = e.target;
    const editor = document.getElementById('inline-editor-' + parentId);
    const hidden = document.getElementById('inline-hidden-' + parentId);
    const commentText = editorToBBCode(editor);
    const fileInput = form.querySelector('input[type="file"]');
    if (!commentText && (!fileInput || !fileInput.files || !fileInput.files.length)) return;
    const btn = form.querySelector('.btn-publicar');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }
    hidden.value = commentText;
    const formData = new FormData(form);
    formData.append('action', 'post');
    formData.append('content_id', window.contentId);
    formData.append('parent_id', parentId);
    if (window.episodeId) formData.append('episode_id', window.episodeId);
    fetch('ajax/comments.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const f = form.closest('.inline-comment-form');
                if (f) f.remove();
                loadComments();
            } else if (data.message === 'not_logged_in') {
                toggleOverlay('login-overlay');
            } else if (data.message === 'cooldown') {
                showToast('Espera ' + data.remaining + ' segundos antes de responder.');
            } else if (data.message === 'limit_reached') {
                showToast(data.limit_msg || 'Has alcanzado el limite de comentarios.');
            } else if (data.message === 'empty_comment') {
                showToast('El comentario no puede estar vacio.');
            } else {
                alert(data.message || 'Error al responder');
            }
        })
        .finally(() => { if (btn) { btn.disabled = false; btn.innerHTML = 'Responder'; } });
}

function loadComments(offset, append) {
    offset = offset || 0; append = append || false;
    const fd = new FormData();
    fd.append('action', 'get');
    fd.append('content_id', window.contentId);
    if (window.episodeId) fd.append('episode_id', window.episodeId);
    fd.append('offset', offset);
    fd.append('limit', 50);
    fd.append('_nocache', Date.now());
    fetch('ajax/comments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                if (!append) {
                    const list = document.getElementById('comments-list');
                    if (list) list.innerHTML = '<div style="text-align:center; padding:2rem; color:var(--text-secondary);">Error al cargar comentarios.</div>';
                }
                return;
            }
            renderComments(data.comments, append, data.total_count, data.count);
            const countEl = document.getElementById('comment-count');
            if (countEl) countEl.textContent = data.total_count;
        })
        .catch(() => {
            if (!append) {
                const list = document.getElementById('comments-list');
                if (list) list.innerHTML = '<div style="text-align:center; padding:2rem; color:var(--text-secondary);">Error de conexion.</div>';
            }
        });
}

function renderComments(comments, append, totalCount, rawCount) {
    append = append || false; totalCount = totalCount || 0; rawCount = rawCount || 0;
    const list = document.getElementById('comments-list');
    if (!list) return;
    if (typeof window.commentOffset === 'undefined') window.commentOffset = 0;
    if (!append) { list.innerHTML = ''; window.commentOffset = 0; }
    if (comments.length === 0 && !append) {
        list.innerHTML = '<div style="text-align:center; padding:2rem; color:var(--text-secondary);">Se el primero en comentar algo...</div>';
        return;
    }
    const existingBtn = document.getElementById('load-more-comments-btn');
    if (existingBtn) existingBtn.remove();
    comments.forEach(c => list.appendChild(createCommentElement(c)));
    setTimeout(() => {
        const hash = window.location.hash;
        if (hash && hash.startsWith('#comment-')) {
            const el = document.querySelector(hash);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.classList.add('highlight-comment');
                setTimeout(() => el.classList.remove('highlight-comment'), 3000);
            }
        }
    }, 500);
    window.commentOffset += (rawCount || comments.length);
    if (totalCount > window.commentOffset) {
        const remaining = totalCount - window.commentOffset;
        const btn = document.createElement('div');
        btn.id = 'load-more-comments-btn';
        btn.className = 'load-more-comments';
        btn.innerHTML = '<i class="fas fa-plus-circle"></i> <span>Ver mas comentarios (' + remaining + ')</span>';
        btn.onclick = () => loadComments(window.commentOffset, true);
        list.appendChild(btn);
    }
}

function createCommentElement(c, isReply, depth, showAll) {
    isReply = isReply || false; depth = depth || 1; showAll = showAll || false;
    const div = document.createElement('div');
    div.className = isReply ? 'comment-item-v2 reply-item' : 'comment-item-v2';
    div.id = 'comment-' + c.id;
    const nextDepth = depth + 1;
    const isMaxDepth = depth >= 3;
    const timeLabel = typeof timeAgo === 'function' ? timeAgo(c.created_at) : c.created_at;

    let bodyText = (c.comment_text || '').replace(/\n/g, '<br>');
    const allRules = [
        { tag: 'quote', html: '<blockquote class="comment-quote">$1</blockquote>' },
        { tag: 'spoiler', html: '<span class="comment-spoiler" onclick="this.classList.toggle(\'revealed\')">$1</span>' },
        { tag: 'b', html: '<strong>$1</strong>' },
        { tag: 'i', html: '<em>$1</em>' },
        { tag: 'u', html: '<u>$1</u>' },
        { tag: 's', html: '<del>$1</del>' }
    ];
    let lastT; let maxIters = 20;
    do {
        lastT = bodyText;
        allRules.forEach(r => {
            const regex = new RegExp('\\[' + r.tag + '\\]([\\s\\S]*?)\\[\\/' + r.tag + '\\]', 'gi');
            bodyText = bodyText.replace(regex, r.html);
        });
        bodyText = bodyText.replace(/<br>\s*<blockquote/gi, '<blockquote');
        bodyText = bodyText.replace(/<\/blockquote>\s*<br>/gi, '</blockquote>');
        maxIters--;
    } while (bodyText !== lastT && maxIters > 0);

    let usedMedia = new Set();
    if (c.media && c.media.length > 0) {
        c.media.forEach((m, idx) => {
            const placeholder = '{img' + (idx + 1) + '}';
            if (bodyText.includes(placeholder)) {
                const imgHtml = '<div class="comment-image-attachment inline-image"><img src="' + m + '" data-index="' + (idx + 1) + '" onclick="openImageViewer(this)"></div>';
                bodyText = bodyText.split(placeholder).join(imgHtml);
                usedMedia.add(idx);
            }
        });
    }
    const remainingMedia = c.media ? c.media.filter((_, idx) => !usedMedia.has(idx)) : [];
    if (remainingMedia.length > 0) {
        bodyText += '<div class="comment-media-grid">' + remainingMedia.map(m => '<div class="comment-image-attachment"><img src="' + m + '" onclick="openImageViewer(this)"></div>').join('') + '</div>';
    }

    const reactionImageMap = {
        like: 'assets/images/reactions/like.svg',
        love: 'assets/images/reactions/love.svg',
        haha: 'assets/images/reactions/haha.svg',
        wow: 'assets/images/reactions/wow.svg',
        sad: 'assets/images/reactions/sad.svg',
        angry: 'assets/images/reactions/angry.svg'
    };
    const reactionLabelMap = { like: 'Me gusta', love: 'Encorazona', haha: 'Me divierte', wow: 'Me asombra', sad: 'Me entristece', angry: 'Me enoja' };
    const reactionFullMap = { like: 'Me gusta', love: 'Me encanta', haha: 'Me divierte', wow: 'Me asombra', sad: 'Me entristece', angry: 'Me enoja' };

    const activeReaction = c.user_reaction;
    const buttonIconHtml = activeReaction ?
        '<img src="' + reactionImageMap[activeReaction] + '" style="width:18px; height:18px; margin-right:6px;">' :
        '<i class="far fa-thumbs-up"></i>';
    const userReactionLabel = reactionLabelMap[activeReaction] || 'Me gusta';

    let reactionSummaryHtml = '';
    if (Object.keys(c.reactions || {}).length > 0) {
        const iconsHtml = Object.entries(c.reactions || {}).map(([type, count], index) => {
            const users = (c.reaction_details && c.reaction_details[type]) ? c.reaction_details[type] : [];
            const label = reactionFullMap[type] || type;
            let tip = '<div class="reaction-tooltip"><div class="tooltip-header">' + label + '</div>';
            users.forEach(u => { tip += '<div class="tooltip-user">' + u + '</div>'; });
            if (users.length === 0) tip += '<div class="tooltip-user" style="opacity:0.5">Nadie (privado)</div>';
            tip += '</div>';
            return '<div class="reaction-icon-overlap" data-type="' + type + '" style="z-index:' + (10 - index) + '"><img src="' + reactionImageMap[type] + '" alt="' + type + '">' + tip + '</div>';
        }).join('');
        const total = Object.values(c.reactions || {}).reduce((a, b) => a + b, 0);
        reactionSummaryHtml = '<div class="reaction-summary"><div class="reaction-summary-icons">' + iconsHtml + '</div><span class="reaction-total-count">' + total + '</span></div>';
    }

    const canEdit = (c.user_id == window.currentUserId);
    const canDelete = (c.user_id == window.currentUserId || window.isAdmin);
    const editBtn = canEdit ? '<span class="footer-action-item edit-action" onclick="editComment(' + c.id + ')"><i class="far fa-edit"></i></span>' : '';
    const deleteBtn = canDelete ? '<span class="footer-action-item delete-action" onclick="deleteComment(' + c.id + ')"><i class="far fa-trash-alt"></i></span>' : '';

    div.innerHTML =
        '<div class="comment-author-avatar"><img src="' + c.avatar + '" alt="' + c.username + '"></div>' +
        '<div class="comment-content-main">' +
        '<div class="comment-header-row">' +
        '<span class="comment-author-name">' + (c.display_name || c.username) + '</span>' +
        '<span class="comment-date" title="' + c.created_at + '">' + timeLabel + '</span>' +
        '</div>' +
        (c.parent_username ? '<div class="reply-to-tag">En respuesta a <span class="tagged-user">@' + c.parent_username + '</span></div>' : '') +
        '<div id="expand-wrapper-' + c.id + '" class="comment-expand-wrapper">' +
        '<div class="comment-body-text">' + (bodyText || '&nbsp;') + '</div>' +
        '<div class="expand-overlay"></div>' +
        '</div>' +
        '<button class="btn-expand-comment" onclick="expandComment(this)">Expandir Comentario</button>' +
        '<div class="comment-footer-actions">' +
        '<div class="reaction-container">' +
        '<div class="reaction-picker">' +
        '<span onclick="toggleReaction(' + c.id + ', \'like\')"><img src="assets/images/reactions/like.svg" title="Me gusta"></span>' +
        '<span onclick="toggleReaction(' + c.id + ', \'love\')"><img src="assets/images/reactions/love.svg" title="Me encanta"></span>' +
        '<span onclick="toggleReaction(' + c.id + ', \'haha\')"><img src="assets/images/reactions/haha.svg" title="Me divierte"></span>' +
        '<span onclick="toggleReaction(' + c.id + ', \'wow\')"><img src="assets/images/reactions/wow.svg" title="Me asombra"></span>' +
        '<span onclick="toggleReaction(' + c.id + ', \'sad\')"><img src="assets/images/reactions/sad.svg" title="Me entristece"></span>' +
        '<span onclick="toggleReaction(' + c.id + ', \'angry\')"><img src="assets/images/reactions/angry.svg" title="Me enoja"></span>' +
        '</div>' +
        '<span class="footer-action-item pill-btn ' + (c.user_reaction ? 'active react-' + c.user_reaction : '') + '" onclick="toggleReaction(' + c.id + ', \'like\')">' +
        buttonIconHtml +
        '<span class="action-label">' + userReactionLabel + '</span>' +
        '</span>' +
        '</div>' +
        '<span class="footer-action-item" onclick="setReply(' + c.id + ', \'' + c.username + '\')">' +
        '<i class="far fa-comment-dots"></i> <span class="action-label">Responder</span>' +
        '</span>' +
        reactionSummaryHtml +
        '<div class="footer-right-actions" style="margin-left:auto; display:flex; gap:12px;">' + editBtn + deleteBtn + '</div>' +
        '</div>' +
        '<div id="replies-to-' + c.id + '" class="replies-container ' + (isMaxDepth ? 'no-indent' : '') + '"></div>' +
        '</div>';

    setTimeout(() => { if (typeof checkTruncation === 'function') checkTruncation('expand-wrapper-' + c.id); }, 50);

    if (c.replies && c.replies.length > 0) {
        const repliesBox = div.querySelector('.replies-container');
        if (showAll) {
            c.replies.forEach(r => repliesBox.appendChild(createCommentElement(r, true, nextDepth, true)));
            return div;
        }
        const countAllReplies = (list) => { let t = list.length; list.forEach(r => { if (r.replies) t += countAllReplies(r.replies); }); return t; };
        if (depth >= 3) {
            const totalHidden = countAllReplies(c.replies);
            const moreBtn = document.createElement('div');
            moreBtn.className = 'load-more-replies';
            moreBtn.innerHTML = '<span class="button-dash">-</span><div class="custom-plus-icon"><i class="fas fa-plus"></i></div><span>Ver mas respuestas (' + totalHidden + ')</span>';
            moreBtn.onclick = () => { moreBtn.remove(); c.replies.forEach(r => repliesBox.appendChild(createCommentElement(r, true, nextDepth, true))); };
            repliesBox.appendChild(moreBtn);
        } else {
            const showCount = 3;
            c.replies.slice(0, showCount).forEach(r => repliesBox.appendChild(createCommentElement(r, true, nextDepth)));
            if (c.replies.length > showCount) {
                const moreBtn = document.createElement('div');
                moreBtn.className = 'load-more-replies';
                moreBtn.innerHTML = '<span class="button-dash">-</span><div class="custom-plus-icon"><i class="fas fa-plus"></i></div><span>Ver mas respuestas (' + (c.replies.length - showCount) + ')</span>';
                moreBtn.onclick = () => { moreBtn.remove(); c.replies.slice(showCount).forEach(r => repliesBox.appendChild(createCommentElement(r, true, nextDepth, true))); };
                repliesBox.appendChild(moreBtn);
            }
        }
    }
    return div;
}

function toggleReaction(commentId, type) {
    const fd = new FormData();
    fd.append('action', 'react');
    fd.append('comment_id', commentId);
    fd.append('type', type);
    fetch('ajax/comments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { if (data.message === 'not_logged_in') toggleOverlay('login-overlay'); return; }
            loadComments();
        });
}

function editComment(commentId) {
    const commentEl = document.getElementById('comment-' + commentId);
    const bodyText = commentEl.querySelector('.comment-body-text');
    const currentHtml = bodyText.innerHTML;
    bodyText.innerHTML =
        '<div id="edit-editor-' + commentId + '" class="rich-editor" contenteditable="true" style="min-height:60px; border:1px solid var(--accent); margin-bottom:10px;">' + currentHtml + '</div>' +
        '<div class="edit-actions" style="display:flex; gap:10px;">' +
        '<button class="btn-preview-primary" onclick="saveEdit(' + commentId + ')" style="padding:5px 15px; font-size:0.8rem;">Guardar</button>' +
        '<button class="btn-preview-secondary" onclick="loadComments()" style="padding:5px 15px; font-size:0.8rem;">Cancelar</button>' +
        '</div>';
    const editor = document.getElementById('edit-editor-' + commentId);
    if (editor) editor.focus();
}

function saveEdit(commentId) {
    const editor = document.getElementById('edit-editor-' + commentId);
    const commentText = editorToBBCode(editor);
    const fd = new FormData();
    fd.append('action', 'edit');
    fd.append('comment_id', commentId);
    fd.append('comment_text', commentText);
    fetch('ajax/comments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadComments();
            else alert(data.message || 'Error al guardar cambios');
        });
}

function deleteComment(commentId) {
    if (!confirm('¿Estas seguro de eliminar este comentario?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('comment_id', commentId);
    fetch('ajax/comments.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadComments();
            else alert('No tienes permiso para borrar este comentario.');
        });
}

function initComments() {
    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.onreset = function () {
            const ed = document.getElementById('main-comment-editor');
            if (ed) ed.innerHTML = '';
        };
        commentForm.onsubmit = function (e) {
            e.preventDefault();
            const editor = document.getElementById('main-comment-editor');
            const hiddenInput = document.getElementById('main-comment-hidden');
            const commentText = editorToBBCode(editor);
            const fileInput = document.getElementById('comment-image-input');
            if (!commentText && (!fileInput || !fileInput.files || !fileInput.files.length)) return;
            hiddenInput.value = commentText;
            const btn = this.querySelector('.btn-send-comment');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }
            const formData = new FormData(this);
            fetch('ajax/comments.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        this.reset();
                        editor.innerHTML = '';
                        if (window.commentFileStore) window.commentFileStore['comment-image-input'] = new DataTransfer();
                        const preview = document.getElementById('image-preview-container');
                        if (preview) { preview.innerHTML = ''; preview.style.display = 'none'; }
                        loadComments();
                    } else if (data.message === 'not_logged_in') {
                        toggleOverlay('login-overlay');
                    } else if (data.message === 'cooldown') {
                        showToast('Espera ' + data.remaining + ' segundos antes de volver a comentar.');
                    } else if (data.message === 'limit_reached') {
                        showToast(data.limit_msg || 'Has alcanzado el limite de comentarios en esta seccion.');
                    } else if (data.message === 'empty_comment') {
                        showToast('El comentario no puede estar vacio.');
                    } else {
                        alert('Error al publicar: ' + (data.message || 'Desconocido'));
                    }
                })
                .finally(function () { if (btn) { btn.disabled = false; btn.innerHTML = 'Publicar'; } });
        };
    }

    const epSearchInput = document.getElementById('ep-search-input');
    const epSearchClear = document.getElementById('ep-search-clear');
    const epSortToggle = document.getElementById('ep-sort-toggle');
    const epGrid = document.querySelector('.episodes-grid-v2');
    const epCards = document.querySelectorAll('.episode-card-v2');
    if (epSearchInput) {
        epSearchInput.oninput = function () {
            const q = this.value.toLowerCase().trim();
            if (epSearchClear) epSearchClear.style.display = q ? 'flex' : 'none';
            epCards.forEach(function (card) {
                const t = card.querySelector('.ep-title-v2').textContent.toLowerCase();
                const b = card.querySelector('.ep-number-badge').textContent.toLowerCase();
                card.style.display = (t.includes(q) || b.includes(q)) ? '' : 'none';
            });
        };
    }
    if (epSearchClear) {
        epSearchClear.onclick = function () {
            epSearchInput.value = '';
            epSearchInput.dispatchEvent(new Event('input'));
            epSearchInput.focus();
        };
    }
    if (epSortToggle && epGrid) {
        var isReversed = false;
        epSortToggle.onclick = function () {
            Array.from(epGrid.children).reverse().forEach(function (c) { epGrid.appendChild(c); });
            isReversed = !isReversed;
            this.querySelector('i').className = isReversed ? 'fas fa-sort-amount-up' : 'fas fa-sort-amount-down';
        };
    }

    loadComments();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initComments);
} else {
    initComments();
}
