/* Templato admin: repeaters, lists, uploads, slug helper, Markdown preview, confirmations. */
(function () {
  'use strict'
  var doc = document
  var $ = function (s, el) { return (el || doc).querySelector(s) }
  var $$ = function (s, el) { return Array.prototype.slice.call((el || doc).querySelectorAll(s)) }
  var uid = 0
  var dirty = false

  function post(url, data) {
    return fetch(url, { method: 'POST', headers: { 'X-CSRF': window.CSRF }, body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'Xato'); return j }) })
  }

  /* Repeaters (lists of groups) and simple lists share the item tools */
  function addItem(box) {
    var tpl = $(':scope > template', box)
    var holder = $(':scope > .rep-items, :scope > .list > .list-items', box) || $(':scope > .list-items', box)
    var html = tpl.innerHTML
    var ph = box.dataset.ph
    if (ph) html = html.split(ph).join('n' + Date.now().toString(36) + (uid++))
    var wrap = doc.createElement('div')
    wrap.innerHTML = html
    var el = wrap.firstElementChild
    holder.appendChild(el)
    if (el.classList.contains('rep-item')) el.classList.add('open')
    var first = $('input:not([type=hidden]), textarea, select', el)
    if (first && first.type !== 'file') first.focus()
    dirty = true
    return el
  }

  doc.addEventListener('click', function (e) {
    var t = e.target.closest('button')
    if (!t) return
    if (t.classList.contains('add')) {
      var box = t.closest('.repeater') || t.closest('.list')
      if (box.classList.contains('list')) {
        var tpl = $(':scope > template', box), holder = $(':scope > .list-items', box)
        var w = doc.createElement('div'); w.innerHTML = tpl.innerHTML
        var el = w.firstElementChild; holder.appendChild(el)
        var inp = $('input[type=text], textarea, select', el); if (inp) inp.focus()
        var file = $('input[type=file]', el); if (file && !inp) file.click()
        dirty = true
      } else addItem(box)
      return
    }
    var item = t.closest('.rep-item, .li')
    if (item && t.classList.contains('del')) {
      if (item.classList.contains('rep-item') && !confirm('Bu elementni o\'chirasizmi?')) return
      item.remove(); dirty = true; return
    }
    if (item && t.classList.contains('up')) { var p = item.previousElementSibling; if (p) item.parentNode.insertBefore(item, p); dirty = true; return }
    if (item && t.classList.contains('down')) { var n = item.nextElementSibling; if (n) item.parentNode.insertBefore(n, item); dirty = true; return }
    if (t.classList.contains('rep-toggle')) { t.closest('.rep-item').classList.toggle('open'); return }
    if (t.classList.contains('clear')) {
      var m = t.closest('.media'); setMedia(m, ''); dirty = true; return
    }
    if (t.dataset.md) {
      var field = t.closest('.field'), ta = $('textarea', field), pv = $('.md-preview', field)
      $$('.md-tabs button', field).forEach(function (b) { b.classList.toggle('on', b === t) })
      if (t.dataset.md === 'preview') {
        var fd = new FormData(); fd.append('body', ta.value)
        pv.innerHTML = '<p class="muted">Yuklanmoqda…</p>'
        post('/admin/preview', fd).then(function (j) { pv.innerHTML = j.html || '<p class="muted">Matn bo\'sh.</p>' })
        ta.hidden = true; pv.hidden = false
      } else { ta.hidden = false; pv.hidden = true; ta.focus() }
    }
  })

  /* Keep the repeater item title in sync with its title field */
  doc.addEventListener('input', function (e) {
    dirty = true
    var body = e.target.closest('.rep-b')
    if (body && body.dataset.titleField && e.target.name && e.target.name.slice(-(body.dataset.titleField.length + 2)) === '[' + body.dataset.titleField + ']') {
      var btn = $('.rep-toggle', body.parentNode)
      if (btn && e.target.closest('.rep-b') === body) btn.textContent = e.target.value || btn.textContent
    }
  })
  doc.addEventListener('change', function () { dirty = true })

  /* Media upload */
  function setMedia(m, path) {
    var input = $('input[type=hidden]', m), img = $('.pv img, .pv video', m), empty = $('.pv .empty', m), small = $('.path', m)
    if (input) input.value = path
    if (img) { img.src = path; img.hidden = !path }
    if (empty) empty.hidden = !!path
    if (small) small.textContent = path
  }
  doc.addEventListener('change', function (e) {
    var input = e.target
    if (input.type !== 'file' || !input.files || !input.files[0]) return
    var m = input.closest('.media'), state = $('.up-state', m)
    var fd = new FormData()
    fd.append('file', input.files[0]); fd.append('kind', m.dataset.kind)
    state.textContent = 'Yuklanmoqda…'; state.className = 'up-state'
    m.classList.add('busy')
    post('/admin/upload', fd).then(function (j) {
      state.textContent = ''
      if (m.classList.contains('insert')) {
        var ta = $('textarea.md', m.closest('.field'))
        var snippet = '\n![](' + j.path + ')\n'
        var pos = ta.selectionStart || ta.value.length
        ta.value = ta.value.slice(0, pos) + snippet + ta.value.slice(pos)
        state.textContent = 'Rasm matnga qo\'shildi.'
      } else setMedia(m, j.path)
      dirty = true
    }).catch(function (err) {
      state.textContent = err.message; state.className = 'up-state bad'
    }).then(function () { m.classList.remove('busy'); input.value = '' })
  })

  /* Slug: filled from the name/title until edited by hand */
  $$('input[data-slug-from]').forEach(function (slug) {
    var form = slug.form, src = form && $('input[name="f[' + slug.dataset.slugFrom + ']"]', form)
    if (!src) return
    var auto = slug.value === ''
    var make = function (s) {
      var map = { 'ʻ': '', 'ʼ': '', "'": '', 'ў': 'o', 'қ': 'q', 'ғ': 'g', 'ҳ': 'h' }
      return s.toLowerCase().replace(/[ʻʼ'ўқғҳ]/g, function (c) { return map[c] || '' })
        .normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100)
    }
    src.addEventListener('input', function () { if (auto) slug.value = make(src.value) })
    slug.addEventListener('input', function () { auto = slug.value === ''; slug.value = slug.value.toLowerCase() })
  })

  /* Confirm destructive actions */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); else dirty = false })
  })

  /* Warn before leaving with unsaved changes */
  $$('form.edit').forEach(function (f) { f.addEventListener('submit', function () { dirty = false }) })
  addEventListener('beforeunload', function (e) { if (dirty && $('form.edit')) { e.preventDefault(); e.returnValue = '' } })

  /* Open repeater items that contain errors, and scroll to the first error */
  $$('.has-err').forEach(function (f) { var it = f.closest('.rep-item'); while (it) { it.classList.add('open'); it = it.parentNode.closest('.rep-item') } })
  var firstErr = $('.has-err')
  if (firstErr) firstErr.scrollIntoView({ block: 'center' })
})()
