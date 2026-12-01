/* Templato site behaviour. Plain JavaScript port of the original React client components.
   Design rules: no parallax, nothing follows scroll or cursor except the "View" cursor;
   calm motion only; respects prefers-reduced-motion. */
(function () {
  'use strict'
  var doc = document, root = doc.documentElement
  var $ = function (sel, el) { return (el || doc).querySelector(sel) }
  var $$ = function (sel, el) { return Array.prototype.slice.call((el || doc).querySelectorAll(sel)) }
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches
  var lenis = null

  /* Page shell: hero intro (ready -> settled) and scroll reveals for .rv / .clip */
  function pageShell() {
    var route = $('.route')
    if (!route) return
    var go = function () { requestAnimationFrame(function () { route.className = 'route ready' }) }
    var heroImg = $('.hero-fig img', route)
    if (heroImg && !heroImg.complete) {
      heroImg.addEventListener('load', go, { once: true })
      setTimeout(go, 1500)
    } else go()
    setTimeout(function () { route.className = 'route ready settled' }, 2600)

    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target) } })
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' })
    var observe = function () { $$('.rv:not(.in),.clip:not(.in)', route).forEach(function (el) { io.observe(el) }) }
    observe()
    new MutationObserver(observe).observe(route, { childList: true, subtree: true })
  }

  /* Lenis smooth scroll and smooth anchor links */
  function smoothScroll() {
    if (!reduce && window.Lenis) {
      lenis = new window.Lenis({ lerp: 0.12, smoothWheel: true })
      var raf = function (t) { lenis.raf(t); requestAnimationFrame(raf) }
      requestAnimationFrame(raf)
    }
    doc.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[href^="#"]')
      if (!a) return
      var id = a.getAttribute('href')
      var target = id === '#top' ? 0 : (id.length > 1 ? doc.querySelector(id) : null)
      if (target === null) return
      e.preventDefault()
      if (lenis) lenis.scrollTo(target, { offset: id === '#top' ? 0 : -70, duration: 1.6 })
      else if (target === 0) scrollTo({ top: 0, behavior: 'smooth' })
      else target.scrollIntoView({ behavior: 'smooth' })
    })
  }

  /* Mobile menu */
  function menu() {
    var mm = $('#mm')
    if (!mm) return
    var closeBtn = $('.mm .burger', mm)
    var open = false
    var set = function (o) {
      open = o
      root.classList.toggle('lock', o)
      if (lenis) (o ? lenis.stop() : lenis.start())
      mm.classList.toggle('open', o)
      mm.setAttribute('aria-hidden', String(!o))
      $$('.burger[aria-controls="mm"]').forEach(function (b) {
        b.classList.toggle('x', o)
        b.setAttribute('aria-expanded', String(o))
        b.setAttribute('aria-label', o ? 'Close menu' : 'Open menu')
      })
      if (o) setTimeout(function () { closeBtn && closeBtn.focus() }, 300)
    }
    $$('.burger[aria-controls="mm"]').forEach(function (b) { b.addEventListener('click', function () { set(!open) }) })
    closeBtn && closeBtn.addEventListener('click', function () { set(false) })
    $$('a', mm).forEach(function (a) { a.addEventListener('click', function () { set(false) }) })
    addEventListener('keydown', function (e) { if (e.key === 'Escape' && open) set(false) })
    addEventListener('resize', function () { if (innerWidth > 980 && open) set(false) })
  }

  /* Light / dark switch; the choice is remembered */
  function modeToggle() {
    $$('.mode').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var apply = function () {
          root.classList.toggle('lm')
          try { localStorage.setItem('templato-mode', root.classList.contains('lm') ? 'light' : 'dark') } catch (e) {}
        }
        if (doc.startViewTransition && !reduce) doc.startViewTransition(apply)
        else apply()
      })
    })
  }

  /* Glass bar that slides in once the hero has scrolled away */
  function floatingNav() {
    var nav = $('.fnav')
    if (!nav) return
    var tick = false
    var check = function () {
      tick = false
      var hero = $('.hero,.phero')
      nav.classList.toggle('show', scrollY > (hero ? hero.offsetHeight * 0.75 : 200))
    }
    check()
    addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(check) } }, { passive: true })
  }

  /* Footer: its line draws and links rise once it is really visible */
  function footer() {
    var foot = $('#foot'), main = $('main')
    if (!foot || !main) return
    var check = function () {
      if (main.getBoundingClientRect().bottom < innerHeight - foot.offsetHeight * 0.45) foot.classList.add('f-in')
    }
    check()
    addEventListener('scroll', check, { passive: true })
  }

  /* Over [data-cur] the pointer grows into a glass circle with the label, exactly where it is */
  function cardCursor() {
    var cv = $('.cur-view')
    if (!cv || !matchMedia('(hover:hover)').matches) return
    var lab = cv.firstElementChild, mx = -1, my = -1
    var place = function () {
      cv.style.translate = mx + 'px ' + my + 'px'
      var el = mx < 0 ? null : doc.elementFromPoint(mx, my)
      var t = el && el.closest('[data-cur]')
      if (t && lab.textContent !== t.dataset.cur) lab.textContent = t.dataset.cur || ''
      cv.classList.toggle('on', !!t)
    }
    doc.addEventListener('pointermove', function (e) { mx = e.clientX; my = e.clientY; place() }, { passive: true })
    addEventListener('scroll', function () { if (mx >= 0) place() }, { passive: true })
    root.addEventListener('pointerleave', function () { mx = -1; cv.classList.remove('on') })
  }

  /* Hero menu: today's date and the sliding indicator under the hovered item */
  function topBar() {
    var d = new Date()
    $$('.top-r .date').forEach(function (el) {
      el.innerHTML = ''
      el.append(d.toLocaleDateString('en-GB', { weekday: 'long' }), doc.createElement('br'), d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }))
    })
    $$('nav.nav').forEach(function (nav) {
      var ind = $('.ind', nav), active = nav.dataset.active || ''
      var links = $$('a[data-k]', nav)
      var setHot = function (key) {
        var a = null
        links.forEach(function (l) { var on = l.dataset.k === key; l.classList.toggle('hot', on); if (on) a = l })
        if (!a) { ind.style.width = '0px'; return }
        ind.style.left = a.offsetLeft + 'px'
        ind.style.width = a.offsetWidth + 'px'
      }
      links.forEach(function (l) { l.addEventListener('mouseenter', function () { setHot(l.dataset.k) }) })
      nav.addEventListener('mouseleave', function () { setHot(active) })
      setHot(active)
      if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(function () { setHot(active) })
    })
  }

  /* Manifesto: words light up one by one as you scroll */
  function manifesto() {
    var p = $('.mani .big')
    if (!p) return
    var words = Array.prototype.slice.call(p.children), lit = -1, tick = false
    var update = function () {
      tick = false
      var vh = innerHeight, r = p.getBoundingClientRect()
      if (r.top > vh || r.bottom < 0) return
      var n = Math.round(Math.min(1, Math.max(0, (vh * 0.85 - r.top) / (r.height + vh * 0.3))) * words.length)
      if (n === lit) return
      words.forEach(function (w, i) { w.classList.toggle('lit', i < n) })
      lit = n
    }
    update()
    addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(update) } }, { passive: true })
  }

  /* Services accordion: one item open at a time */
  function services() {
    var items = $$('.svc .acc .it')
    items.forEach(function (it) {
      $('.it-h', it).addEventListener('click', function () {
        var wasOpen = it.classList.contains('open')
        items.forEach(function (x) { x.classList.remove('open'); $('.it-h', x).setAttribute('aria-expanded', 'false') })
        if (!wasOpen) { it.classList.add('open'); $('.it-h', it).setAttribute('aria-expanded', 'true') }
      })
    })
  }

  /* Launch timeline: the line fills and each step lights up as you scroll past it */
  function timeline() {
    var tl = $('ol.tl')
    if (!tl) return
    var fill = $('.tl-line span', tl), steps = $$('.tl-step', tl), tick = false
    var update = function () {
      tick = false
      var r = tl.getBoundingClientRect(), mid = innerHeight * 0.55
      fill.style.transform = 'scaleY(' + Math.min(1, Math.max(0, (mid - r.top - 28) / (r.height - 56))) + ')'
      steps.forEach(function (s) { var d = $('.tl-dot', s).getBoundingClientRect(); s.classList.toggle('on', d.top + d.height / 2 < mid) })
    }
    update()
    addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(update) } }, { passive: true })
    addEventListener('resize', update)
  }

  /* Templates catalog: category chips and search */
  function catalog() {
    var bar = $('[data-catalog]')
    if (!bar) return
    var grid = bar.nextElementSibling, cards = $$('.tpl', grid)
    var chips = $$('.chip', bar), input = $('input', bar), count = $('.count', bar)
    var group = 'all', empty = null
    var apply = function () {
      var q = input.value.trim().toLowerCase(), n = 0
      cards.forEach(function (c) {
        var show = (group === 'all' || c.dataset.group === group) && (!q || c.dataset.search.indexOf(q) !== -1)
        c.style.display = show ? '' : 'none'
        if (show) n++
      })
      count.textContent = n + ' template' + (n === 1 ? '' : 's')
      if (!n && !empty) {
        empty = doc.createElement('div')
        empty.className = 'empty'
        empty.append('No template matches that search. ')
        var reset = doc.createElement('button')
        reset.className = 'chip'
        reset.style.marginLeft = '8px'
        reset.textContent = 'Show all'
        reset.addEventListener('click', function () { input.value = ''; setGroup('all') })
        empty.append(reset)
        grid.after(empty)
      } else if (n && empty) { empty.remove(); empty = null }
    }
    var setGroup = function (g) {
      group = g
      chips.forEach(function (c) { var on = c.dataset.group === g; c.classList.toggle('on', on); c.setAttribute('aria-pressed', String(on)) })
      apply()
    }
    chips.forEach(function (c) { c.addEventListener('click', function () { setGroup(c.dataset.group) }) })
    input.addEventListener('input', apply)
    var q0 = new URLSearchParams(location.search).get('q')
    if (q0) { input.value = q0; apply() }
  }

  /* Articles: category chips; "All" shows the newest article large and the rest below */
  function articleList() {
    var bar = $('[data-articles]')
    if (!bar) return
    var feat = $('.feat-art'), cards = $$('.agrid .acard'), chips = $$('.chip', bar)
    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        var cat = chip.dataset.cat
        chips.forEach(function (c) { var on = c === chip; c.classList.toggle('on', on); c.setAttribute('aria-pressed', String(on)) })
        if (feat) feat.style.display = cat === 'All' ? '' : 'none'
        cards.forEach(function (c, i) {
          c.style.display = cat === 'All' ? (i === 0 ? 'none' : '') : (c.dataset.cat === cat ? '' : 'none')
        })
      })
    })
  }

  /* Template gallery: crossfade, arrows, thumbnails, keyboard arrows and swipe */
  function gallery() {
    $$('[data-gallery]').forEach(function (gal) {
      var images = JSON.parse(gal.dataset.gallery), name = gal.dataset.name, n = images.length, i = 0
      var main = $('.gal-main', gal), count = $('.gal-count', gal), thumbs = $$('.gal-thumbs button', gal)
      var btns = $$('.gal-btn', gal), timer = 0
      var gv = $('.gal-v', main)
      if (gv) loopVideo(gv, function () { if (i === 0) main.classList.add('with-video') })
      var syncVideo = function () {
        if (!gv) return
        main.classList.toggle('with-video', i === 0 && !gv.paused)
        if (i === 0 && gv.src && gv.paused) { var p = gv.play(); if (p && p.then) p.then(function () { main.classList.add('with-video') }).catch(function () {}) }
        if (i !== 0) gv.pause()
      }
      var show = function (k) {
        var next = ((k % n) + n) % n
        if (next === i) return
        var cur = $('.gal-cur', main)
        $$('img:not(.gal-cur)', main).forEach(function (x) { x.remove() })
        var prev = doc.createElement('img')
        prev.decoding = 'async'; prev.src = images[i]; prev.alt = ''
        var img = doc.createElement('img')
        img.className = 'gal-cur'; img.decoding = 'async'; img.src = images[next]
        img.alt = name + ' preview ' + (next + 1) + ' of ' + n
        cur.replaceWith(prev)
        prev.after(img)
        i = next
        if (count) count.textContent = (i + 1) + ' / ' + n
        thumbs.forEach(function (t, k2) { t.classList.toggle('on', k2 === i); t.setAttribute('aria-current', String(k2 === i)) })
        syncVideo()
        clearTimeout(timer)
        timer = setTimeout(function () { prev.remove() }, 700)
      }
      if (btns[0]) btns[0].addEventListener('click', function () { show(i - 1) })
      if (btns[1]) btns[1].addEventListener('click', function () { show(i + 1) })
      thumbs.forEach(function (t, k) { t.addEventListener('click', function () { show(k) }) })
      main.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1) })
      var sx = null
      main.addEventListener('pointerdown', function (e) { sx = e.clientX })
      main.addEventListener('pointerup', function (e) {
        if (sx !== null && Math.abs(e.clientX - sx) > 40) show(i + (e.clientX < sx ? 1 : -1))
        sx = null
      })
    })
  }

  /* Videos: only one plays at a time */
  function videos() {
    var current = null
    $$('.vcard').forEach(function (fig) {
      var v = $('video', fig)
      $('.vplay', fig).addEventListener('click', function () {
        if (current && current !== v) current.pause()
        current = v
        fig.classList.add('playing')
        v.controls = true
        v.play().catch(function () {})
      })
      v.addEventListener('ended', function () { fig.classList.remove('playing'); v.controls = false })
    })
  }

  /* Thin bar that fills as you read the article body */
  function readingProgress() {
    var bar = $('.pbar'), body = $('#article-body')
    if (!bar || !body) return
    var update = function () {
      var b = body.getBoundingClientRect()
      bar.style.transform = 'scaleX(' + Math.min(1, Math.max(0, (innerHeight * 0.5 - b.top) / b.height)) + ')'
    }
    update()
    addEventListener('scroll', update, { passive: true })
  }

  /* First visit source (landing page, external referrer, UTM tags) for the lead record. Session only, no cookie. */
  function leadSource() {
    try {
      if (sessionStorage.getItem('tpl_src')) return
      var ref = ''
      if (doc.referrer) { var u = new URL(doc.referrer); if (u.host !== location.host) ref = u.host.replace(/^www\./, '') }
      var q = new URLSearchParams(location.search)
      var utm = ['utm_source', 'utm_medium', 'utm_campaign'].map(function (k) { return q.get(k) || '' }).filter(Boolean).join(' / ')
      sessionStorage.setItem('tpl_src', JSON.stringify({ page: location.pathname, referrer: ref, utm: utm }))
    } catch (e) {}
  }
  function getSource() { try { return JSON.parse(sessionStorage.getItem('tpl_src') || '{}') } catch (e) { return {} } }

  /* Video covers on template cards: load and play only while hovered (desktop, motion allowed) */
  function videoCovers() {
    if (reduce || !matchMedia('(hover:hover)').matches) return
    $$('.tpl').forEach(function (card) {
      var v = $('.tpl-v', card)
      if (!v) return
      var stopTimer = 0
      card.addEventListener('pointerenter', function () {
        clearTimeout(stopTimer)
        if (!v.src) v.src = v.dataset.src
        var p = v.play()
        if (p && p.then) p.then(function () { card.classList.add('vplaying') }).catch(function () {})
      })
      card.addEventListener('pointerleave', function () {
        card.classList.remove('vplaying')
        stopTimer = setTimeout(function () { v.pause() }, 900)
      })
    })
  }

  /* Hero and first gallery slide: quiet looping video over the image once it can play */
  function loopVideo(v, onClass) {
    if (!v || reduce) return
    var c = navigator.connection
    if (c && (c.saveData || /2g/.test(c.effectiveType || ''))) return
    v.src = v.dataset.src
    v.addEventListener('playing', function () { onClass() }, { once: true })
    var p = v.play(); if (p && p.catch) p.catch(function () {})
  }
  function heroVideo() {
    var v = $('.hero-fig .ph-v')
    if (v) setTimeout(function () { loopVideo(v, function () { v.classList.add('on') }) }, 900)
  }

  /* Contact form: posts to /api/contact; if sending fails it shows the message ready to send by email */
  function contactForm() {
    var form = $('[data-contact]')
    if (!form) return
    var email = form.dataset.email
    var chips = $$('.chips .chip', form), topic = chips.length ? chips[0].textContent : ''
    var name = $('#cname', form), mail = $('#cemail', form), msg = $('#cmsg', form)
    var submit = $('button[type="submit"]', form), labels = $$('.roll span', submit)
    var pre = $('.done pre', form), copied = $('.copied', form)
    var mailto = $('[data-mailto]', form)
    chips.forEach(function (c) {
      c.addEventListener('click', function () {
        topic = c.textContent
        chips.forEach(function (x) { var on = x === c; x.classList.toggle('on', on); x.setAttribute('aria-pressed', String(on)) })
      })
    })
    var text = function () {
      return 'Hello Templato,\n\nTopic: ' + topic + '\n\n' + msg.value.trim() + '\n\n' + name.value.trim() + '\n' + mail.value.trim()
    }
    var setLabel = function (t) { labels.forEach(function (l) { l.textContent = t }) }
    var manual = function () {
      var t = text()
      pre.textContent = t
      mailto.href = 'mailto:' + email + '?subject=' + encodeURIComponent('Templato — ' + topic) + '&body=' + encodeURIComponent(t)
      form.classList.add('sent')
      setLabel('Send message')
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault()
      var errors = { name: name.value.trim().length < 2, email: !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(mail.value.trim()), msg: msg.value.trim().length < 10 }
      name.parentNode.classList.toggle('bad', errors.name)
      mail.parentNode.classList.toggle('bad', errors.email)
      msg.parentNode.classList.toggle('bad', errors.msg)
      if (errors.name || errors.email || errors.msg) return
      setLabel('Sending…')
      fetch('/api/contact', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ topic: topic, name: name.value, email: mail.value, message: msg.value }, getSource())) })
        .then(function (res) {
          if (!res.ok) return manual()
          if (typeof window.gtag === 'function') window.gtag('event', 'generate_lead', { topic: topic })
          var done = doc.createElement('div')
          done.className = 'form rv in'
          done.innerHTML = '<div class="done" style="display:flex"><h3>Thank you, your message is on its way</h3><p class="done-p">We read every message and reply by email.</p><div class="btns"></div></div>'
          var again = $('[data-edit]', form).cloneNode(true)
          $$('.roll span', again).forEach(function (s) { s.textContent = 'Send another' })
          again.addEventListener('click', function () { msg.value = ''; setLabel('Send message'); done.replaceWith(form) })
          $('.btns', done).append(again)
          form.replaceWith(done)
        })
        .catch(manual)
    })
    $('[data-copy]', form).addEventListener('click', function () {
      var t = text()
      navigator.clipboard.writeText(t).then(function () { copied.textContent = 'Copied. Paste it into an email to ' + email + '.' })
        .catch(function () { copied.textContent = 'Select the text above and copy it.' })
    })
    $('[data-edit]', form).addEventListener('click', function () { form.classList.remove('sent') })
  }

  /* Hero "New templates" card: shows the templates one after another (5 s each, calm crossfade).
     Pauses while hovered or focused and while the tab is hidden; the bars under it switch directly. */
  function newTemplates() {
    var box = $('[data-new-rotate]')
    if (!box) return
    var items = $$('.new-it', box), dots = $$('.new-dots button', box)
    if (items.length < 2) return
    var cur = 0, ms = 5000, timer = null, left = ms, started = 0
    box.style.setProperty('--nd', ms / 1000 + 's')
    function show(i) {
      items[cur].classList.remove('on'); items[cur].setAttribute('aria-hidden', 'true'); items[cur].tabIndex = -1
      cur = (i + items.length) % items.length
      items[cur].classList.add('on'); items[cur].removeAttribute('aria-hidden'); items[cur].removeAttribute('tabindex')
      dots.forEach(function (d, k) {
        d.classList.toggle('past', k < cur)
        d.classList.remove('on'); d.removeAttribute('aria-current')
      })
      void box.offsetWidth // restart the bar animation
      dots[cur].classList.add('on'); dots[cur].setAttribute('aria-current', 'true')
      left = ms; schedule()
    }
    function schedule() {
      clearTimeout(timer)
      if (box.classList.contains('paused') || doc.hidden) return
      started = Date.now()
      timer = setTimeout(function () { show(cur + 1) }, left)
    }
    function pause() { if (box.classList.contains('paused')) return; box.classList.add('paused'); clearTimeout(timer); left = Math.max(400, left - (Date.now() - started)) }
    function resume() { if (!box.classList.contains('paused')) return; box.classList.remove('paused'); schedule() }
    dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k) }) })
    box.addEventListener('mouseenter', pause); box.addEventListener('mouseleave', resume)
    box.addEventListener('focusin', pause); box.addEventListener('focusout', resume)
    doc.addEventListener('visibilitychange', function () { if (doc.hidden) { clearTimeout(timer); left = Math.max(400, left - (Date.now() - started)) } else schedule() })
    schedule()
  }

  var init = function () {
    leadSource(); pageShell(); smoothScroll(); menu(); modeToggle(); floatingNav(); footer(); cardCursor(); topBar(); videoCovers(); heroVideo(); newTemplates()
    manifesto(); services(); timeline(); catalog(); articleList(); gallery(); videos(); readingProgress(); contactForm()
  }
  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init)
  else init()
})()
