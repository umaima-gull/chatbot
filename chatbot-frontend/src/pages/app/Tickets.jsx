import { useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../../api.js'
import { useAuth } from '../../auth.jsx'
import ErrorBox from '../../components/ErrorBox.jsx'
import { clock, timeAgo } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Inbox.css'
import './Tickets.css'

const STATUS = {
  open: 'Open',
  pending: 'Pending',
  in_progress: 'In progress',
  resolved: 'Resolved',
  closed: 'Closed',
}

const TABS = [['', 'All'], ...Object.entries(STATUS)]

function StatusBadge({ status }) {
  const key = STATUS[status] ? status : 'open'

  return <span className={`ib-badge ${key}`}>{STATUS[key]}</span>
}

function actionError(err, fallbacks = {}) {
  if (err.status === 402) return 'Your trial or subscription has ended.'
  if (fallbacks[err.status]) return fallbacks[err.status]

  return err.message
}

function TicketList({ items, activeId, onPick }) {
  if (items.length === 0) return <p className="ib-note">No tickets here yet.</p>

  return (
    <ul>
      {items.map((t) => (
        <li key={t.id}>
          <button
            type="button"
            onClick={() => onPick(t.id)}
            className={String(t.id) === activeId ? 'ib-item active' : 'ib-item'}
          >
            <span className="ib-grow">
              <span className="ib-line">
                <span className="tk-number">{t.number}</span>
                <StatusBadge status={t.status} />
              </span>
              <span className="ib-name">{t.subject}</span>
              <span className="ib-sub">
                {t.customer?.name || 'Visitor'} · {timeAgo(t.created_at)}
              </span>
            </span>
          </button>
        </li>
      ))}
    </ul>
  )
}

function TicketDetail({ id, canAssign, onChanged, onBack }) {
  const { user } = useAuth()
  const navigate = useNavigate()
  const ticket = usePoll(`/tickets/${id}`, 5000)
  const team = usePoll(canAssign ? '/team' : null, 60000)
  const [text, setText] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const t = ticket.data
  const closed = t?.status === 'closed'

  const assignees = (team.data || []).filter(
    (u) => u.is_active && u.roles.some((r) => ['agent', 'manager'].includes(r.name)),
  )

  const nameOf = (userId) => {
    if (userId === user.id) return 'You'

    return team.data?.find((u) => u.id === userId)?.name || 'Team'
  }

  function done() {
    ticket.refresh()
    onChanged()
  }

  async function send() {
    const body = text.trim()
    if (!body || busy) return

    setBusy(true)
    setError('')

    try {
      await api(`/tickets/${id}/reply`, { method: 'POST', body: { body } })
      setText('')
      done()
    } catch (err) {
      setError(actionError(err, { 422: 'This ticket is closed.', 403: 'This ticket is assigned to someone else.', 404: 'This ticket no longer exists.' }))
    } finally {
      setBusy(false)
    }
  }

  async function changeStatus(e) {
    setError('')

    try {
      await api(`/tickets/${id}/status`, { method: 'PATCH', body: { status: e.target.value } })
      done()
    } catch (err) {
      setError(actionError(err, { 403: 'This ticket is assigned to someone else.', 404: 'This ticket no longer exists.' }))
    }
  }

  async function assign(e) {
    const userId = Number(e.target.value)
    if (!userId) return

    setError('')

    try {
      await api(`/tickets/${id}/assign`, { method: 'POST', body: { user_id: userId } })
      done()
    } catch (err) {
      setError(actionError(err, { 422: 'You can only assign a ticket to an agent or manager.', 404: 'That person was not found in your team.' }))
    }
  }

  function onKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
      e.preventDefault()
      send()
    }
  }

  if (ticket.loading && !t) return <p className="ib-note">Loading...</p>

  if (!t) {
    return (
      <div className="tk-missing">
        <button type="button" onClick={onBack} className="ib-btn ib-back">Back</button>
        {ticket.error && (ticket.error.status === 403 || ticket.error.status === 404) ? (
          <p className="ib-note">This ticket was not found, or it is not available to you.</p>
        ) : (
          <ErrorBox error={ticket.error} />
        )}
      </div>
    )
  }

  return (
    <>
      <div className="ib-head">
        <button type="button" onClick={onBack} className="ib-btn ib-back">Back</button>

        <div className="ib-grow tk-title">
          <p className="ib-name">{t.number} · {t.subject}</p>
          <p className="ib-sub">
            {t.customer?.name || 'Visitor'}
            {t.customer?.email ? ` · ${t.customer.email}` : ' · no email given'}
          </p>
        </div>

        <select value={t.status} onChange={changeStatus} aria-label="Status" className="ib-btn">
          {Object.entries(STATUS).map(([value, label]) => (
            <option key={value} value={value}>{label}</option>
          ))}
        </select>

        {canAssign ? (
          <select value={t.assigned_user_id ?? ''} onChange={assign} aria-label="Assign to" className="ib-btn ib-assign">
            <option value="">{assignees.length ? 'Assign to...' : 'No agents or managers yet'}</option>
            {assignees.map((u) => (
              <option key={u.id} value={u.id}>
                {u.name}
                {u.online ? ' (online)' : ''}
              </option>
            ))}
          </select>
        ) : (
          <span className="ib-sub">{t.assigned_user_id === user.id ? 'Assigned to you' : 'Unassigned'}</span>
        )}

        {t.conversation_id && (
          <button type="button" onClick={() => navigate(`/app/inbox/${t.conversation_id}`)} className="ib-btn">
            Open chat
          </button>
        )}
      </div>

      {error && <p role="alert" className="ib-error">{error}</p>}

      <div className="ib-messages">
        <div className="tk-request">
          <h3>Request</h3>
          <p>{t.description || 'No description was given.'}</p>
          <span>{timeAgo(t.created_at)}</span>
        </div>

        {(t.replies || []).map((r) => (
          <div key={r.id} className="ib-msg agent">
            <p className="ib-meta">{nameOf(r.user_id)}</p>
            <div className="ib-bubble">{r.body}</div>
            <p className="ib-meta">{clock(r.created_at)}</p>
          </div>
        ))}

        {(t.replies || []).length === 0 && <p className="ib-note">No replies yet.</p>}
      </div>

      {closed ? (
        <p className="ib-closed">This ticket is closed.</p>
      ) : (
        <div className="ib-composer">
          <p className="tk-hint">
            {t.customer?.email
              ? `Your reply will be emailed to ${t.customer.email}.`
              : 'This customer gave no email, so they will not be notified of your reply.'}
          </p>
          <div className="ib-write">
            <textarea
              value={text}
              onChange={(e) => setText(e.target.value)}
              onKeyDown={onKeyDown}
              maxLength={5000}
              rows={2}
              placeholder="Write a reply. Enter to send, Shift+Enter for a new line."
            />
            <button type="button" onClick={send} disabled={busy || !text.trim()} className="ib-send">
              {busy ? 'Sending...' : 'Send'}
            </button>
          </div>
        </div>
      )}
    </>
  )
}

export default function Tickets() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { roles } = useAuth()
  const [status, setStatus] = useState('')

  const list = usePoll(`/tickets${status ? `?status=${status}` : ''}`, 8000)
  const items = list.data || []
  const canAssign = roles.includes('owner') || roles.includes('manager')

  return (
    <div className="ib-page">
      <ErrorBox error={list.error && !list.data ? list.error : null} />

      <div className={id ? 'ib has-chat' : 'ib'}>
        <section className="ib-list">
          <div className="ib-tabs">
            {TABS.map(([value, label]) => (
              <button
                key={value}
                type="button"
                onClick={() => setStatus(value)}
                className={status === value ? 'ib-tab active' : 'ib-tab'}
              >
                {label}
              </button>
            ))}
          </div>

          <div className="ib-scroll">
            {list.loading && !list.data ? (
              <p className="ib-note">Loading...</p>
            ) : (
              <TicketList items={items} activeId={id} onPick={(tid) => navigate(`/app/tickets/${tid}`)} />
            )}
          </div>
        </section>

        <section className="ib-thread">
          {id ? (
            <TicketDetail key={id} id={id} canAssign={canAssign} onChanged={list.refresh} onBack={() => navigate('/app/tickets')} />
          ) : (
            <div className="ib-empty">
              <h2>Your tickets</h2>
              <p>Pick a ticket from the list to read it and reply.</p>
            </div>
          )}
        </section>
      </div>
    </div>
  )
}