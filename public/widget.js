/* Chat widget. Embed with:
 *   <script src="https://YOUR-SERVER/widget.js" data-key="CHAT_KEY" defer></script>
 * Optional: data-position="left" (default is right)
 */
(function () {
  'use strict'

  const script = document.currentScript || document.querySelector('script[data-key][src*="widget.js"]')
  if (!script) return

  const KEY = script.getAttribute('data-key')
    const SITE = script.getAttribute('data-site') || ''
  if (!KEY) {
    console.warn('[chat-widget] Missing data-key attribute.')
    return
  }

  window.__chatWidgets = window.__chatWidgets || {}
  if (window.__chatWidgets[KEY]) return
  window.__chatWidgets[KEY] = true

  const API = script.getAttribute('data-api') || new URL(script.src, window.location.href).origin + '/api'
  const SIDE = script.getAttribute('data-position') === 'left' ? 'left' : 'right'
  const SESSION_KEY = 'chatwidget:session:' + KEY
  const VISITOR_KEY = 'chatwidget:visitor'
  const POLL_OPEN = 4000
  const POLL_FAST = 2000
  const POLL_CLOSED = 20000
  const DEFAULT_COLOR = '#0d9488'

  const STATUS_TEXT = {
    ai: 'Usually replies instantly',
    waiting_human: 'Waiting for a team member',
    human: 'Chatting with our team',
    closed: 'This chat is closed',
  }

  const CSS = `
    :host{all:initial}
    *{box-sizing:border-box;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
    [hidden]{display:none!important}
    .launcher{position:fixed;bottom:20px;width:56px;height:56px;border:0;border-radius:50%;background:var(--brand);color:var(--on-brand);cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 24px rgba(15,23,42,.28);z-index:2147483000;transition:transform .15s}
    .launcher:hover{transform:scale(1.06)}
    .badge{position:absolute;top:2px;right:2px;width:14px;height:14px;border-radius:50%;background:#ef4444;border:2px solid #fff}
    .panel{position:fixed;bottom:88px;width:370px;max-width:calc(100vw - 24px);height:540px;max-height:calc(100vh - 108px);display:flex;flex-direction:column;background:#fff;color:#0f172a;border-radius:16px;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,.3);border:1px solid #e2e8f0;z-index:2147483000}
    .head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:14px 16px;background:var(--brand);color:var(--on-brand)}
    .title{font-size:15px;font-weight:600}
    .sub{font-size:12px;opacity:.85;margin-top:2px}
    .close{border:0;background:transparent;color:inherit;font-size:26px;line-height:1;cursor:pointer;padding:0 4px}
    .list{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;background:#f8fafc}
    .row{display:flex}
    .row.me{justify-content:flex-end}
    .row.ai{justify-content:flex-start}
    .row.sys{justify-content:center}
    .wrap{max-width:82%}
    .who{font-size:11px;color:#64748b;margin:0 4px 2px}
    .bubble{padding:9px 13px;border-radius:16px;font-size:14px;line-height:1.45;white-space:pre-wrap;word-break:break-word}
    .bubble.me{background:var(--brand);color:var(--on-brand);border-bottom-right-radius:4px}
    .bubble.ai{background:#fff;color:#0f172a;border:1px solid #e2e8f0;border-bottom-left-radius:4px}
    .sysbubble{background:#fef3c7;color:#92400e;font-size:12px;padding:5px 12px;border-radius:999px;text-align:center;max-width:92%}
    .dots{display:flex;gap:4px;align-items:center;padding:12px 14px}
    .dots i{width:6px;height:6px;border-radius:50%;background:#94a3b8;animation:blink 1.2s infinite}
    .dots i:nth-child(2){animation-delay:.2s}
    .dots i:nth-child(3){animation-delay:.4s}
    @keyframes blink{0%,60%,100%{opacity:.3}30%{opacity:1}}
    .foot{padding:10px 12px 12px;border-top:1px solid #e2e8f0;background:#fff}
    .err{background:#fef2f2;color:#b91c1c;font-size:12px;padding:6px 10px;border-radius:8px;margin-bottom:8px}
    .email,.input{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:9px 11px;font-size:14px;outline:none;background:#fff;color:#0f172a}
    .email{margin-bottom:8px;font-size:13px}
    .email:focus,.input:focus{border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 25%,transparent)}
    .compose{display:flex;gap:8px;align-items:flex-end}
    .input{resize:none;max-height:96px;min-height:40px}
    .send{border:0;border-radius:10px;padding:10px 16px;background:var(--brand);color:var(--on-brand);font-size:14px;font-weight:600;cursor:pointer}
    .send:disabled{opacity:.5;cursor:default}
    .send.wide{width:100%}
    .links{margin-top:8px;text-align:center}
    .link{border:0;background:transparent;color:#475569;font-size:12px;text-decoration:underline;cursor:pointer}
    .link:disabled{opacity:.5;cursor:default}
    .closed{text-align:center;font-size:13px;color:#475569}
    .closed p{margin:0 0 8px}
    @media (max-width:480px){
      .panel{left:12px!important;right:12px!important;width:auto;max-width:none;bottom:84px;height:calc(100vh - 100px)}
      .email,.input{font-size:16px}
    }
  `

  const state = {
    config: null,
    session: null,
    messages: [],
    status: 'ai',
    open: false,
    busy: false,
    seenId: 0,
    unread: false,
    typingUntil: 0,
    fastUntil: 0,
    timer: null,
    sig: '',
    firstPoll: false,
  }

  let ui = null

  /* ---------- storage ---------- */

  function load(key) {
    try {
      return window.localStorage.getItem(key)
    } catch (e) {
      return null
    }
  }

  function save(key, value) {
    try {
      window.localStorage.setItem(key, value)
    } catch (e) {}
  }

  function drop(key) {
    try {
      window.localStorage.removeItem(key)
    } catch (e) {}
  }

  function visitorId() {
    let id = load(VISITOR_KEY)

    if (!id) {
      id = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : 'v_' + Math.random().toString(36).slice(2) + Date.now().toString(36)
      save(VISITOR_KEY, id)
    }

    return id.slice(0, 64)
  }

  try {
    const stored = JSON.parse(load(SESSION_KEY) || 'null')
    if (stored && stored.id && stored.token) state.session = stored
  } catch (e) {}

  /* ---------- api ---------- */

  async function request(path, { method = 'GET', body } = {}) {
    let res

    try {
      res = await fetch(API + path, {
        method,
        headers: body === undefined ? { Accept: 'application/json' } : { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: body === undefined ? undefined : JSON.stringify(body),
      })
    } catch (e) {
      const err = new Error('network')
      err.status = 0
      throw err
    }

    let data = null
    try {
      data = await res.json()
    } catch (e) {}

    if (!res.ok) {
      const err = new Error((data && data.message) || 'Request failed')
      err.status = res.status
      err.errors = data && data.errors
      throw err
    }

    return data
  }

  const sessionBody = (extra) => Object.assign({ conversation_id: state.session.id, session_token: state.session.token }, extra)

  /* ---------- helpers ---------- */

  function el(tag, className, text) {
    const node = document.createElement(tag)
    if (className) node.className = className
    if (text !== undefined) node.textContent = text
    return node
  }

  function safeColor(c) {
    return /^#[0-9a-fA-F]{6}$/.test(c || '') ? c : DEFAULT_COLOR
  }

  function textOn(c) {
    const r = parseInt(c.slice(1, 3), 16)
    const g = parseInt(c.slice(3, 5), 16)
    const b = parseInt(c.slice(5, 7), 16)

    return 0.299 * r + 0.587 * g + 0.114 * b > 170 ? '#0f172a' : '#ffffff'
  }

  const lastId = () => (state.messages.length ? state.messages[state.messages.length - 1].id : 0)

  /* ---------- ui ---------- */

  function build(config) {
    const color = safeColor(config.brand_color)

    const host = document.createElement('div')
    host.style.setProperty('--brand', color)
    host.style.setProperty('--on-brand', textOn(color))
    const root = host.attachShadow({ mode: 'open' })

    const style = document.createElement('style')
    style.textContent = CSS
    root.appendChild(style)

    const launcher = el('button', 'launcher')
    launcher.type = 'button'
    launcher.setAttribute('aria-label', 'Open chat')
    launcher.style[SIDE] = '20px'
    launcher.innerHTML =
      '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/></svg>'
    const badge = el('span', 'badge')
    badge.hidden = true
    launcher.appendChild(badge)

    const panel = el('section', 'panel')
    panel.hidden = true
    panel.setAttribute('role', 'dialog')
    panel.setAttribute('aria-label', (config.name || 'Support') + ' chat')
    panel.style[SIDE] = '20px'

    const head = el('header', 'head')
    const titleBox = el('div')
    titleBox.append(el('div', 'title', config.name || 'Support'))
    const sub = el('div', 'sub')
    titleBox.appendChild(sub)
    const closeBtn = el('button', 'close', '\u00d7')
    closeBtn.type = 'button'
    closeBtn.setAttribute('aria-label', 'Close chat')
    head.append(titleBox, closeBtn)

    const list = el('div', 'list')
    list.setAttribute('role', 'log')
    list.setAttribute('aria-live', 'polite')

    const typingRow = el('div', 'row ai')
    typingRow.hidden = true
    const dots = el('div', 'bubble ai dots')
    dots.innerHTML = '<i></i><i></i><i></i>'
    typingRow.appendChild(dots)

    const foot = el('footer', 'foot')
    const err = el('div', 'err')
    err.hidden = true
    err.setAttribute('role', 'alert')
    const email = el('input', 'email')
    email.type = 'email'
    email.maxLength = 255
    email.autocomplete = 'email'
    email.placeholder = 'Your email (optional, so we can follow up)'
    const compose = el('div', 'compose')
    const input = el('textarea', 'input')
    input.rows = 1
    input.maxLength = 2000
    input.placeholder = 'Type your message'
    const sendBtn = el('button', 'send', 'Send')
    sendBtn.type = 'button'
    compose.append(input, sendBtn)
    const links = el('div', 'links')
    const humanBtn = el('button', 'link', 'Talk to a person')
    humanBtn.type = 'button'
    links.appendChild(humanBtn)
    const closedBox = el('div', 'closed')
    closedBox.hidden = true
    const newBtn = el('button', 'send wide', 'Start a new chat')
    newBtn.type = 'button'
    closedBox.append(el('p', '', 'This chat has been closed.'), newBtn)
    foot.append(err, email, compose, links, closedBox)

    panel.append(head, list, foot)
    root.append(panel, launcher)
    document.body.appendChild(host)

    return { launcher, badge, panel, sub, closeBtn, list, typingRow, err, email, compose, input, sendBtn, links, humanBtn, closedBox, newBtn }
  }

  function visibleMessages() {
    if (state.session) return state.messages

    return state.config.welcome_message ? [{ id: 'welcome', sender_type: 'ai', body: state.config.welcome_message }] : []
  }

  function renderBadge() {
    ui.badge.hidden = !state.unread
  }

  function render(scroll) {
    const nodes = visibleMessages().map((m) => {
      if (m.sender_type === 'system') {
        const row = el('div', 'row sys')
        row.appendChild(el('div', 'sysbubble', m.body))
        return row
      }

      const mine = m.sender_type === 'customer'
      const row = el('div', 'row ' + (mine ? 'me' : 'ai'))
      const wrap = el('div', 'wrap')

      if (m.sender_type === 'agent') wrap.appendChild(el('div', 'who', 'Support team'))

      wrap.appendChild(el('div', 'bubble ' + (mine ? 'me' : 'ai'), m.body))
      row.appendChild(wrap)

      return row
    })

    ui.list.replaceChildren(...nodes, ui.typingRow)

    const closed = Boolean(state.session) && state.status === 'closed'
    ui.sub.textContent = STATUS_TEXT[state.status] || ''
    ui.compose.hidden = closed
    ui.closedBox.hidden = !closed
    ui.email.hidden = Boolean(state.session) || closed
    ui.links.hidden = closed || state.status !== 'ai' || !state.config.human_handoff_enabled

    renderBadge()
    updateTyping()

    if (scroll) ui.list.scrollTop = ui.list.scrollHeight
  }

  function updateTyping() {
    const last = state.messages[state.messages.length - 1]
    const show =
      Boolean(state.session) && state.status === 'ai' && Date.now() < state.typingUntil && Boolean(last) && last.sender_type === 'customer'

    ui.typingRow.hidden = !show

    if (show && state.open) ui.list.scrollTop = ui.list.scrollHeight
  }

  function showError(text) {
    ui.err.textContent = text || ''
    ui.err.hidden = !text
  }

  function setBusy(busy) {
    state.busy = busy
    ui.sendBtn.disabled = busy
    ui.humanBtn.disabled = busy
  }

  /* ---------- chat logic ---------- */

  function resetSession() {
    clearTimeout(state.timer)
    state.session = null
    state.messages = []
    state.status = 'ai'
    state.sig = ''
    state.typingUntil = 0
    state.unread = false
    drop(SESSION_KEY)
    render(true)
  }

  function failure(e, fallbackContext) {
    const context = e.context || fallbackContext

    if (e.status === -1) return 'Please enter a valid email address, or leave it empty.'
    if (e.status === 0) return 'Cannot reach the server. Please check your connection and try again.'
    if (e.status === 429) return 'Too many requests. Please wait a minute and try again.'

    if (e.status === 403 && state.session) {
      resetSession()
      return 'Your chat session expired. Please try again.'
    }

    if (e.status === 403 || e.status === 404) return 'This chat is not available right now.'

    if (e.status === 422) {
      if (context === 'start') return 'Please enter a valid email address, or leave it empty.'
      if (context === 'human') return 'Talking to a person is not available right now.'

      // Message bhejte waqt 422 ka matlab hai chat band ho chuki hai
      state.status = 'closed'
      render(true)
      return ''
    }

    return 'Something went wrong. Please try again.'
  }

  async function ensureSession() {
    if (state.session) return

    const emailValue = ui.email.value.trim()

    if (emailValue && !/^\S+@\S+\.\S+$/.test(emailValue)) {
      const e = new Error('email')
      e.status = -1
      throw e
    }

    let data

    try {
      data = await request('/widget/start', {
        method: 'POST',
        body: { public_key: KEY, visitor_id: visitorId(), email: emailValue || undefined },
      })
    } catch (e) {
      e.context = 'start'
      throw e
    }

    state.session = { id: data.conversation_id, token: data.session_token }
    save(SESSION_KEY, JSON.stringify(state.session))
    state.messages = []
    state.status = 'ai'
    state.sig = ''
  }

  async function poll() {
    if (!state.session) return

    try {
      const data = await request(
        '/widget/messages?conversation_id=' + encodeURIComponent(state.session.id) + '&session_token=' + encodeURIComponent(state.session.token),
      )

      state.messages = data.messages || []
      state.status = data.status || 'ai'

      const after = lastId()
      const last = state.messages[state.messages.length - 1]
      const sig = state.messages.map((m) => m.id).join(',') + '|' + state.status
      const changed = sig !== state.sig
      state.sig = sig

      if (state.open) {
        state.seenId = after
        state.unread = false
      } else if (state.firstPoll) {
        state.seenId = after
      } else if (after > state.seenId && last && last.sender_type !== 'customer') {
        state.unread = true
      }

      state.firstPoll = false

      if (changed) render(state.open)
      else renderBadge()

      updateTyping()
    } catch (e) {
      if (e.status === 403 || e.status === 404) resetSession()
    }
  }

  function schedule() {
    clearTimeout(state.timer)

    if (!state.session) return

    const delay = state.open ? (Date.now() < state.fastUntil ? POLL_FAST : POLL_OPEN) : POLL_CLOSED

    state.timer = setTimeout(async () => {
      if (!document.hidden) await poll()
      updateTyping()
      schedule()
    }, delay)
  }

  async function send() {
    const text = ui.input.value.trim()

    if (!text || state.busy) return

    setBusy(true)
    showError('')

    try {
      await ensureSession()
      await request('/widget/messages', { method: 'POST', body: sessionBody({ body: text }) })

      ui.input.value = ''
      state.fastUntil = Date.now() + 30000
      state.typingUntil = Date.now() + 25000

      await poll()
      render(true)
      schedule()
    } catch (e) {
      showError(failure(e, 'send'))
    } finally {
      setBusy(false)
    }
  }

  async function askHuman() {
    if (state.busy) return

    setBusy(true)
    showError('')

    try {
      await ensureSession()
      await request('/widget/human', { method: 'POST', body: sessionBody({}) })

      state.fastUntil = Date.now() + 30000

      await poll()
      render(true)
      schedule()
    } catch (e) {
      showError(failure(e, 'human'))
    } finally {
      setBusy(false)
    }
  }

  function setOpen(open) {
    state.open = open
    ui.panel.hidden = !open
    ui.launcher.setAttribute('aria-label', open ? 'Close chat' : 'Open chat')

    if (open) {
      state.seenId = lastId()
      state.unread = false
      render(true)
      ui.input.focus()

      if (state.session) poll()
    }

    schedule()
  }

  /* ---------- start ---------- */

async function init() {
    try {
      state.config = await request('/widget/config?public_key=' + encodeURIComponent(KEY) + (SITE ? '&site=' + encodeURIComponent(SITE) : ''))
    } catch (e) {
      console.warn('[chat-widget] The chat is not available for this key.')
      return
    }

    ui = build(state.config)

    ui.launcher.addEventListener('click', () => setOpen(!state.open))
    ui.closeBtn.addEventListener('click', () => setOpen(false))
    ui.sendBtn.addEventListener('click', send)
    ui.humanBtn.addEventListener('click', askHuman)
    ui.newBtn.addEventListener('click', () => {
      showError('')
      resetSession()
      ui.input.focus()
    })
    ui.input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault()
        send()
      }
    })
    ui.panel.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setOpen(false)
    })

    render(true)

    if (state.session) {
      state.firstPoll = true
      await poll()
      schedule()
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init)
  else init()
})()