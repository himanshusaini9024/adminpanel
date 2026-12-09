{{-- Dynamic Product Description Builder (syncs clean HTML into #description) --}}
<div id="desc-builder-wrap" class="desc-builder-wrap" style="border:1px solid #d9dee3;border-radius:8px;background:#fff;padding:14px;margin-bottom:10px;">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid #eceef1;">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <button type="button" id="db-mode-builder" class="btn btn-sm btn-dark">Easy Builder</button>
            <button type="button" id="db-mode-editor" class="btn btn-sm btn-outline-secondary">Rich Text / HTML</button>
        </div>
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <button type="button" id="db-tpl-bygones" class="btn btn-sm btn-outline-primary">Load Bygones Template</button>
            <button type="button" id="db-tpl-standard" class="btn btn-sm btn-outline-secondary">Load Standard Template</button>
        </div>
    </div>

    <div id="db-builder-pane">
        <div id="db-blocks" style="display:flex;flex-direction:column;gap:10px;"></div>

        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:12px;padding-top:10px;border-top:1px dashed #d9dee3;">
            <button type="button" class="btn btn-sm btn-outline-dark db-add-btn" data-type="paragraph">+ Paragraph</button>
            <button type="button" class="btn btn-sm btn-outline-dark db-add-btn" data-type="heading">+ Heading (e.g. Details)</button>
            <button type="button" class="btn btn-sm btn-outline-dark db-add-btn" data-type="bullets">+ Bullet List</button>
            <button type="button" class="btn btn-sm btn-outline-dark db-add-btn" data-type="dashes">+ Dash Lines (- ...)</button>
        </div>

        <div style="margin-top:12px;padding:10px 12px;background:#f8f9fa;border:1px solid #eceef1;border-radius:6px;">
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#6c757d;margin-bottom:6px;">Live Preview</div>
            <div id="db-preview" style="font-family:Futura,'Futura PT','Josefin Sans',sans-serif;font-size:14px;line-height:1.65;color:#1a1a1a;"></div>
        </div>
    </div>
</div>

<script>
(function () {
    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function blocksToHtml(blocks) {
        var parts = [];
        blocks.forEach(function (b) {
            if (b.type === 'paragraph') {
                var txt = (b.text || '').trim();
                if (txt) {
                    parts.push('<p class="font-futura" style="font-family: Futura;">' + escapeHtml(txt).replace(/\n/g, '<br>') + '</p>');
                }
            } else if (b.type === 'heading') {
                var h = (b.text || '').trim();
                if (h) {
                    parts.push('<p class="font-futura" style="font-family: Futura;"><strong>' + escapeHtml(h) + '</strong></p>');
                }
            } else if (b.type === 'bullets') {
                var items = (b.text || '').split('\n').map(function (s) {
                    s = s.replace(/^\s*[-•*]\s*/, '').trim();
                    if (!s) return '';
                    return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase();
                }).filter(Boolean);
                if (items.length) {
                    parts.push('<ul class="font-futura" style="font-family: Futura;">' + items.map(function (it) {
                        return '<li>' + escapeHtml(it) + '</li>';
                    }).join('') + '</ul>');
                }
            } else if (b.type === 'dashes') {
                var lines = (b.text || '').split('\n').map(function (s) {
                    s = s.trim();
                    if (!s) return '';
                    return s.startsWith('-') ? s : ('-' + s);
                }).filter(Boolean);
                if (lines.length) {
                    parts.push('<p class="font-futura" style="font-family: Futura;">' + lines.map(escapeHtml).join('<br>') + '</p>');
                }
            }
        });
        return parts.join('\n');
    }

    function htmlToBlocks(html) {
        var blocks = [];
        if (!html || !html.trim()) return blocks;

        var container = document.createElement('div');
        container.innerHTML = html;

        function pushTextLines(rawText) {
            var lines = rawText.split(/\n+/).map(function (l) { return l.trim(); }).filter(Boolean);
            if (!lines.length) return;
            var allDash = lines.every(function (l) { return l.startsWith('-'); });
            if (allDash && lines.length > 0 && lines.every(function (l) { return l.length < 160; })) {
                blocks.push({ type: 'dashes', text: lines.join('\n') });
            } else {
                lines.forEach(function (l) {
                    blocks.push({ type: 'paragraph', text: l });
                });
            }
        }

        Array.from(container.childNodes).forEach(function (node) {
            if (node.nodeType === 3) {
                var t = (node.textContent || '').trim();
                if (t) pushTextLines(t);
                return;
            }
            if (node.nodeType !== 1) return;

            var tag = node.tagName.toLowerCase();
            if (tag === 'ul' || tag === 'ol') {
                var lis = Array.from(node.querySelectorAll('li')).map(function (li) {
                    return (li.textContent || '').trim();
                }).filter(Boolean);
                if (lis.length) {
                    blocks.push({ type: 'bullets', text: lis.join('\n') });
                }
                return;
            }

            if (tag === 'h1' || tag === 'h2' || tag === 'h3' || tag === 'h4' || tag === 'strong' || tag === 'b') {
                var ht = (node.textContent || '').trim();
                if (ht) blocks.push({ type: 'heading', text: ht });
                return;
            }

            // Paragraph / div: split on <br> and detect standalone <strong> headings
            var clone = node.cloneNode(true);
            var strongs = clone.querySelectorAll('strong, b');
            if (strongs.length === 1 && (clone.textContent || '').trim() === (strongs[0].textContent || '').trim()) {
                var onlyHeading = (strongs[0].textContent || '').trim();
                if (onlyHeading) {
                    blocks.push({ type: 'heading', text: onlyHeading });
                    return;
                }
            }

            // Replace <br> with newline markers and separate inline <strong>Details</strong>
            var inner = node.innerHTML
                .replace(/<strong[^>]*>([\s\S]*?)<\/strong>/gi, '\n__HEADING__$1__ENDHEADING__\n')
                .replace(/<br\s*\/?>/gi, '\n');
            var tmp = document.createElement('div');
            tmp.innerHTML = inner;
            var chunks = (tmp.textContent || '').split('\n').map(function (c) { return c.trim(); }).filter(Boolean);

            chunks.forEach(function (c) {
                if (c.indexOf('__HEADING__') === 0 && c.indexOf('__ENDHEADING__') !== -1) {
                    var headingText = c.replace('__HEADING__', '').replace('__ENDHEADING__', '').trim();
                    if (headingText) blocks.push({ type: 'heading', text: headingText });
                } else {
                    blocks.push({ type: 'paragraph', text: c });
                }
            });
        });

        return blocks;
    }

    var BYGONES_TEMPLATE = [
        {
            type: 'paragraph',
            text: '-Kantha is a traditional craft where layers of old and repurposed fabrics are stitched together using a simple running stitch. Thousands of tiny hand stitches create its signature texture, giving the fabric warmth, depth and character. The existing repairs, darning and patchwork reflect the history of these textiles, making each fabric unique.'
        },
        {
            type: 'paragraph',
            text: '- Working with these vintage Kantha fabrics, we have given them a new form through our jackets. Dyed in natural indigo, this piece is further embellished with intricate hand-stitched embroidery. The stitches flow in wave-like formations along the lower half, bringing a sense of movement to the garment while retaining the original character of the fabric.'
        },
        {
            type: 'heading',
            text: 'Details'
        },
        {
            type: 'bullets',
            text: 'Mother of pearl buttons\nLined with cotton fabric\nBoxy fit.\n100% cotton\nTwo side seam pockets'
        },
        {
            type: 'dashes',
            text: '-Nearly seven days of hand embroidery by artisans\n-One of a kind- Each jacket in BYGONES is made from vintage Kantha fabric and only one piece of each design is available.'
        }
    ];

    var STANDARD_TEMPLATE = [
        {
            type: 'paragraph',
            text: 'Crafted from breathable natural fabric with clean tailoring for effortless everyday wear.'
        },
        {
            type: 'heading',
            text: 'Details'
        },
        {
            type: 'bullets',
            text: '100% natural fabric\nRelaxed tailored fit\nMother of pearl buttons'
        },
        {
            type: 'dashes',
            text: '-Model is 6\'0" and wearing size M'
        }
    ];

    function initDescriptionBuilder() {
        var textarea = document.getElementById('description');
        var blocksEl = document.getElementById('db-blocks');
        var previewEl = document.getElementById('db-preview');
        var builderPane = document.getElementById('db-builder-pane');
        var btnBuilder = document.getElementById('db-mode-builder');
        var btnEditor = document.getElementById('db-mode-editor');

        if (!textarea || !blocksEl) return;

        var mode = 'builder';
        var blocks = htmlToBlocks(textarea.value);
        if (!blocks.length) {
            blocks = [{ type: 'paragraph', text: '' }];
        }

        function getEditorWrap() {
            var next = textarea.nextElementSibling;
            if (next && next.classList.contains('note-editor')) return next;
            return textarea;
        }

        function syncToTextarea() {
            var html = blocksToHtml(blocks);
            textarea.value = html;
            if (window.jQuery && jQuery('#description').next('.note-editor').length) {
                jQuery('#description').summernote('code', html);
            }
            previewEl.innerHTML = html || '<span style="color:#999;">Add blocks above to preview description…</span>';
        }

        function setMode(nextMode) {
            mode = nextMode;
            var editorWrap = getEditorWrap();
            if (mode === 'builder') {
                // Pull latest HTML from Summernote if user edited there
                var currentHtml = (window.jQuery && jQuery('#description').next('.note-editor').length)
                    ? jQuery('#description').summernote('code')
                    : textarea.value;
                var parsed = htmlToBlocks(currentHtml);
                if (parsed.length) blocks = parsed;
                builderPane.style.display = '';
                editorWrap.style.display = 'none';
                btnBuilder.className = 'btn btn-sm btn-dark';
                btnEditor.className = 'btn btn-sm btn-outline-secondary';
                renderBlocks();
            } else {
                syncToTextarea();
                builderPane.style.display = 'none';
                editorWrap.style.display = '';
                btnBuilder.className = 'btn btn-sm btn-outline-secondary';
                btnEditor.className = 'btn btn-sm btn-dark';
            }
        }

        function labelFor(type) {
            if (type === 'heading') return 'Heading';
            if (type === 'bullets') return 'Bullet List (one per line)';
            if (type === 'dashes') return 'Dash Lines (one per line)';
            return 'Paragraph';
        }

        function placeholderFor(type) {
            if (type === 'heading') return 'e.g. Details';
            if (type === 'bullets') return 'Mother of pearl buttons\nLined with cotton fabric\n100% cotton';
            if (type === 'dashes') return '-Nearly seven days of hand embroidery by artisans\n-One of a kind...';
            return 'Write story or craft description...';
        }

        function renderBlocks() {
            blocksEl.innerHTML = '';
            blocks.forEach(function (block, idx) {
                var card = document.createElement('div');
                card.style.cssText = 'border:1px solid #e3e6ea;border-radius:6px;padding:10px;background:#fcfcfd;';

                var header = document.createElement('div');
                header.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;';

                var title = document.createElement('span');
                title.style.cssText = 'font-size:12px;font-weight:600;color:#495057;';
                title.textContent = labelFor(block.type);

                var actions = document.createElement('div');
                actions.style.cssText = 'display:flex;gap:4px;';

                var upBtn = document.createElement('button');
                upBtn.type = 'button';
                upBtn.className = 'btn btn-xs btn-light border';
                upBtn.textContent = '↑';
                upBtn.disabled = idx === 0;
                upBtn.onclick = function () {
                    var tmp = blocks[idx - 1];
                    blocks[idx - 1] = blocks[idx];
                    blocks[idx] = tmp;
                    renderBlocks();
                };

                var downBtn = document.createElement('button');
                downBtn.type = 'button';
                downBtn.className = 'btn btn-xs btn-light border';
                downBtn.textContent = '↓';
                downBtn.disabled = idx === blocks.length - 1;
                downBtn.onclick = function () {
                    var tmp = blocks[idx + 1];
                    blocks[idx + 1] = blocks[idx];
                    blocks[idx] = tmp;
                    renderBlocks();
                };

                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-xs btn-outline-danger';
                delBtn.textContent = '×';
                delBtn.onclick = function () {
                    blocks.splice(idx, 1);
                    if (!blocks.length) blocks.push({ type: 'paragraph', text: '' });
                    renderBlocks();
                };

                actions.appendChild(upBtn);
                actions.appendChild(downBtn);
                actions.appendChild(delBtn);
                header.appendChild(title);
                header.appendChild(actions);
                card.appendChild(header);

                var input;
                if (block.type === 'heading') {
                    input = document.createElement('input');
                    input.type = 'text';
                    input.className = 'form-control form-control-sm';
                    input.value = block.text || '';
                    input.placeholder = placeholderFor(block.type);
                } else {
                    input = document.createElement('textarea');
                    input.className = 'form-control form-control-sm';
                    input.rows = block.type === 'bullets' ? 4 : 3;
                    input.value = block.text || '';
                    input.placeholder = placeholderFor(block.type);
                }
                input.addEventListener('input', function () {
                    blocks[idx].text = input.value;
                    syncToTextarea();
                });

                card.appendChild(input);
                blocksEl.appendChild(card);
            });

            syncToTextarea();
        }

        document.querySelectorAll('.db-add-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                blocks.push({ type: btn.dataset.type, text: '' });
                renderBlocks();
            });
        });

        document.getElementById('db-tpl-bygones').addEventListener('click', function () {
            blocks = BYGONES_TEMPLATE.map(function (b) { return { type: b.type, text: b.text }; });
            renderBlocks();
        });

        document.getElementById('db-tpl-standard').addEventListener('click', function () {
            blocks = STANDARD_TEMPLATE.map(function (b) { return { type: b.type, text: b.text }; });
            renderBlocks();
        });

        btnBuilder.addEventListener('click', function () { setMode('builder'); });
        btnEditor.addEventListener('click', function () { setMode('editor'); });

        // Wait briefly for Summernote to finish mounting, then start in Easy Builder mode
        setTimeout(function () { setMode('builder'); }, 150);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDescriptionBuilder);
    } else {
        initDescriptionBuilder();
    }
})();
</script>
