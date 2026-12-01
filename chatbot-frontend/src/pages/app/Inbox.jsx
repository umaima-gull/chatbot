// import { useEffect, useRef, useState } from 'react'
// import { useNavigate, useParams } from 'react-router-dom'
// import { api } from '../../api.js'
// import { useAuth } from '../../auth.jsx'
// import ErrorBox from '../../components/ErrorBox.jsx'
// import { clock, timeAgo } from '../../format.js'
// import { usePoll } from '../../usePoll.js'

// const STATUS = {
//   ai: { label: 'Assistant', cls: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' },
//   waiting_human: { label: 'Waiting', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' },
//   human: { label: 'With a person', cls: 'bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300' },
//   closed: { label: 'Closed', cls: 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500' },
// }

// const TABS = [
//   ['', 'All'],
//   ['waiting_human', 'Waiting'],
//   ['human', 'With a person'],
//   ['ai', 'Assistant'],
//   ['closed', 'Closed'],
// ]

// function StatusBadge({ status }) {
//   const s = STATUS[status] || STATUS.ai

//   return <span className={`shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold ${s.cls}`}>{s.label}</span>
// }

// function actionError(err, fallbacks = {}) {
//   if (err.status === 402) return 'Your trial or subscription has ended.'
//   if (fallbacks[err.status]) return fallbacks[err.status]

//   return err.message
// }

// /* ---------- list ---------- */

// function ConversationList({ items, activeId, onPick }) {
//   if (items.length === 0) {
//     return <p className="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No chats here yet.</p>
//   }

//   return (
//     <ul className="divide-y divide-slate-100 dark:divide-slate-800">
//       {items.map((c) => (
//         <li key={c.id}>
//           <button
//             type="button"
//             onClick={() => onPick(c.id)}
//             className={`flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50 dark:hover:bg-slate-900 ${
//               String(c.id) === activeId ? 'bg-teal-50 dark:bg-teal-500/10' : ''
//             }`}
//           >
//             <span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-200 text-sm font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-200">
//               {(c.customer?.name || 'V')[0].toUpperCase()}
//             </span>
//             <span className="min-w-0 flex-1">
//               <span className="flex items-center justify-between gap-2">
//                 <span className="truncate text-sm font-medium">{c.customer?.name || 'Visitor'}</span>
//                 <StatusBadge status={c.status} />
//               </span>
//               <span className="mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-400">
//                 {c.customer?.email || `Chat #${c.id}`} · {timeAgo(c.last_message_at)}
//               </span>
//             </span>
//           </button>
//         </li>
//       ))}
//     </ul>
//   )
// }

// /* ---------- thread ---------- */

// function MessageRow({ m, myId }) {
//   if (m.sender_type === 'system') {
//     return (
//       <p className="mx-auto w-fit max-w-[90%] rounded-full bg-amber-100 px-3 py-1 text-center text-xs font-medium text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
//         {m.body}
//       </p>
//     )
//   }

//   const fromCustomer = m.sender_type === 'customer'
//   const label = fromCustomer
//     ? null
//     : m.sender_type === 'ai'
//       ? 'Assistant'
//       : m.sender_id === myId
//         ? 'You'
//         : 'Teammate'

//   const bubble = fromCustomer
//     ? 'rounded-bl-md bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-100'
//     : m.sender_type === 'ai'
//       ? 'rounded-br-md border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
//       : 'rounded-br-md bg-teal-600 text-white'

//   return (
//     <div className={`flex ${fromCustomer ? 'justify-start' : 'justify-end'}`}>
//       <div className="max-w-[80%]">
//         {label && <p className="mb-0.5 px-1 text-right text-[11px] text-slate-400">{label}</p>}
//         <div className={`whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2 text-sm leading-relaxed ${bubble}`}>
//           {m.body}
//         </div>
//         <p className={`mt-0.5 px-1 text-[11px] text-slate-400 ${fromCustomer ? '' : 'text-right'}`}>
//           {clock(m.created_at)}
//         </p>
//       </div>
//     </div>
//   )
// }

// function Thread({ id, conversation, canAssign, onChanged, onBack }) {
//   const { user } = useAuth()
//   const messages = usePoll(`/conversations/${id}/messages`, 4000)
//   const team = usePoll(canAssign ? '/team' : null, 60000)
//   const [text, setText] = useState('')
//   const [busy, setBusy] = useState(false)
//   const [error, setError] = useState('')
//   const scroller = useRef(null)

//   const count = messages.data?.length ?? 0
//   const closed = conversation?.status === 'closed'

//   useEffect(() => {
//     const el = scroller.current
//     if (el) el.scrollTop = el.scrollHeight
//   }, [count])

//   const assignees = (team.data || []).filter(
//     (u) => u.is_active && u.roles.some((r) => ['agent', 'manager'].includes(r.name)),
//   )

//   async function send() {
//     const body = text.trim()
//     if (!body || busy) return

//     setBusy(true)
//     setError('')

//     try {
//       await api(`/conversations/${id}/reply`, { method: 'POST', body: { body } })
//       setText('')
//       messages.refresh()
//       onChanged()
//     } catch (err) {
//       setError(actionError(err, { 422: 'This chat is closed.', 403: 'This chat is not assigned to you.', 404: 'This chat no longer exists.' }))
//     } finally {
//       setBusy(false)
//     }
//   }

//   async function assign(e) {
//     const userId = Number(e.target.value)
//     if (!userId) return

//     setError('')

//     try {
//       await api(`/conversations/${id}/assign`, { method: 'POST', body: { user_id: userId } })
//       onChanged()
//     } catch (err) {
//       setError(actionError(err, { 422: 'You can only assign a chat to an agent or manager.', 404: 'That person was not found in your team.' }))
//     }
//   }

//   async function close() {
//     if (!window.confirm('Close this chat? The customer will not be able to send more messages.')) return

//     setError('')

//     try {
//       await api(`/conversations/${id}/close`, { method: 'POST' })
//       onChanged()
//       messages.refresh()
//     } catch (err) {
//       setError(actionError(err, { 403: 'This chat is not assigned to you.', 404: 'This chat no longer exists.' }))
//     }
//   }

//   function onKeyDown(e) {
//     if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
//       e.preventDefault()
//       send()
//     }
//   }

//   return (
//     <>
//       <div className="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
//         <button
//           type="button"
//           onClick={onBack}
//           className="rounded-lg border border-slate-300 px-2.5 py-1 text-sm lg:hidden dark:border-slate-700"
//         >
//           Back
//         </button>

//         <div className="min-w-0 flex-1">
//           <p className="truncate text-sm font-semibold">{conversation?.customer?.name || `Chat #${id}`}</p>
//           <p className="truncate text-xs text-slate-500 dark:text-slate-400">{conversation?.customer?.email || 'No email given'}</p>
//         </div>

//         {conversation && <StatusBadge status={conversation.status} />}

//         {canAssign && conversation && !closed && (
//           <select
//             value={conversation.assigned_user_id ?? ''}
//             onChange={assign}
//             aria-label="Assign to"
//             className="max-w-40 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
//           >
//           <option value="">{assignees.length ? 'Assign to...' : 'No agents or managers yet'}</option>
//             {assignees.map((u) => (
//               <option key={u.id} value={u.id}>
//                 {u.name}
//                 {u.online ? ' (online)' : ''}
//               </option>
//             ))}
//           </select>
//         )}

//         {conversation && !closed && (
//           <button
//             type="button"
//             onClick={close}
//             className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
//           >
//             Close chat
//           </button>
//         )}
//       </div>

//       <div ref={scroller} className="flex-1 space-y-3 overflow-y-auto p-4">
//         {messages.loading && !messages.data && <p className="text-sm text-slate-500">Loading...</p>}

//         {messages.error && !messages.data &&
//           (messages.error.status === 403 || messages.error.status === 404 ? (
//             <p className="rounded-xl bg-slate-100 p-4 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">
//               This chat was not found, or it is not available to you.
//             </p>
//           ) : (
//             <ErrorBox error={messages.error} />
//           ))}

//         {(messages.data || []).map((m) => (
//           <MessageRow key={m.id} m={m} myId={user.id} />
//         ))}
//       </div>

//       {closed ? (
//         <p className="border-t border-slate-200 px-4 py-3 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">
//           This chat is closed.
//         </p>
//       ) : (
//         <div className="border-t border-slate-200 p-3 dark:border-slate-800">
//           {error && (
//             <p role="alert" className="mb-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700 dark:bg-red-500/10 dark:text-red-300">
//               {error}
//             </p>
//           )}
//           {conversation?.status === 'ai' && (
//             <p className="mb-2 text-xs text-amber-700 dark:text-amber-300">
//               Sending a reply takes this chat over from the assistant.
//             </p>
//           )}
//           <div className="flex items-end gap-2">
//             <textarea
//               value={text}
//               onChange={(e) => setText(e.target.value)}
//               onKeyDown={onKeyDown}
//               maxLength={2000}
//               rows={2}
//               placeholder="Write a reply. Enter to send, Shift+Enter for a new line."
//               className="min-h-11 flex-1 resize-none rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-900"
//             />
//             <button
//               type="button"
//               onClick={send}
//               disabled={busy || !text.trim()}
//               className="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-50"
//             >
//               {busy ? 'Sending...' : 'Send'}
//             </button>
//           </div>
//         </div>
//       )}
//     </>
//   )
// }

// /* ---------- page ---------- */

// export default function Inbox() {
//   const { id } = useParams()
//   const navigate = useNavigate()
//   const { roles } = useAuth()
//   const [status, setStatus] = useState('')

//   const list = usePoll(`/conversations${status ? `?status=${status}` : ''}`, 8000)
//   const items = list.data || []
//   const current = items.find((c) => String(c.id) === id)
//   const canAssign = roles.includes('owner') || roles.includes('manager')

//   return (
//     <div className="space-y-4">
//       <h1 className="text-2xl font-bold tracking-tight">Inbox</h1>

//       <ErrorBox error={list.error && !list.data ? list.error : null} />

//       <div className="flex h-[calc(100vh-11rem)] min-h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
//         <section className={`${id ? 'hidden lg:flex' : 'flex'} w-full flex-col border-r border-slate-200 lg:w-80 lg:shrink-0 dark:border-slate-800`}>
//           <div className="flex gap-1 overflow-x-auto border-b border-slate-200 p-2 dark:border-slate-800">
//             {TABS.map(([value, label]) => (
//               <button
//                 key={value}
//                 type="button"
//                 onClick={() => setStatus(value)}
//                 className={`shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium transition ${
//                   status === value
//                     ? 'bg-teal-600 text-white'
//                     : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
//                 }`}
//               >
//                 {label}
//               </button>
//             ))}
//           </div>

//           <div className="flex-1 overflow-y-auto">
//             {list.loading && !list.data ? (
//               <p className="p-6 text-center text-sm text-slate-500">Loading...</p>
//             ) : (
//               <ConversationList items={items} activeId={id} onPick={(cid) => navigate(`/app/inbox/${cid}`)} />
//             )}
//           </div>
//         </section>

//         <section className={`${id ? 'flex' : 'hidden lg:flex'} min-w-0 flex-1 flex-col`}>
//           {id ? (
//             <Thread
//               key={id}
//               id={id}
//               conversation={current}
//               canAssign={canAssign}
//               onChanged={list.refresh}
//               onBack={() => navigate('/app/inbox')}
//             />
//           ) : (
//             <div className="grid flex-1 place-items-center p-6 text-center text-sm text-slate-500 dark:text-slate-400">
//               Pick a chat from the list to read it and reply.
//             </div>
//           )}
//         </section>
//       </div>
//     </div>
//   )
// }
import { useEffect, useRef, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../../api.js'
import { useAuth } from '../../auth.jsx'
import ErrorBox from '../../components/ErrorBox.jsx'
import { clock, timeAgo } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Inbox.css'

const STATUS = {
  ai: 'Assistant',
  waiting_human: 'Waiting',
  human: 'With a person',
  closed: 'Closed',
}

const TABS = [
  ['', 'All'],
  ['waiting_human', 'Waiting'],
  ['human', 'With a person'],
  ['ai', 'Assistant'],
  ['closed', 'Closed'],
]

function StatusBadge({ status }) {
  const key = STATUS[status] ? status : 'ai'

  return <span className={`ib-badge ${key}`}>{STATUS[key]}</span>
}

function Avatar({ name, seed }) {
  return <span className={`ib-avatar c${Number(seed) % 4}`}>{(name || 'V')[0].toUpperCase()}</span>
}

function actionError(err, fallbacks = {}) {
  if (err.status === 402) return 'Your trial or subscription has ended.'
  if (fallbacks[err.status]) return fallbacks[err.status]

  return err.message
}

/* ---------- list ---------- */

function ConversationList({ items, activeId, onPick }) {
  if (items.length === 0) return <p className="ib-note">No chats here yet.</p>

  return (
    <ul>
      {items.map((c) => (
        <li key={c.id}>
          <button
            type="button"
            onClick={() => onPick(c.id)}
            className={String(c.id) === activeId ? 'ib-item active' : 'ib-item'}
          >
            <Avatar name={c.customer?.name} seed={c.id} />
            <span className="ib-grow">
              <span className="ib-line">
                <span className="ib-name">{c.customer?.name || 'Visitor'}</span>
                <span className="ib-time">{timeAgo(c.last_message_at)}</span>
              </span>
              <span className="ib-line">
                <span className="ib-sub">{c.customer?.email || `Chat #${c.id}`}</span>
                <StatusBadge status={c.status} />
              </span>
            </span>
          </button>
        </li>
      ))}
    </ul>
  )
}

/* ---------- thread ---------- */

function MessageRow({ m, myId }) {
  if (m.sender_type === 'system') return <p className="ib-system">{m.body}</p>

  const fromCustomer = m.sender_type === 'customer'
  const label = fromCustomer
    ? null
    : m.sender_type === 'ai'
      ? 'Assistant'
      : m.sender_id === myId
        ? 'You'
        : 'Teammate'
  const kind = fromCustomer ? 'them' : m.sender_type === 'ai' ? 'bot' : 'agent'

  return (
    <div className={`ib-msg ${kind}`}>
      {label && <p className="ib-meta">{label}</p>}
      <div className="ib-bubble">{m.body}</div>
      <p className="ib-meta">{clock(m.created_at)}</p>
    </div>
  )
}

function Thread({ id, conversation, canAssign, onChanged, onBack }) {
  const { user } = useAuth()
  const messages = usePoll(`/conversations/${id}/messages`, 4000)
  const team = usePoll(canAssign ? '/team' : null, 60000)
  const [text, setText] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const scroller = useRef(null)

  const count = messages.data?.length ?? 0
  const closed = conversation?.status === 'closed'

  useEffect(() => {
    const el = scroller.current
    if (el) el.scrollTop = el.scrollHeight
  }, [count])

  const assignees = (team.data || []).filter(
    (u) => u.is_active && u.roles.some((r) => ['agent', 'manager'].includes(r.name)),
  )

  async function send() {
    const body = text.trim()
    if (!body || busy) return

    setBusy(true)
    setError('')

    try {
      await api(`/conversations/${id}/reply`, { method: 'POST', body: { body } })
      setText('')
      messages.refresh()
      onChanged()
    } catch (err) {
      setError(actionError(err, { 422: 'This chat is closed.', 403: 'This chat is not assigned to you.', 404: 'This chat no longer exists.' }))
    } finally {
      setBusy(false)
    }
  }

  async function assign(e) {
    const userId = Number(e.target.value)
    if (!userId) return

    setError('')

    try {
      await api(`/conversations/${id}/assign`, { method: 'POST', body: { user_id: userId } })
      onChanged()
    } catch (err) {
      setError(actionError(err, { 422: 'You can only assign a chat to an agent or manager.', 404: 'That person was not found in your team.' }))
    }
  }

  async function close() {
    if (!window.confirm('Close this chat? The customer will not be able to send more messages.')) return

    setError('')

    try {
      await api(`/conversations/${id}/close`, { method: 'POST' })
      onChanged()
      messages.refresh()
    } catch (err) {
      setError(actionError(err, { 403: 'This chat is not assigned to you.', 404: 'This chat no longer exists.' }))
    }
  }

  function onKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
      e.preventDefault()
      send()
    }
  }

  return (
    <>
      <div className="ib-head">
        <button type="button" onClick={onBack} className="ib-btn ib-back">Back</button>
        <Avatar name={conversation?.customer?.name} seed={id} />
        <div className="ib-grow">
          <p className="ib-name">{conversation?.customer?.name || `Chat #${id}`}</p>
          <p className="ib-sub">{conversation?.customer?.email || 'No email given'}</p>
        </div>

        {conversation && <StatusBadge status={conversation.status} />}

        {canAssign && conversation && !closed && (
          <select value={conversation.assigned_user_id ?? ''} onChange={assign} aria-label="Assign to" className="ib-btn ib-assign">
            <option value="">{assignees.length ? 'Assign to...' : 'No agents or managers yet'}</option>
            {assignees.map((u) => (
              <option key={u.id} value={u.id}>
                {u.name}
                {u.online ? ' (online)' : ''}
              </option>
            ))}
          </select>
        )}

        {conversation && !closed && (
          <button type="button" onClick={close} className="ib-btn">Close chat</button>
        )}
      </div>

      {/* Assign ya close ka error band chat mein bhi nazar aaye */}
      {error && <p role="alert" className="ib-error">{error}</p>}

      <div ref={scroller} className="ib-messages">
        {messages.loading && !messages.data && <p className="ib-note">Loading...</p>}

        {messages.error && !messages.data &&
          (messages.error.status === 403 || messages.error.status === 404 ? (
            <p className="ib-note">This chat was not found, or it is not available to you.</p>
          ) : (
            <ErrorBox error={messages.error} />
          ))}

        {(messages.data || []).map((m) => (
          <MessageRow key={m.id} m={m} myId={user.id} />
        ))}
      </div>

      {closed ? (
        <p className="ib-closed">This chat is closed.</p>
      ) : (
        <div className="ib-composer">
          {conversation?.status === 'ai' && (
            <p className="ib-warn">Sending a reply takes this chat over from the assistant.</p>
          )}
          <div className="ib-write">
            <textarea
              value={text}
              onChange={(e) => setText(e.target.value)}
              onKeyDown={onKeyDown}
              maxLength={2000}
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

/* ---------- page ---------- */

export default function Inbox() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { roles } = useAuth()
  const [status, setStatus] = useState('')

  const list = usePoll(`/conversations${status ? `?status=${status}` : ''}`, 8000)
  const items = list.data || []
  const current = items.find((c) => String(c.id) === id)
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
              <ConversationList items={items} activeId={id} onPick={(cid) => navigate(`/app/inbox/${cid}`)} />
            )}
          </div>
        </section>

        <section className="ib-thread">
          {id ? (
            <Thread
              key={id}
              id={id}
              conversation={current}
              canAssign={canAssign}
              onChanged={list.refresh}
              onBack={() => navigate('/app/inbox')}
            />
          ) : (
            <div className="ib-empty">
              <h2>Your conversations</h2>
              <p>Pick a chat from the list to read it and reply.</p>
            </div>
          )}
        </section>
      </div>
    </div>
  )
}