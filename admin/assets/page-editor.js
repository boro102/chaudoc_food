/* page-editor.js — Trình soạn thảo trực quan cho nội dung trang tĩnh
   (about_content / policy_content trong Admin > Cài đặt).
   Vanilla JS, không CDN. Nội dung đồng bộ về textarea ẩn trước khi POST;
   phía server vẫn lọc XSS bằng sanitize_rich_html() khi lưu. */
(() => {
  const config = window.PAGE_EDITOR || {};
  const icons = config.icons || {};
  const endpoint = config.endpoint || 'upload-page-image.php';
  const csrf = config.csrf || '';

  const escapeHTML = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));

  function iconSvg(name, colorClass) {
    if (!icons[name]) return '';
    const cls = 'rich-icon' + (colorClass ? ' ' + colorClass : '');
    return `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name]}</svg>`;
  }

  document.querySelectorAll('[data-rich-editor]').forEach((wrap) => {
    const textarea = wrap.querySelector('textarea[data-rich-source]');
    const visual = wrap.querySelector('[data-rich-visual]');
    const source = wrap.querySelector('[data-rich-code]');
    const preview = wrap.querySelector('[data-rich-preview]');
    const toolbar = wrap.querySelector('[data-rich-toolbar]');
    if (!textarea || !visual || !source || !preview || !toolbar) return;

    let savedRange = null;
    const saveSelection = () => {
      const sel = window.getSelection();
      if (sel && sel.rangeCount && visual.contains(sel.anchorNode)) {
        savedRange = sel.getRangeAt(0).cloneRange();
      }
    };
    const restoreSelection = () => {
      visual.focus();
      if (!savedRange) return;
      const sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(savedRange);
    };

    // Đồng bộ: visual -> textarea ẩn (icon chip chuyển lại thành shortcode)
    const syncToTextarea = () => {
      const clone = visual.cloneNode(true);
      clone.querySelectorAll('[data-icon-shortcode]').forEach((chip) => {
        chip.replaceWith(document.createTextNode(chip.dataset.iconShortcode));
      });
      // Căn lề của execCommand sinh style/align -> chuyển thành class whitelist
      clone.querySelectorAll('[style], [align]').forEach((el) => {
        const align = (el.style && el.style.textAlign) || el.getAttribute('align') || '';
        if (['left', 'center', 'right', 'justify'].includes(align)) {
          el.classList.add('rich-align-' + align);
        }
        el.removeAttribute('style');
        el.removeAttribute('align');
      });
      const hasMedia = clone.querySelector('img, table, hr, figure');
      textarea.value = (!hasMedia && clone.textContent.trim() === '') ? '' : clone.innerHTML.trim();
      source.value = textarea.value;
    };
    const loadFromTextarea = () => {
      visual.innerHTML = textarea.value || '<p></p>';
      // Hiển thị shortcode icon thành chip trực quan trong lúc soạn
      visual.querySelectorAll('p,li,h2,h3,h4,div,span,td,th,blockquote').forEach((el) => {
        el.innerHTML = el.innerHTML.replace(/\{\{icon:([a-z0-9-]+)(?::([a-z-]+))?\}\}/g, (m, name, color) => {
          if (!icons[name]) return m;
          return `<span class="rich-icon-chip" contenteditable="false" data-icon-shortcode="${escapeHTML(m)}" title="${escapeHTML(m)}">${iconSvg(name, color || '')}</span>`;
        });
      });
    };

    const exec = (cmd, value) => {
      restoreSelection();
      document.execCommand(cmd, false, value || null);
      saveSelection();
      syncToTextarea();
    };
    const insertHTML = (html) => {
      restoreSelection();
      document.execCommand('insertHTML', false, html);
      saveSelection();
      syncToTextarea();
    };
    const wrapSelectionWithClass = (cls) => {
      restoreSelection();
      const sel = window.getSelection();
      if (!sel || !sel.rangeCount || sel.isCollapsed) {
        insertHTML(`<span class="${cls}">chữ</span>&nbsp;`);
        return;
      }
      const range = sel.getRangeAt(0);
      const span = document.createElement('span');
      span.className = cls;
      try {
        range.surroundContents(span);
      } catch (_e) {
        span.appendChild(range.extractContents());
        range.insertNode(span);
      }
      sel.removeAllRanges();
      const r = document.createRange();
      r.selectNodeContents(span);
      sel.addRange(r);
      saveSelection();
      syncToTextarea();
    };

    const btn = (label, title, onClick) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'rich-btn';
      b.innerHTML = label;
      b.title = title;
      b.addEventListener('mousedown', (e) => { saveSelection(); e.preventDefault(); });
      b.addEventListener('click', onClick);
      return b;
    };
    const select = (title, options, onChange) => {
      const s = document.createElement('select');
      s.className = 'rich-select';
      s.title = title;
      options.forEach(([value, label]) => {
        const o = document.createElement('option');
        o.value = value;
        o.textContent = label;
        s.appendChild(o);
      });
      s.addEventListener('mousedown', saveSelection);
      s.addEventListener('change', () => { if (s.value) onChange(s.value); s.selectedIndex = 0; });
      return s;
    };
    const group = (...items) => {
      const g = document.createElement('span');
      g.className = 'rich-group';
      items.forEach((i) => g.appendChild(i));
      return g;
    };

    // --- Toolbar ---
    toolbar.append(
      group(
        btn('<strong>B</strong>', 'In đậm', () => exec('bold')),
        btn('<em>I</em>', 'In nghiêng', () => exec('italic')),
        btn('<u>U</u>', 'Gạch chân', () => exec('underline')),
        btn('<s>S</s>', 'Gạch ngang', () => exec('strikeThrough')),
        btn('Tx', 'Xóa định dạng', () => exec('removeFormat')),
      ),
      group(
        select('Cấp độ văn bản', [['', 'Đoạn / Tiêu đề'], ['p', 'Đoạn văn'], ['h2', 'Tiêu đề mục (H2)'], ['h3', 'Tiêu đề nhỏ (H3)'], ['h4', 'Tiêu đề phụ (H4)'], ['blockquote', 'Trích dẫn']],
          (v) => exec('formatBlock', v)),
        select('Màu chữ', [['', 'Màu chữ'], ['text-default', 'Mặc định'], ['text-brand', 'Đỏ gạch'], ['text-accent', 'Xanh thốt nốt'], ['text-muted', 'Nâu/xám phụ'], ['text-gold', 'Vàng đất']],
          (v) => wrapSelectionWithClass(v)),
        select('Tô nền nhấn', [['', 'Tô nền'], ['bg-cream', 'Kem ấm'], ['bg-green-soft', 'Xanh nhạt'], ['bg-red-soft', 'Đỏ nhạt']],
          (v) => wrapSelectionWithClass(v)),
      ),
      group(
        btn('⇤', 'Căn trái', () => exec('justifyLeft')),
        btn('⇔', 'Căn giữa', () => exec('justifyCenter')),
        btn('⇥', 'Căn phải', () => exec('justifyRight')),
        btn('☰', 'Căn đều hai bên', () => exec('justifyFull')),
        btn('•—', 'Danh sách gạch đầu dòng', () => exec('insertUnorderedList')),
        btn('1.', 'Danh sách đánh số', () => exec('insertOrderedList')),
      ),
      group(
        select('Hộp lưu ý', [['', 'Hộp lưu ý'], ['callout-commit', 'Cam kết'], ['callout-info', 'Thông tin'], ['callout-warning', 'Cảnh báo']],
          (v) => insertHTML(`<div class="${v}"><p><strong>Lưu ý:</strong> nhập nội dung tại đây.</p></div><p></p>`)),
        btn('—', 'Đường kẻ ngang', () => exec('insertHorizontalRule')),
        btn('▦', 'Chèn bảng', () => {
          const cols = Math.min(3, Math.max(2, parseInt(window.prompt('Số cột (2-3):', '3'), 10) || 3));
          const rows = Math.min(10, Math.max(1, parseInt(window.prompt('Số hàng nội dung:', '2'), 10) || 2));
          let html = '<div class="rich-table-wrap"><table><thead><tr>';
          for (let c = 0; c < cols; c++) html += '<th>Tiêu đề</th>';
          html += '</tr></thead><tbody>';
          for (let r = 0; r < rows; r++) {
            html += '<tr>';
            for (let c = 0; c < cols; c++) html += '<td>Nội dung</td>';
            html += '</tr>';
          }
          insertHTML(html + '</tbody></table></div><p></p>');
        }),
        btn('🔗', 'Chèn / sửa liên kết', () => {
          restoreSelection();
          const sel = window.getSelection();
          const anchor = sel && sel.anchorNode && sel.anchorNode.parentElement
            ? sel.anchorNode.parentElement.closest('a') : null;
          const url = window.prompt('Địa chỉ liên kết (https://, http://, tel:, mailto: hoặc đường dẫn nội bộ):',
            anchor ? anchor.getAttribute('href') : 'https://');
          if (url === null) return;
          if (url.trim() === '') { exec('unlink'); return; }
          if (!/^(https?:\/\/|tel:|mailto:|\/|[^:\s]+$)/i.test(url.trim()) || /^(javascript|vbscript|data):/i.test(url.trim())) {
            window.alert('Liên kết không hợp lệ.');
            return;
          }
          exec('createLink', url.trim());
        }),
        btn('⛓✕', 'Gỡ liên kết', () => exec('unlink')),
      ),
      group(
        btn('☺ Icon', 'Chèn icon', () => openIconPicker()),
        btn('🖼 Ảnh', 'Chèn hình ảnh', () => openImageModal()),
        select('Chèn biến động', [['', '{{ Biến }}'], ['{{store_name}}', 'Tên cửa hàng'], ['{{hotline}}', 'Hotline'], ['{{shipping_fee}}', 'Phí giao hàng'], ['{{free_shipping_threshold}}', 'Ngưỡng freeship']],
          (v) => insertHTML(escapeHTML(v))),
      ),
      group(
        btn('↩', 'Hoàn tác (Undo)', () => exec('undo')),
        btn('↪', 'Làm lại (Redo)', () => exec('redo')),
      ),
    );

    // --- Tabs Trực quan / Mã nguồn / Xem trước ---
    const tabs = wrap.querySelectorAll('[data-rich-tab]');
    const panes = { visual, source, preview };
    const setTab = (name) => {
      if (name !== 'visual') syncToTextarea();
      if (name === 'preview') {
        preview.innerHTML = (textarea.value || '<p><em>Chưa có nội dung — trang sẽ dùng nội dung mặc định.</em></p>')
          .replace(/src="(?:[^"]*\/)?(uploads\/pages\/[^"]+)"/g, `src="${config.base || '/'}${'$1'}"`)
          .replace(/\{\{icon:([a-z0-9-]+)(?::([a-z-]+))?\}\}/g, (m, n, c) => iconSvg(n, c || '') || '');
      }
      Object.entries(panes).forEach(([key, el]) => { el.hidden = key !== name; });
      toolbar.hidden = name !== 'visual';
      tabs.forEach((t) => t.classList.toggle('is-active', t.dataset.richTab === name));
      if (name === 'visual') loadFromTextarea();
    };
    tabs.forEach((t) => t.addEventListener('click', () => setTab(t.dataset.richTab)));
    source.addEventListener('input', () => { textarea.value = source.value; });

    visual.addEventListener('input', syncToTextarea);
    visual.addEventListener('keyup', saveSelection);
    visual.addEventListener('mouseup', saveSelection);
    const form = wrap.closest('form');
    if (form) form.addEventListener('submit', () => {
      if (!source.hidden) textarea.value = source.value;
      else syncToTextarea();
    });

    // --- Modal dùng chung (icon / ảnh) ---
    let modal = document.querySelector('.rich-modal-backdrop');
    if (!modal) {
      modal = document.createElement('div');
      modal.className = 'rich-modal-backdrop';
      modal.hidden = true;
      modal.innerHTML = '<div class="rich-modal" role="dialog" aria-modal="true"><div class="rich-modal-head"><strong data-rich-modal-title></strong><button type="button" class="rich-btn" data-rich-modal-close>✕</button></div><div class="rich-modal-body"></div></div>';
      document.body.appendChild(modal);
      modal.addEventListener('click', (e) => { if (e.target === modal) modal.hidden = true; });
      modal.querySelector('[data-rich-modal-close]').addEventListener('click', () => { modal.hidden = true; });
    }
    const openModal = (title, bodyHTML) => {
      modal.querySelector('[data-rich-modal-title]').textContent = title;
      const body = modal.querySelector('.rich-modal-body');
      body.innerHTML = bodyHTML;
      modal.hidden = false;
      return body;
    };

    function openIconPicker() {
      saveSelection();
      const body = openModal('Chèn icon', `
        <div class="rich-icon-grid">${Object.keys(icons).map((name) =>
          `<button type="button" class="rich-icon-option" data-icon="${name}" title="{{icon:${name}}}">${iconSvg(name)}<span>${name}</span></button>`).join('')}
        </div>
        <label class="form-label" style="margin-top:12px;">Màu icon
          <select class="form-control" data-icon-color>
            <option value="">Theo màu nhấn hiện tại</option>
            <option value="text-brand">Đỏ gạch</option>
            <option value="text-accent">Xanh thốt nốt</option>
            <option value="text-gold">Vàng đất</option>
            <option value="text-muted">Nâu/xám phụ</option>
          </select>
        </label>`);
      body.querySelectorAll('[data-icon]').forEach((b) => b.addEventListener('click', () => {
        const color = body.querySelector('[data-icon-color]').value;
        const shortcode = `{{icon:${b.dataset.icon}${color ? ':' + color : ''}}}`;
        modal.hidden = true;
        insertHTML(`<span class="rich-icon-chip" contenteditable="false" data-icon-shortcode="${escapeHTML(shortcode)}" title="${escapeHTML(shortcode)}">${iconSvg(b.dataset.icon, color)}</span>&nbsp;`);
      }));
    }

    function openImageModal() {
      saveSelection();
      const body = openModal('Chèn hình ảnh', `
        <div class="form-group">
          <label class="form-label">Tải ảnh mới (JPG/PNG/WebP, tối đa 3MB)</label>
          <input type="file" class="form-control" data-img-file accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="form-group" style="margin-top:12px;">
          <label class="form-label">Hoặc chọn ảnh đã có</label>
          <div class="rich-image-library" data-img-library><em>Đang tải thư viện…</em></div>
        </div>
        <div class="form-grid form-grid-2" style="margin-top:12px;">
          <div class="form-group"><label class="form-label">Mô tả ảnh (alt)</label>
            <input type="text" class="form-control" data-img-alt placeholder="Mô tả ngắn nội dung ảnh"></div>
          <div class="form-group"><label class="form-label">Chú thích bên dưới</label>
            <input type="text" class="form-control" data-img-caption placeholder="Để trống nếu không cần"></div>
          <div class="form-group"><label class="form-label">Kích thước</label>
            <select class="form-control" data-img-size>
              <option value="rich-figure-sm">Nhỏ</option>
              <option value="rich-figure-md" selected>Vừa</option>
              <option value="rich-figure-lg">Lớn</option>
              <option value="rich-figure-full">Toàn khung</option>
            </select></div>
          <div class="form-group"><label class="form-label">Căn lề</label>
            <select class="form-control" data-img-align>
              <option value="rich-figure-center" selected>Giữa</option>
              <option value="rich-figure-left">Trái (chữ chạy bên cạnh)</option>
              <option value="rich-figure-right">Phải (chữ chạy bên cạnh)</option>
              <option value="rich-figure-full">Full ngang</option>
            </select></div>
        </div>
        <p class="form-hint" data-img-status style="margin-top:10px;"></p>
        <div style="margin-top:12px;display:flex;gap:10px;">
          <button type="button" class="btn btn-primary" data-img-insert disabled>Chèn ảnh</button>
          <button type="button" class="btn btn-outline" data-img-cancel>Hủy</button>
        </div>`);

      let chosen = null;
      const status = body.querySelector('[data-img-status]');
      const insertBtn = body.querySelector('[data-img-insert]');
      const choose = (image) => {
        chosen = image;
        insertBtn.disabled = false;
        status.textContent = 'Đã chọn: ' + image.name;
        body.querySelectorAll('.rich-image-thumb').forEach((t) =>
          t.classList.toggle('is-active', t.dataset.name === image.name));
      };

      const loadLibrary = async () => {
        const lib = body.querySelector('[data-img-library]');
        try {
          const res = await fetch(endpoint, { headers: { Accept: 'application/json' } });
          const json = await res.json();
          if (!json.ok) throw new Error(json.error || 'Không tải được thư viện ảnh.');
          if (!json.images.length) { lib.innerHTML = '<em>Chưa có ảnh nào trong uploads/pages/.</em>'; return; }
          lib.innerHTML = json.images.map((img) => `
            <span class="rich-image-item">
              <button type="button" class="rich-image-thumb" data-name="${escapeHTML(img.name)}" title="${escapeHTML(img.name)}">
                <img src="${escapeHTML(img.url)}" alt="" loading="lazy">
              </button>
              <button type="button" class="rich-image-delete" data-delete="${escapeHTML(img.name)}" title="Xóa ảnh">✕</button>
            </span>`).join('');
          lib.querySelectorAll('.rich-image-thumb').forEach((t) => t.addEventListener('click', () => {
            const img = json.images.find((i) => i.name === t.dataset.name);
            if (img) choose(img);
          }));
          lib.querySelectorAll('[data-delete]').forEach((d) => d.addEventListener('click', async () => {
            if (!window.confirm('Xóa ảnh ' + d.dataset.delete + ' khỏi thư viện?')) return;
            const res2 = await fetch(endpoint, {
              method: 'DELETE',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
              body: JSON.stringify({ name: d.dataset.delete }),
            });
            const json2 = await res2.json().catch(() => ({}));
            if (!json2.ok) { status.textContent = json2.error || 'Không xóa được ảnh.'; return; }
            if (chosen && chosen.name === d.dataset.delete) { chosen = null; insertBtn.disabled = true; }
            loadLibrary();
          }));
        } catch (err) {
          lib.innerHTML = '<em>' + escapeHTML(err.message) + '</em>';
        }
      };
      loadLibrary();

      body.querySelector('[data-img-file]').addEventListener('change', async (e) => {
        const file = e.target.files[0];
        if (!file) return;
        status.textContent = 'Đang tải ảnh lên…';
        const formData = new FormData();
        formData.append('image', file);
        formData.append('_csrf', csrf);
        try {
          const res = await fetch(endpoint, { method: 'POST', body: formData });
          const json = await res.json();
          if (!json.ok) throw new Error(json.error || 'Tải ảnh thất bại.');
          choose(json.image);
          loadLibrary();
        } catch (err) {
          status.textContent = err.message;
        }
      });

      body.querySelector('[data-img-cancel]').addEventListener('click', () => { modal.hidden = true; });
      insertBtn.addEventListener('click', () => {
        if (!chosen) return;
        const alt = body.querySelector('[data-img-alt]').value.trim();
        const caption = body.querySelector('[data-img-caption]').value.trim();
        const size = body.querySelector('[data-img-size]').value;
        const align = body.querySelector('[data-img-align]').value;
        const figure = `<figure class="rich-figure ${size} ${align}"><img src="${escapeHTML(chosen.path)}" alt="${escapeHTML(alt)}" loading="lazy">`
          + (caption ? `<figcaption>${escapeHTML(caption)}</figcaption>` : '') + '</figure><p></p>';
        modal.hidden = true;
        insertHTML(figure);
        // Hiển thị đúng đường dẫn trong khung soạn (server sẽ chuẩn hóa khi lưu)
        visual.querySelectorAll('img').forEach((img) => {
          if (img.getAttribute('src') === chosen.path) img.src = chosen.url;
        });
        syncToTextarea();
      });
    }

    loadFromTextarea();
    syncToTextarea();
  });
})();
