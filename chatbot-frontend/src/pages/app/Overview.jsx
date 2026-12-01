import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import ErrorBox from '../../components/ErrorBox.jsx'
import { useAuth } from '../../auth.jsx'
import { useApi } from '../../useApi.js'
import './Overview.css'

const PHOTO = 'https://images.unsplash.com/photo-1626863905121-3b0c0ed7b94c?auto=format&fit=crop&w=800&q=80'

const CHAT_STATUS = [
  ['ai', 'With the assistant', '#6c52d9'],
  ['waiting_human', 'Waiting for a person', '#f2a63b'],
  ['human', 'With a person', '#2fb67c'],
  ['closed', 'Closed', '#b9b4cc'],
]

const TICKET_STATUS = [
  ['open', 'Open', '#f06a6a'],
  ['pending', 'Pending', '#f2a63b'],
  ['in_progress', 'In progress', '#6c52d9'],
  ['resolved', 'Resolved', '#2fb67c'],
  ['closed', 'Closed', '#b9b4cc'],
]

// Number 0 se upar ginta hua nazar aata hai
function CountUp({ value }) {
  const [shown, setShown] = useState(0)

  useEffect(() => {
    const end = Number(value) || 0
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    let frame
    let start

    function step(now) {
      start ??= now
      const t = still ? 1 : Math.min(1, (now - start) / 900)
      setShown(Math.round(end * (1 - Math.pow(1 - t, 3))))
      if (t < 1) frame = requestAnimationFrame(step)
    }

    frame = requestAnimationFrame(step)

    return () => cancelAnimationFrame(frame)
  }, [value])

  return shown.toLocaleString('en')
}

// Jin dinon mein koi chat nahi, unhein 0 ke sath dikhate hain
function fillDays(daily, days) {
  const map = { ...(daily || {}) }
  const today = new Date()

  for (let i = days - 1; i >= 0; i--) {
    const d = new Date(today.getFullYear(), today.getMonth(), today.getDate() - i)
    const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
    map[key] ??= 0
  }

  return Object.entries(map).sort(([a], [b]) => a.localeCompare(b))
}

function shortDate(key) {
  const d = new Date(`${key.slice(0, 10)}T00:00:00`)

  return Number.isNaN(d.getTime()) ? key : d.toLocaleDateString('en', { day: 'numeric', month: 'short' })
}

function AreaChart({ daily, days }) {
  const [hover, setHover] = useState(null)
  const points = fillDays(daily, days)
  const values = points.map(([, v]) => Number(v))
  const total = values.reduce((a, b) => a + b, 0)
  const max = Math.max(1, ...values)
  const x = (i) => (points.length === 1 ? 50 : (i / (points.length - 1)) * 100)
  const y = (v) => 96 - (v / max) * 88
  const line = values.map((v, i) => `${i ? 'L' : 'M'}${x(i)} ${y(v)}`).join(' ')
  const active = hover === null ? null : points[hover]

  function onMove(e) {
    const box = e.currentTarget.getBoundingClientRect()
    const ratio = Math.min(1, Math.max(0, (e.clientX - box.left) / box.width))
    setHover(Math.round(ratio * (points.length - 1)))
  }

  return (
    <section className="ov-card ov-chart-card">
      <header className="ov-card-head">
        <h2>Conversations <em>per day</em></h2>
        <span className="ov-tag">
          {active ? `${shortDate(active[0])}: ${active[1]}` : `${total} in total`}
        </span>
      </header>

      {total === 0 ? (
        <p className="ov-empty">No conversations in this period yet.</p>
      ) : (
        <>
          <div className="ov-plot" onPointerMove={onMove} onPointerLeave={() => setHover(null)}>
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label={`${total} conversations in the last ${days} days`}>
              <defs>
                <linearGradient id="ovFill" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stopColor="#6c52d9" stopOpacity=".38" />
                  <stop offset="1" stopColor="#6c52d9" stopOpacity="0" />
                </linearGradient>
              </defs>
              <path d={`${line} L${x(values.length - 1)} 100 L${x(0)} 100 Z`} fill="url(#ovFill)" />
              <path d={line} fill="none" stroke="#6c52d9" strokeWidth="2.5" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
            </svg>
            {active && (
              <>
                <i className="ov-guide" style={{ left: `${x(hover)}%` }} />
                <i className="ov-dot" style={{ left: `${x(hover)}%`, top: `${y(values[hover])}%` }} />
              </>
            )}
          </div>
          <div className="ov-axis">
            <span>{shortDate(points[0][0])}</span>
            <span>{shortDate(points[points.length - 1][0])}</span>
          </div>
        </>
      )}
    </section>
  )
}

function Ring({ percent, size = 'sm', danger, children }) {
  const value = Math.min(100, Math.max(0, percent || 0))

  return (
    <div className={`ov-ring ${size}`}>
      <svg viewBox="0 0 36 36" aria-hidden="true">
        <circle cx="18" cy="18" r="15.9155" className="track" />
        {value > 0 && (
          <circle cx="18" cy="18" r="15.9155" className={danger ? 'value danger' : 'value'} strokeDasharray={`${value} 100`} />
        )}
      </svg>
      <div>{children}</div>
    </div>
  )
}

function StatusBar({ title, accent, data, items }) {
  const rows = items.map(([key, label, color]) => ({ key, label, color, value: Number(data?.[key] || 0) }))
  const total = rows.reduce((sum, r) => sum + r.value, 0)

  return (
    <section className="ov-card">
      <header className="ov-card-head">
        <h2>{title} <em>{accent}</em></h2>
        <span className="ov-tag">{total}</span>
      </header>
      <div className="ov-stack-bar">
        {rows.filter((r) => r.value > 0).map((r) => (
          <span key={r.key} style={{ flexGrow: r.value, background: r.color }} title={`${r.label}: ${r.value}`} />
        ))}
      </div>
      <ul className="ov-legend">
        {rows.map((r) => (
          <li key={r.key}>
            <i style={{ background: r.color }} />
            <span>{r.label}</span>
            <b>{r.value}</b>
          </li>
        ))}
      </ul>
    </section>
  )
}

function Usage({ usage }) {
  const rows = [
    ['Team', usage.team_members.used + usage.team_members.pending_invitations, usage.team_members.limit],
    ['Knowledge', usage.knowledge_sources.used, usage.knowledge_sources.limit],
    ['Chats this month', usage.conversations_this_month.used, usage.conversations_this_month.limit],
  ]

  return (
    <section className="ov-card ov-usage">
      <header className="ov-card-head">
        <h2>Your <em>plan</em></h2>
        <span className="ov-tag">{usage.plan?.name || 'No plan'} · {usage.status}</span>
      </header>
      <div className="ov-rings">
        {rows.map(([label, used, limit]) => {
          const pct = limit ? (used / limit) * 100 : 0

          return (
            <div key={label}>
              <Ring percent={pct} danger={pct >= 90}>
                <strong>{used}</strong>
              </Ring>
              <p>{label}</p>
              <small>{limit == null ? 'no limit' : `of ${limit}`}</small>
            </div>
          )
        })}
      </div>
    </section>
  )
}

function trialText(usage) {
  if (!usage || usage.status !== 'trial' || !usage.trial_ends_at) return null

  const daysLeft = Math.ceil((new Date(usage.trial_ends_at) - new Date()) / 86400000)

  return daysLeft > 0 ? `Free trial: ${daysLeft} day${daysLeft === 1 ? '' : 's'} left` : 'Your free trial ends today'
}

export default function Overview() {
  const { user } = useAuth()
  const [days, setDays] = useState(30)
  const overview = useApi(`/analytics/overview?days=${days}`)
  const usage = useApi('/usage')

  const o = overview.data
  const u = usage.data
  const share = o?.conversations.ai_share_percent
  const trial = trialText(u)

  return (
    <div className="ov">
      <section className="ov-hero">
        <div className="ov-hero-text">
          <div className="ov-chips">
            <span className="ov-hello">Hello, {user.name}</span>
            {trial && <span className="ov-trial">{trial}</span>}
          </div>

          <h1>
            {share == null ? (
              <>Your support desk is <em>ready.</em></>
            ) : (
              <>Your assistant handled <em>{share}%</em> of chats.</>
            )}
          </h1>
          <p>
            {share == null
              ? 'Numbers will appear here as soon as customers start chatting.'
              : `${o.conversations.handled_by_ai} conversations needed no person in the last ${o.period_days} days.`}
          </p>

          <div className="ov-periods" role="group" aria-label="Period">
            {[7, 30, 90].map((d) => (
              <button key={d} type="button" onClick={() => setDays(d)} className={days === d ? 'on' : ''} aria-pressed={days === d}>
                {d} days
              </button>
            ))}
          </div>
        </div>

        <div className="ov-art">
          <div className="ov-arch">
            <img src={PHOTO} alt="" onError={(e) => (e.currentTarget.style.display = 'none')} />
          </div>
          {o && (
            <>
              <Link to="/app/inbox" className="ov-bubble one">
                <b>{o.conversations.waiting_for_human_now}</b>
                <span>waiting for a person</span>
              </Link>
              <Link to="/app/tickets" className="ov-bubble two">
                <b>{o.tickets.open_now}</b>
                <span>open tickets</span>
              </Link>
            </>
          )}
        </div>
      </section>

      <ErrorBox error={overview.error || usage.error} />
      {overview.loading && !o && <p className="rd-muted">Loading...</p>}

      {o && (
        <div className="ov-bento">
          <article className="ov-tile purple">
            <span>Conversations</span>
            <strong><CountUp value={o.conversations.total} /></strong>
            <small>Last {o.period_days} days</small>
          </article>
          <article className="ov-tile lilac">
            <span>Customers</span>
            <strong><CountUp value={o.customers.total} /></strong>
            <small>{o.customers.new} new in {o.period_days} days</small>
          </article>
          <article className="ov-tile mint">
            <span>Handled by the assistant</span>
            <strong><CountUp value={o.conversations.handled_by_ai} /></strong>
            <small>No person needed</small>
          </article>
          <article className="ov-tile ink">
            <Ring percent={share} size="lg">
              <strong>{share == null ? '-' : `${share}%`}</strong>
            </Ring>
            <small>Assistant share</small>
          </article>
        </div>
      )}

      <div className="ov-row">
        {o && <AreaChart daily={o.daily} days={o.period_days} />}
        {u && <Usage usage={u} />}
      </div>

      {o && (
        <div className="ov-pair">
          <StatusBar title="Chats" accent="by status" data={o.conversations.by_status} items={CHAT_STATUS} />
          <StatusBar title="Tickets" accent="by status" data={o.tickets.by_status} items={TICKET_STATUS} />
        </div>
      )}

      <nav className="ov-actions" aria-label="Shortcuts">
        {[
          ['/app/inbox', 'Reply to chats'],
          ['/app/knowledge', 'Teach the assistant'],
          ['/app/chatbot', 'Style your widget'],
          ['/app/team', 'Invite your team'],
        ].map(([to, label]) => (
          <Link key={to} to={to}>
            {label}
            <span aria-hidden="true">→</span>
          </Link>
        ))}
      </nav>
    </div>
  )
}