import { useEffect, useRef, useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import { clock } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import EmbedCard from '../../components/EmbedCard.jsx'
import './Chatbot.css'

const TONES = [
  ['friendly', 'Friendly'],
  ['professional', 'Professional'],
  ['casual', 'Casual'],
]

const STATUS_LABELS = {
  ai: 'With the assistant',
  waiting_human: 'Waiting for a person',
  human: 'With a person',
  closed: 'Closed',
}

function Labeled({ label, hint, children }) {
  return (
    <label className="cb-field">
      <span className="cb-label">{label}</span>
      {children}
      {hint && <span className="cb-hint">{hint}</span>}
    </label>
  )
}

function Switch({ checked, onChange, label, hint }) {
  return (
    <label className="cb-switch">
      <input type="checkbox" checked={checked} onChange={(e) => onChange(e.target.checked)} />
      <span>
        <span className="cb-label">{label}</span>
        {hint && <span className="cb-hint">{hint}</span>}
      </span>
    </label>
  )
}

function BotForm({ bot, onSaved }) {
  const [form, setForm] = useState({
    name: bot?.name ?? 'Support Bot',
    welcome_message: bot?.welcome_message ?? '',
    tone: bot?.tone ?? 'friendly',
    instructions: bot?.instructions ?? '',
    brand_color: bot?.brand_color ?? '#0d9488',
    is_enabled: bot?.is_enabled ?? true,
    human_handoff_enabled: bot?.human_handoff_enabled ?? true,
  })
  const [busy, setBusy] = useState(false)
  const [problems, setProblems] = useState([])
  const [saved, setSaved] = useState(false)

  const set = (key) => (value) => {
    setSaved(false)
    setForm((f) => ({ ...f, [key]: value }))
  }

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setProblems([])
    setSaved(false)

    try {
      await api(bot ? `/chatbots/${bot.id}` : '/chatbots', {
        method: bot ? 'PATCH' : 'POST',
        body: { ...form, name: form.name.trim() },
      })
      setSaved(true)
      onSaved()
    } catch (err) {
      if (err.status === 402) {
        setProblems(['Your trial or subscription has ended.'])
      } else if (err.status === 422) {
        const list = Object.values(err.errors || {}).map((m) => m[0])
        setProblems(list.length ? list : [err.message])
      } else {
        setProblems([err.message])
      }
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="cb-card cb-form" noValidate>
      <h2>{bot ? 'Settings' : 'Create your chatbot'}</h2>

      <Labeled label="Chatbot name">
        <input value={form.name} onChange={(e) => set('name')(e.target.value)} maxLength={100} required className="cb-input" />
      </Labeled>

      <Labeled label="Welcome message" hint="The first message a customer sees when they open the chat.">
        <textarea
          value={form.welcome_message}
          onChange={(e) => set('welcome_message')(e.target.value)}
          maxLength={500}
          rows={2}
          className="cb-input"
        />
      </Labeled>

      <Labeled label="Tone" hint="Saved now, and applied once the AI model is connected. The assistant replies in English.">
        <select value={form.tone} onChange={(e) => set('tone')(e.target.value)} className="cb-input">
          {TONES.map(([v, l]) => (
            <option key={v} value={v}>{l}</option>
          ))}
        </select>
      </Labeled>

      <Labeled label="Instructions" hint="Extra guidance about your business. Saved now, and applied once the AI model is connected.">
        <textarea
          value={form.instructions}
          onChange={(e) => set('instructions')(e.target.value)}
          maxLength={5000}
          rows={4}
          className="cb-input"
        />
      </Labeled>

      <Labeled label="Brand color" hint="Used by the website chat widget.">
        <input type="color" value={form.brand_color} onChange={(e) => set('brand_color')(e.target.value)} className="cb-color" />
      </Labeled>

      <div className="cb-switches">
        <Switch
          checked={form.is_enabled}
          onChange={set('is_enabled')}
          label="Chatbot is on"
          hint="When off, customers cannot start a new chat."
        />
        <Switch
          checked={form.human_handoff_enabled}
          onChange={set('human_handoff_enabled')}
          label="Allow handover to a person"
          hint="Customers can ask for a human agent. If nobody is online, a ticket is created."
        />
      </div>

      {problems.length > 0 && (
        <ul role="alert" className="cb-error">
          {problems.map((p) => (
            <li key={p}>{p}</li>
          ))}
        </ul>
      )}

      <div className="cb-actions">
        <button type="submit" disabled={busy || !form.name.trim()} className="cb-primary">
          {busy ? 'Saving...' : bot ? 'Save settings' : 'Create chatbot'}
        </button>
        {saved && <span className="cb-saved">Saved</span>}
      </div>
    </form>
  )
}

function TestBubble({ m }) {
  if (m.sender_type === 'system') return <p className="cb-system">{m.body}</p>

  const mine = m.sender_type === 'customer'

  return (
    <div className={mine ? 'cb-msg mine' : 'cb-msg'}>
      <div className="cb-bubble">{m.body}</div>
      <p className="cb-time">
        {m.sender_type === 'agent' ? 'Team · ' : ''}
        {clock(m.created_at)}
      </p>
    </div>
  )
}

function TestChat({ bot }) {
  const [session, setSession] = useState(null)
  const [text, setText] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const scroller = useRef(null)

  const path = session
    ? `/widget/messages?conversation_id=${session.conversation_id}&session_token=${session.session_token}`
    : null
  const chat = usePoll(path, 3000)
  const messages = chat.data?.messages || []

  useEffect(() => {
    const el = scroller.current
    if (el) el.scrollTop = el.scrollHeight
  }, [messages.length])

  const widgetBody = (extra = {}) => ({
    conversation_id: session.conversation_id,
    session_token: session.session_token,
    ...extra,
  })

  async function start() {
    setBusy(true)
    setError('')

    try {
      const res = await api('/widget/start', {
        method: 'POST',
        auth: false,
        body: { public_key: bot.public_key, name: 'Test visitor' },
      })
      setSession(res)
    } catch (err) {
      if (err.status === 404) setError('The chatbot is turned off. Turn it on, save, and try again.')
      else if (err.status === 403) setError('Chat is not available: your trial has ended or the monthly chat limit is reached.')
      else if (err.status === 429) setError('Too many requests. Please wait a minute.')
      else setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  async function send() {
    const body = text.trim()
    if (!body || busy) return

    setBusy(true)
    setError('')

    try {
      await api('/widget/messages', { method: 'POST', auth: false, body: widgetBody({ body }) })
      setText('')
      chat.refresh()
    } catch (err) {
      if (err.status === 422) setError('This chat is closed. Start a new one.')
      else if (err.status === 403) setError('This test chat is no longer valid. Start a new one.')
      else setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  async function askHuman() {
    setError('')

    try {
      await api('/widget/human', { method: 'POST', auth: false, body: widgetBody() })
      chat.refresh()
    } catch (err) {
      if (err.status === 422) setError('Handover to a person is turned off for this chatbot.')
      else setError(err.message)
    }
  }

  function onKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
      e.preventDefault()
      send()
    }
  }

  return (
    <div className="cb-chat">
      <div className="cb-chat-head">
        <div>
          <p>Try your assistant</p>
          <span>{session ? STATUS_LABELS[chat.data?.status] || 'Chat started' : 'Uses your saved settings'}</span>
        </div>
        {session && (
          <button
            type="button"
            onClick={() => {
              setSession(null)
              setError('')
            }}
          >
            New chat
          </button>
        )}
      </div>

      {!session ? (
        <div className="cb-start">
          <p>Chat with your assistant the way a customer would. It answers from your knowledge base.</p>
          <button type="button" onClick={start} disabled={busy} className="cb-primary">
            {busy ? 'Starting...' : 'Start a test chat'}
          </button>
          {error && <p className="cb-error">{error}</p>}
        </div>
      ) : (
        <>
          <div ref={scroller} className="cb-messages">
            {chat.loading && !chat.data && <p className="cb-hint">Loading...</p>}
            {messages.map((m) => (
              <TestBubble key={m.id} m={m} />
            ))}
          </div>

          <div className="cb-composer">
            {error && <p role="alert" className="cb-error">{error}</p>}
            <div className="cb-write">
              <textarea
                value={text}
                onChange={(e) => setText(e.target.value)}
                onKeyDown={onKeyDown}
                maxLength={2000}
                rows={1}
                placeholder="Type a message"
                className="cb-input"
              />
              <button type="button" onClick={send} disabled={busy || !text.trim()} className="cb-primary">
                Send
              </button>
            </div>
            <div className="cb-under">
              <span>Replies can take a few seconds.</span>
              <button type="button" onClick={askHuman}>Talk to a person</button>
            </div>
          </div>
        </>
      )}
    </div>
  )
}

export default function Chatbot() {
  const bots = usePoll('/chatbots', 60000)
  const bot = bots.data?.[0]

  return (
    <div className="rd-stack">
      <div className="rd-head">
        <h1>Chatbot</h1>
      </div>

      <ErrorBox error={bots.error && !bots.data ? bots.error : null} />
      {bots.loading && !bots.data && <p className="rd-muted">Loading...</p>}

      {bots.data && (
        <div className="cb-grid">
          <div className="cb-column">
            <BotForm key={bot?.id ?? 'new'} bot={bot} onSaved={bots.refresh} />
            {bot && (
              <div className="cb-embed">
                <EmbedCard bot={bot} />
              </div>
            )}
          </div>

          {bot ? (
            <TestChat key={bot.id} bot={bot} />
          ) : (
            <div className="cb-placeholder">Create your chatbot to start testing it here.</div>
          )}
        </div>
      )}
    </div>
  )
}