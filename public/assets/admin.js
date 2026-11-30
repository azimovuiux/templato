/* Templato admin behaviour: drag-and-drop ordering, uploads with progress, repeaters, lists,
   bulk selection, filters, chart hover, toasts, Ctrl+S, unsaved-changes warning. No libraries. */
(function () {
  'use strict'
  var doc = document
  var $ = function (s, el) { return (el || doc).querySelector(s) }
  var $$ = function (s, el) { return Array.prototype.slice.call((el || doc).querySelectorAll(s)) }
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches
  var uid = 0
  var dirty = false

  /* ---------- Helpers ---------- */
  function toast(msg, kind) {
    var box = $('.toasts'); if (!box) return
    var t = doc.createElement('div')
    t.className = 'toast' + (kind === 'err' ? ' err' : '')
    t.setAttribute('role', 'status')
    t.textContent = msg
    box.appendChild(t)
    setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove() }, 300) }, kind === 'err' ? 6000 : 3200)
  }
  $$('.toasts .toast').forEach(function (t) { setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove() }, 300) }, t.classList.contains('err') ? 7000 : 3500) })

  function postJSON(url, data) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF': window.CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(data) })
      .then(function (r) { return r.json().catch(function () { return {} }).then(function (j) { if (!r.ok) throw new Error(j.error || 'Xato (' + r.status + ')'); return j }) })
  }

  /** Upload one file with progress. Resolves with the stored path. */
  function upload(file, kind, onProgress) {
    return new Promise(function (resolve, reject) {
      var fd = new FormData(); fd.append('file', file); fd.append('kind', kind)
      var x = new XMLHttpRequest()
      x.open('POST', '/admin/upload')
      x.setRequestHeader('X-CSRF', window.CSRF)
      x.setRequestHeader('Accept', 'application/json')
      x.upload.onprogress = function (e) { if (e.lengthComputable && onProgress) onProgress(e.loaded / e.total) }
      x.onload = function () {
        var j = {}; try { j = JSON.parse(x.responseText) } catch (e) {}
        if (x.status >= 200 && x.status < 300 && j.path) resolve(j.path)
        else reject(new Error(j.error || (x.status === 413 ? 'Fayl serverning yuklash chegarasidan katta.' : 'Yuklashda xato (' + x.status + ')')))
      }
      x.onerror = function () { reject(new Error('Tarmoq xatosi')) }
      x.send(fd)
    })
  }

  function kindOf(file) { return /^video\//.test(file.type) ? 'video' : 'image' }

  /* ---------- Mobile navigation ---------- */
  var navBtn = $('[data-nav-toggle]')
  if (navBtn) {
    navBtn.addEventListener('click', function () { doc.body.classList.toggle('nav-open') })
    doc.addEventListener('click', function (e) { if (doc.body.classList.contains('nav-open') && !e.target.closest('.side') && !e.target.closest('[data-nav-toggle]')) doc.body.classList.remove('nav-open') })
  }

  /* ---------- Sortable (drag and drop with FLIP animation) ---------- */
  function flip(container, fn) {
    var items = Array.prototype.slice.call(container.children)
    var first = new Map(items.map(function (el) { return [el, el.getBoundingClientRect()] }))
    fn()
    if (reduce) return
    items.forEach(function (el) {
      if (el.classList.contains('dragging')) return
      var a = first.get(el), b = el.getBoundingClientRect()
      var dx = a.left - b.left, dy = a.top - b.top
      if (!dx && !dy) return
      el.style.transition = 'none'
      el.style.transform = 'translate(' + dx + 'px,' + dy + 'px)'
      requestAnimationFrame(function () {
        el.style.transition = 'transform .22s cubic-bezier(.2,.8,.2,1)'
        el.style.transform = ''
      })
    })
  }

  function sortableItem(target) {
    var c = target.closest('[data-sortable]')
    if (!c) return null
    var item = target
    while (item && item.parentElement !== c) item = item.parentElement
    return item ? { item: item, container: c } : null
  }

  doc.addEventListener('pointerdown', function (e) {
    if (e.button !== 0) return
    var found = sortableItem(e.target)
    if (!found) return
    var hasGrip = !!$(':scope > .grip, :scope > .rep-h > .grip', found.item) || found.item.classList.contains('trow')
    if (hasGrip && !e.target.closest('.grip')) return
    if (!hasGrip && e.target.closest('input,textarea,select,button,label')) return
    startDrag(e, found.item, found.container, !hasGrip)
  })

  function startDrag(e, item, container, needsMove) {
    var startX = e.clientX, startY = e.clientY, active = false, ph, offX, offY, rect, origin = container, originNext = item.nextElementSibling
    var group = container.dataset.group
    function begin() {
      active = true
      rect = item.getBoundingClientRect()
      offX = startX - rect.left; offY = startY - rect.top
      ph = item.cloneNode(true); ph.classList.add('drag-ph'); ph.removeAttribute('data-id')
      ph.style.height = rect.height + 'px'
      item.parentNode.insertBefore(ph, item)
      item.classList.add('dragging')
      item.style.width = rect.width + 'px'; item.style.height = rect.height + 'px'
      item.style.position = 'fixed'; item.style.left = rect.left + 'px'; item.style.top = rect.top + 'px'; item.style.margin = '0'
      doc.body.classList.add('is-dragging')
    }
    function move(ev) {
      if (!active) {
        if (Math.abs(ev.clientX - startX) + Math.abs(ev.clientY - startY) < (needsMove ? 6 : 2)) return
        begin()
      }
      ev.preventDefault()
      item.style.left = (ev.clientX - offX) + 'px'; item.style.top = (ev.clientY - offY) + 'px'
      // Which container is under the pointer (same group only)
      item.style.pointerEvents = 'none'
      var under = doc.elementFromPoint(ev.clientX, ev.clientY)
      item.style.pointerEvents = ''
      var target = under && under.closest('[data-sortable]')
      if (!target || (target !== container && (!group || target.dataset.group !== group))) target = container
      $$('.drop-target').forEach(function (x) { if (x !== target) x.classList.remove('drop-target') })
      if (target !== origin) target.classList.add('drop-target')
      var siblings = Array.prototype.slice.call(target.children).filter(function (x) { return x !== item && x !== ph })
      var before = null
      for (var i = 0; i < siblings.length; i++) {
        var r = siblings[i].getBoundingClientRect()
        var grid = getComputedStyle(target).display === 'grid'
        var mid = grid ? (ev.clientY < r.bottom && ev.clientX < r.left + r.width / 2 && ev.clientY > r.top) || ev.clientY < r.top : ev.clientY < r.top + r.height / 2
        if (mid) { before = siblings[i]; break }
      }
      if ((before && ph.nextElementSibling !== before) || (!before && ph !== target.lastElementChild) || ph.parentNode !== target) {
        flip(target, function () { target.insertBefore(ph, before) })
        container = target
      }
      // Auto-scroll near the window edges
      if (ev.clientY < 60) scrollBy(0, -12); else if (ev.clientY > innerHeight - 60) scrollBy(0, 12)
    }
    function up() {
      doc.removeEventListener('pointermove', move)
      doc.removeEventListener('pointerup', up)
      doc.removeEventListener('pointercancel', up)
      if (!active) return
      var to = ph.getBoundingClientRect()
      item.style.transition = reduce ? '' : 'left .16s ease, top .16s ease'
      item.style.left = to.left + 'px'; item.style.top = to.top + 'px'
      setTimeout(function () {
        ph.parentNode.insertBefore(item, ph); ph.remove()
        item.classList.remove('dragging')
        item.removeAttribute('style')
        doc.body.classList.remove('is-dragging')
        $$('.drop-target').forEach(function (x) { x.classList.remove('drop-target') })
        if (origin !== container || item.nextElementSibling !== originNext) dropped(item, origin, container)
      }, reduce ? 0 : 170)
      // A drag must not also count as a click on a link
      var stopClick = function (ev) { ev.preventDefault(); ev.stopPropagation() }
      doc.addEventListener('click', stopClick, true)
      setTimeout(function () { doc.removeEventListener('click', stopClick, true) }, 60)
    }
    doc.addEventListener('pointermove', move, { passive: false })
    doc.addEventListener('pointerup', up)
    doc.addEventListener('pointercancel', up)
  }

  function dropped(item, from, to) {
    var url = to.dataset.save
    if (!url) { dirty = true; return }
    var ids = Array.prototype.slice.call(to.children).map(function (x) { return x.dataset.id }).filter(Boolean)
    var payload = { ids: ids }
    var col = to.closest('[data-status]')
    if (col) { payload.id = item.dataset.id; payload.status = col.dataset.status }
    postJSON(url, payload).then(function () {
      item.classList.add('saved-flash'); setTimeout(function () { item.classList.remove('saved-flash') }, 1200)
      if (col) { updateCounts(); toast('Holat o\'zgardi') } else toast('Tartib saqlandi')
    }).catch(function (err) { toast(err.message, 'err') })
  }

  function updateCounts() {
    $$('.kcol').forEach(function (c) { var n = $('.kcount', c); if (n) n.textContent = $$('.kcard', c).length })
  }

  /* ---------- Repeaters and lists ---------- */
  function cloneTemplate(box) {
    var tpl = $(':scope > template', box)
    var html = tpl.innerHTML
    var ph = box.dataset.ph
    if (ph) html = html.split(ph).join('n' + Date.now().toString(36) + (uid++))
    var w = doc.createElement('div'); w.innerHTML = html
    return w.firstElementChild
  }

  doc.addEventListener('click', function (e) {
    var t = e.target.closest('button')
    if (!t) return
    if (t.classList.contains('add')) {
      var box = t.closest('.repeater') || t.closest('.list')
      var holder = $(':scope > .rep-items', box) || $(':scope > .list-items', box)
      var el = cloneTemplate(box.classList.contains('repeater') ? box : box)
      flip(holder, function () { holder.appendChild(el) })
      if (el.classList.contains('rep-item')) el.classList.add('open')
      var first = $('input[type=text], textarea, select', el); if (first) first.focus()
      dirty = true
      return
    }
    var item = t.closest('.rep-item, .li')
    if (item && t.classList.contains('del')) {
      if (item.classList.contains('rep-item') && !confirm('Bu elementni o\'chirasizmi?')) return
      var parent = item.parentNode
      flip(parent, function () { item.remove() }); dirty = true; return
    }
    if (item && (t.classList.contains('up') || t.classList.contains('down'))) {
      var p = item.parentNode
      flip(p, function () {
        if (t.classList.contains('up') && item.previousElementSibling) p.insertBefore(item, item.previousElementSibling)
        if (t.classList.contains('down') && item.nextElementSibling) p.insertBefore(item.nextElementSibling, item)
      })
      dirty = true; return
    }
    if (t.classList.contains('rep-toggle')) { t.closest('.rep-item').classList.toggle('open'); return }
    if (t.classList.contains('clear')) { setMedia(t.closest('.media'), ''); dirty = true; return }
    if (t.dataset.md) {
      var field = t.closest('.field'), ta = $('textarea', field), pv = $('.md-preview', field)
      $$('.md-tabs button', field).forEach(function (b) { b.classList.toggle('on', b === t) })
      if (t.dataset.md === 'preview') {
        var fd = new FormData(); fd.append('body', ta.value)
        pv.innerHTML = '<p class="muted">Yuklanmoqda…</p>'
        fetch('/admin/preview', { method: 'POST', headers: { 'X-CSRF': window.CSRF }, body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json() }).then(function (j) { pv.innerHTML = j.html || '<p class="muted">Matn bo\'sh.</p>' })
        ta.hidden = true; pv.hidden = false
      } else { ta.hidden = false; pv.hidden = true; ta.focus() }
    }
  })

  /* ---------- Media fields ---------- */
  function setMedia(m, path) {
    var input = $('input[type=hidden]', m), img = $('.pv img, .pv video', m), empty = $('.pv .empty', m), small = $('.path', m)
    if (input) input.value = path
    if (img) { img.src = path; img.hidden = !path }
    if (empty) empty.hidden = !!path
    if (small) small.textContent = path
    if (input) input.dispatchEvent(new Event('change', { bubbles: true }))
  }

  function uploadInto(m, file) {
    var state = $('.up-state', m), pv = $('.pv', m)
    var bar = null
    if (pv) { bar = doc.createElement('span'); bar.className = 'pct'; bar.innerHTML = '<i></i>'; pv.appendChild(bar) }
    state.textContent = 'Yuklanmoqda…'; state.className = 'up-state'
    m.classList.add('busy')
    return upload(file, m.dataset.kind, function (p) { if (bar) bar.firstChild.style.width = Math.round(p * 100) + '%' })
      .then(function (path) {
        state.textContent = ''
        if (m.classList.contains('insert')) {
          var ta = $('textarea.md', m.closest('.field'))
          var snippet = '\n![](' + path + ')\n', pos = ta.selectionStart || ta.value.length
          ta.value = ta.value.slice(0, pos) + snippet + ta.value.slice(pos)
          state.textContent = 'Rasm matnga qo\'shildi.'
        } else setMedia(m, path)
        dirty = true
      })
      .catch(function (err) { state.textContent = err.message; state.className = 'up-state bad'; toast(err.message, 'err') })
      .then(function () { m.classList.remove('busy'); if (bar) bar.remove() })
  }

  /* Several images into an image list, with one progress row per file */
  function uploadMany(list, files) {
    var holder = $('.list-items', list), progress = $('.dz-progress', list)
    files = files.filter(function (f) { return /^image\//.test(f.type) })
    if (!files.length) { toast('Faqat rasm fayllari.', 'err'); return }
    var queue = files.slice(), running = 0
    function next() {
      if (!queue.length) return
      var file = queue.shift(); running++
      var row = doc.createElement('div'); row.className = 'upl'
      row.innerHTML = '<span></span><span class="bar-p"><i></i></span>'
      row.firstChild.textContent = file.name
      progress.appendChild(row)
      upload(file, 'image', function (p) { row.querySelector('i').style.width = Math.round(p * 100) + '%' })
        .then(function (path) {
          var el = cloneTemplate(list)
          setMedia($('.media', el), path)
          flip(holder, function () { holder.appendChild(el) })
          row.remove(); dirty = true
        })
        .catch(function (err) { row.classList.add('err'); row.firstChild.textContent = file.name + ': ' + err.message })
        .then(function () { running--; next() })
    }
    for (var k = 0; k < 3; k++) next()
  }

  doc.addEventListener('change', function (e) {
    var input = e.target
    if (input.type !== 'file' || !input.files || !input.files.length) return
    var files = Array.prototype.slice.call(input.files)
    if (input.closest('[data-quick-create]')) { quickCreate(input.closest('[data-quick-create]'), files); input.value = ''; return }
    if (input.closest('[data-drop-images]')) { uploadMany(input.closest('[data-drop-images]'), files); input.value = ''; return }
    if (input.hasAttribute('data-filename')) { showFileName(input); return }
    var m = input.closest('.media')
    if (m) { uploadInto(m, files[0]).then(function () { input.value = '' }) }
  })

  function showFileName(input) {
    var dz = input.closest('.dropzone')
    if (!dz || !input.files.length) return
    dz.classList.add('has-file')
    var b = $('b', dz); if (b) b.textContent = input.files[0].name
  }

  /* Drag files from the desktop onto media fields, image lists and dropzones */
  var dragDepth = 0
  doc.addEventListener('dragover', function (e) {
    if (!e.dataTransfer || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') < 0) return
    var zone = e.target.closest('.media:not(.insert), [data-drop-images], .dropzone')
    e.preventDefault()
    $$('.over').forEach(function (x) { if (x !== zone) x.classList.remove('over') })
    if (zone) { zone.classList.add('over'); e.dataTransfer.dropEffect = 'copy' } else e.dataTransfer.dropEffect = 'none'
  })
  doc.addEventListener('dragleave', function (e) { if (!e.relatedTarget) $$('.over').forEach(function (x) { x.classList.remove('over') }) })
  doc.addEventListener('drop', function (e) {
    if (!e.dataTransfer || !e.dataTransfer.files.length) return
    e.preventDefault()
    $$('.over').forEach(function (x) { x.classList.remove('over') })
    var files = Array.prototype.slice.call(e.dataTransfer.files)
    var q = e.target.closest('[data-quick-create]'); if (q) { quickCreate(q, files); return }
    var list = e.target.closest('[data-drop-images]'); if (list) { uploadMany(list, files); return }
    var m = e.target.closest('.media:not(.insert)')
    if (m) {
      var f = files[0]
      if (kindOf(f) !== m.dataset.kind) { toast(m.dataset.kind === 'video' ? 'Bu yerga video kerak.' : 'Bu yerga rasm kerak.', 'err'); return }
      uploadInto(m, f); return
    }
    var dz = e.target.closest('.dropzone')
    var input = dz && $('input[type=file]', dz)
    if (input) {
      var dt = new DataTransfer(); dt.items.add(files[0]); input.files = dt.files
      showFileName(input)
    }
  })

  /* Quick create: upload covers, then make one draft template per image */
  function quickCreate(zone, files) {
    files = files.filter(function (f) { return /^image\//.test(f.type) })
    if (!files.length) { toast('Rasm fayllarini tashlang.', 'err'); return }
    var progress = $('.dz-progress', zone), paths = [], done = 0
    zone.classList.add('busy')
    var queue = files.slice()
    function next() {
      if (!queue.length) return
      var file = queue.shift()
      var row = doc.createElement('div'); row.className = 'upl'
      row.innerHTML = '<span></span><span class="bar-p"><i></i></span>'; row.firstChild.textContent = file.name
      progress.appendChild(row)
      upload(file, 'image', function (p) { row.querySelector('i').style.width = Math.round(p * 100) + '%' })
        .then(function (path) { paths.push(path) })
        .catch(function (err) { row.classList.add('err'); row.firstChild.textContent = file.name + ': ' + err.message })
        .then(function () {
          done++
          if (done === files.length) {
            if (!paths.length) { zone.classList.remove('busy'); return }
            postJSON('/admin/templates/quick', { images: paths }).then(function () { location.reload() }).catch(function (err) { toast(err.message, 'err') })
          } else next()
        })
    }
    for (var k = 0; k < 3; k++) next()
  }
  $$('[data-quick-create]').forEach(function (z) {
    z.addEventListener('click', function (e) { if (!e.target.closest('input')) $('input[type=file]', z).click() })
    z.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('input[type=file]', z).click() } })
  })

  /* ---------- Forms ---------- */
  doc.addEventListener('input', function (e) {
    if (e.target.closest('form.edit')) dirty = true
    var body = e.target.closest('.rep-b')
    if (body && body.dataset.titleField && e.target.name && e.target.name.slice(-(body.dataset.titleField.length + 2)) === '[' + body.dataset.titleField + ']') {
      var btn = $(':scope > .rep-h .rep-toggle', body.parentNode)
      if (btn && e.target.value) btn.textContent = e.target.value
    }
    if (e.target.dataset.max) counter(e.target)
  })
  doc.addEventListener('change', function (e) { if (e.target.closest('form.edit')) dirty = true })

  function counter(el) {
    var c = el.nextElementSibling
    if (!c || !c.classList.contains('counter')) { c = doc.createElement('div'); c.className = 'counter'; el.after(c) }
    var n = el.value.length, max = +el.dataset.max
    c.textContent = n + ' / ' + max
    c.classList.toggle('over', n > max)
  }
  $$('[data-max]').forEach(counter)

  /* Slug follows the name/title until it is edited by hand */
  $$('input[data-slug-from]').forEach(function (slug) {
    var src = slug.form && $('input[name="f[' + slug.dataset.slugFrom + ']"]', slug.form)
    if (!src) return
    var auto = slug.value === ''
    var make = function (s) {
      return s.toLowerCase().replace(/[ʻʼ'‘’]/g, '').normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100)
    }
    src.addEventListener('input', function () { if (auto) slug.value = make(src.value) })
    slug.addEventListener('input', function () { auto = slug.value === ''; slug.value = slug.value.toLowerCase() })
  })

  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); else dirty = false })
  })
  /* Template picker: current choice as a card, click opens a searchable grid */
  $$('[data-tpick]').forEach(function (pk) {
    var input = $('input[type=hidden]', pk), cur = $('.tp-cur', pk), panel = $('.tp-panel', pk), q = $('.tp-q', pk), none = $('.tp-none', pk)
    var tiles = $$('.tp-tile', pk)
    function open(on) {
      panel.hidden = !on; cur.setAttribute('aria-expanded', on ? 'true' : 'false')
      if (on) { q.value = ''; filter(); q.focus({ preventScroll: true }); var sel = $('.tp-tile.on', pk); if (sel) sel.scrollIntoView({ block: 'nearest' }) }
    }
    function filter() {
      var term = q.value.trim().toLowerCase(), shown = 0
      tiles.forEach(function (t) { var ok = !term || t.dataset.q.indexOf(term) > -1; t.hidden = !ok; if (ok) shown++ })
      none.hidden = shown > 0
    }
    cur.addEventListener('click', function () { open(panel.hidden) })
    q.addEventListener('input', filter)
    q.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); open(false); cur.focus() }
      if (e.key === 'Enter') { e.preventDefault(); var first = tiles.filter(function (t) { return !t.hidden })[0]; if (first) first.click() }
    })
    tiles.forEach(function (t) {
      t.addEventListener('click', function () {
        tiles.forEach(function (x) { x.classList.toggle('on', x === t) })
        input.value = t.dataset.slug
        var box = $('.tp-img', cur), img = t.dataset.img
        box.textContent = ''
        if (img) { var im = doc.createElement('img'); im.alt = ''; im.src = img; box.appendChild(im) }
        $('.tp-t b', cur).textContent = t.dataset.name
        $('.tp-t small', cur).textContent = $('.tp-t small', t).textContent || 'Template'
        open(false)
        input.dispatchEvent(new Event('change', { bubbles: true }))
      })
    })
    doc.addEventListener('click', function (e) { if (!panel.hidden && !pk.contains(e.target)) open(false) })
  })

  /* Hero preview: uploaded video > uploaded image > the chosen template's image */
  $$('[data-hero-preview]').forEach(function (pv) {
    var form = pv.closest('form'), img = $('img', pv), vid = $('video', pv), src = $('.hpv-src', pv), title = $('.hpv-title', pv)
    function val(n) { var el = form.querySelector('[name="f[hero][' + n + ']"]'); return el ? el.value.trim() : '' }
    function render() {
      var own = val('image'), video = val('video'), slug = val('featured')
      var tile = null
      $$('.tp-tile', form).forEach(function (t) { if (t.dataset.slug === slug && t.closest('[data-tpick]').querySelector('input[name="f[hero][featured]"]')) tile = t })
      var tplImg = tile ? tile.dataset.img : '', name = tile ? tile.dataset.name : ''
      var still = own || tplImg
      img.hidden = !still
      if (still && img.getAttribute('src') !== still) img.src = still
      if (video) { if (vid.getAttribute('src') !== video) vid.src = video; vid.hidden = false; var pr = vid.play(); if (pr) pr.catch(function () {}) }
      else if (!vid.hidden) { vid.pause(); vid.hidden = true }
      title.textContent = (val('line1') + '\n' + val('line2')).trim()
      var what = video ? 'siz yuklagan video' : own ? 'siz yuklagan rasm' : tplImg ? '"' + name + '" template\'ining rasmi' : ''
      src.textContent = what ? 'Hero\'da: ' : 'Template tanlang yoki rasm yuklang.'
      if (what) { var bb = doc.createElement('b'); bb.textContent = what; src.appendChild(bb) }
    }
    form.addEventListener('change', render); form.addEventListener('input', render)
    render()
  })

  /* Section editor: the real site, scaled down and scrolled to this section */
  $$('[data-site-preview]').forEach(function (box) {
    var frame = $('iframe', box), sel = box.dataset.sitePreview
    function fit() { frame.style.transform = 'scale(' + box.clientWidth / 1440 + ')' }
    fit(); addEventListener('resize', fit)
    frame.addEventListener('load', function () {
      try {
        var d = frame.contentDocument, el = d.querySelector(sel)
        d.documentElement.classList.add('in-admin-pv')
        if (el) {
          var y = el.getBoundingClientRect().top + frame.contentWindow.scrollY - 24
          frame.contentWindow.scrollTo(0, Math.max(0, y))
        }
      } catch (err) {}
      setTimeout(function () { box.classList.add('ok') }, 900)
    })
  })

  /* Import file goes up in 1 MB pieces, so the server's PHP upload limit never blocks it */
  $$('form[data-chunked-import]').forEach(function (f) {
    var input = $('input[type=file]', f), progress = $('.dz-progress', f), btn = $('button[type=submit]', f)
    f.addEventListener('submit', function (e) {
      var file = input.files && input.files[0]
      if (!file || !window.Blob || !Blob.prototype.slice) return // plain form post as fallback
      e.preventDefault(); e.stopImmediatePropagation()
      var size = 1024 * 1024, total = Math.max(1, Math.ceil(file.size / size)), i = 0
      progress.innerHTML = '<div class="upl"><span></span><span class="bar-p"><i></i></span></div>'
      var label = progress.querySelector('span'), bar = progress.querySelector('i')
      label.textContent = file.name
      btn.disabled = true; btn.classList.add('busy')
      function fail(msg) {
        btn.disabled = false; btn.classList.remove('busy')
        progress.firstChild.classList.add('err'); label.textContent = file.name + ': ' + msg; toast(msg, 'err')
      }
      function send(tries) {
        var fd = new FormData()
        fd.append('chunk', file.slice(i * size, (i + 1) * size), 'chunk')
        fd.append('name', file.name); fd.append('index', i); fd.append('total', total)
        var x = new XMLHttpRequest()
        x.open('POST', '/admin/templates/import/chunk')
        x.setRequestHeader('X-CSRF', window.CSRF); x.setRequestHeader('Accept', 'application/json')
        x.upload.onprogress = function (ev) { if (ev.lengthComputable) bar.style.width = Math.round((i + ev.loaded / ev.total) / total * 100) + '%' }
        x.onload = function () {
          var j = {}; try { j = JSON.parse(x.responseText) } catch (err) {}
          if (x.status >= 200 && x.status < 300 && j.ok) {
            i++; bar.style.width = Math.round(i / total * 100) + '%'
            if (j.redirect) { label.textContent = file.name + ': o\'qildi'; location.href = j.redirect; return }
            if (i === total - 1) label.textContent = file.name + ': fayl o\'qilmoqda…'
            send(0)
          } else if (x.status >= 500 && tries < 2) setTimeout(function () { send(tries + 1) }, 800)
          else fail(j.error || 'Yuklashda xato (' + x.status + ')')
        }
        x.onerror = function () { if (tries < 2) setTimeout(function () { send(tries + 1) }, 1200); else fail('Tarmoq xatosi') }
        x.send(fd)
      }
      send(0)
    })
  })
  $$('form[data-busy]').forEach(function (f) {
    f.addEventListener('submit', function () {
      $$('button[type=submit]', f).forEach(function (b) { b.classList.add('busy'); b.lastChild.textContent = ' ' + f.dataset.busy })
    })
  })
  $$('form.edit').forEach(function (f) { f.addEventListener('submit', function () { dirty = false; $$('.bar button[type=submit], .ph-a button[type=submit]').forEach(function (b) { b.classList.add('busy') }) }) })
  addEventListener('beforeunload', function (e) { if (dirty && $('form.edit')) { e.preventDefault(); e.returnValue = '' } })

  /* Ctrl/Cmd + S saves the edit form */
  doc.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
      var f = $('form.edit'); if (!f) return
      e.preventDefault(); dirty = false
      if (f.requestSubmit) f.requestSubmit(); else f.submit()
    }
  })

  /* Open folded sections and repeater items with errors, scroll to the first one */
  $$('.has-err').forEach(function (f) {
    var it = f.closest('.rep-item'); while (it) { it.classList.add('open'); it = it.parentNode.closest('.rep-item') }
    var d = f.closest('details'); if (d) d.open = true
  })
  var firstErr = $('.has-err'); if (firstErr) firstErr.scrollIntoView({ block: 'center' })

  /* ---------- Lists: search filter, bulk selection, auto-submitting filters ---------- */
  $$('input[data-filter]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var q = inp.value.trim().toLowerCase()
      $$(inp.dataset.filter).forEach(function (row) { row.hidden = q !== '' && (row.dataset.search || row.textContent.toLowerCase()).indexOf(q) < 0 })
    })
  })

  $$('[data-bulk]').forEach(function (form) {
    var boxes = function () { return $$('input[type=checkbox][form="' + form.id + '"]') }
    var sync = function () {
      var n = boxes().filter(function (b) { return b.checked }).length
      form.classList.toggle('on', n > 0)
      $('.bulk-n', form).textContent = n + ' ta tanlandi'
    }
    doc.addEventListener('change', function (e) { if (e.target.getAttribute('form') === form.id) sync() })
    var all = $('[data-check-all]')
    if (all) all.addEventListener('change', function () { boxes().forEach(function (b) { if (!b.closest('[hidden]')) b.checked = all.checked }); sync() })
    form.addEventListener('submit', function (e) {
      var sel = $('select[name=action]', form)
      if (sel && sel.value === 'delete' && !confirm('Tanlanganlarni o\'chirasizmi?')) e.preventDefault()
    })
  })

  $$('form[data-autosubmit]').forEach(function (f) {
    var t
    f.addEventListener('change', function (e) { if (e.target.type !== 'search') f.submit() })
    f.addEventListener('input', function (e) { if (e.target.type === 'search') { clearTimeout(t); t = setTimeout(function () { f.submit() }, 500) } })
  })

  /* ---------- Chart hover: crosshair snaps to the nearest day, one tooltip lists every series ---------- */
  $$('[data-chart]').forEach(function (box) {
    var d = JSON.parse(box.dataset.chart), svg = $('svg', box), tip = $('.chart-tip', box)
    var L = d.box[0], T = d.box[1], R = d.box[2], B = d.box[3], W = d.box[4], n = d.labels.length
    var ns = 'http://www.w3.org/2000/svg'
    var line = doc.createElementNS(ns, 'line'); line.setAttribute('class', 'xh'); line.setAttribute('y1', T); line.setAttribute('y2', B); line.style.display = 'none'
    svg.appendChild(line)
    var dots = d.series.map(function (s) {
      var c = doc.createElementNS(ns, 'circle'); c.setAttribute('r', 4); c.setAttribute('fill', s.color); c.setAttribute('stroke', '#fff'); c.setAttribute('stroke-width', 2); c.style.display = 'none'
      svg.appendChild(c); return c
    })
    function show(i) {
      var x = n === 1 ? (L + R) / 2 : L + i * (R - L) / (n - 1)
      line.setAttribute('x1', x); line.setAttribute('x2', x); line.style.display = ''
      d.series.forEach(function (s, k) {
        var y = T + (B - T) * (1 - s.values[i] / d.max)
        dots[k].setAttribute('cx', x); dots[k].setAttribute('cy', y); dots[k].style.display = ''
      })
      tip.innerHTML = ''
      var dt = doc.createElement('div'); dt.className = 'tt-d'
      var p = d.labels[i].split('-'); dt.textContent = p[2] + '.' + p[1] + '.' + p[0]
      tip.appendChild(dt)
      d.series.forEach(function (s) {
        var r = doc.createElement('div'); r.className = 'tt-r'
        var k = doc.createElement('i'); k.style.background = s.color
        var b = doc.createElement('b'); b.textContent = Number(s.values[i]).toLocaleString('ru-RU')
        var nm = doc.createElement('span'); nm.textContent = s.name
        r.append(k, b, nm); tip.appendChild(r)
      })
      tip.hidden = false
      var px = x / W * svg.getBoundingClientRect().width
      var left = px + 14; if (left + tip.offsetWidth > box.clientWidth) left = px - tip.offsetWidth - 14
      tip.style.left = Math.max(0, left) + 'px'
    }
    function hide() { line.style.display = 'none'; dots.forEach(function (c) { c.style.display = 'none' }); tip.hidden = true }
    svg.addEventListener('pointermove', function (e) {
      var r = svg.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * W
      var i = n === 1 ? 0 : Math.round((x - L) / (R - L) * (n - 1))
      show(Math.max(0, Math.min(n - 1, i)))
    })
    svg.addEventListener('pointerleave', hide)
    svg.setAttribute('tabindex', '0')
    var ki = n - 1
    svg.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { ki = Math.max(0, ki - 1); show(ki) }
      if (e.key === 'ArrowRight') { ki = Math.min(n - 1, ki + 1); show(ki) }
    })
    svg.addEventListener('focus', function () { show(ki) })
    svg.addEventListener('blur', hide)
  })
})()

/* Login security: captcha refresh, 2FA QR code, copy recovery codes */
;(function () {
  'use strict'
  var doc = document
  doc.addEventListener('click', function (e) {
    var r = e.target.closest('[data-captcha-refresh]')
    if (r) {
      var img = doc.querySelector('[data-captcha]')
      img.src = '/admin/captcha?' + Date.now()
      var inp = doc.getElementById('cap'); if (inp) { inp.value = ''; inp.focus() }
    }
    var c = e.target.closest('[data-copy-codes]')
    if (c) {
      var text = Array.prototype.map.call(doc.querySelectorAll('.rcodes code'), function (x) { return x.textContent }).join('\n')
      navigator.clipboard.writeText('Templato admin zaxira kodlari:\n' + text).then(function () { c.lastChild.textContent = ' Nusxalandi' })
    }
  })
  addEventListener('load', function () {
    var box = doc.querySelector('[data-qr]')
    if (!box || typeof window.qrcode !== 'function') return
    var qr = window.qrcode(0, 'M')
    qr.addData(box.dataset.qr)
    qr.make()
    box.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 3, scalable: true })
  })
})()
