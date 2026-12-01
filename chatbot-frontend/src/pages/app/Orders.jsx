import { useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import Pager from '../../components/Pager.jsx'
import { timeAgo } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Orders.css'

const TONES = {
  completed: 'good', fulfilled: 'good',
  processing: 'busy', unfulfilled: 'busy', in_progress: 'busy', partially_fulfilled: 'busy', scheduled: 'busy',
  pending: 'wait', 'on-hold': 'wait', on_hold: 'wait',
  cancelled: 'bad', failed: 'bad', refunded: 'bad', restocked: 'bad',
}

const date = (iso) => (iso ? new Date(iso).toLocaleDateString('en', { day: 'numeric', month: 'short', year: 'numeric' }) : '-')

export default function Orders() {
  const [page, setPage] = useState(1)
  const [text, setText] = useState('')
  const [search, setSearch] = useState('')
  const [storeId, setStoreId] = useState('')
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState(null)

  const params = new URLSearchParams({ page })
  if (search) params.set('search', search)
  if (storeId) params.set('store_id', storeId)

  const list = usePoll(`/orders?${params}`, 10000)
  const orders = list.data?.orders
  const stores = list.data?.stores || []
  const rows = orders?.data || []

  function find(e) {
    e.preventDefault()
    setPage(1)
    setSearch(text.trim())
  }

  async function sync() {
    setBusy(true)
    setMessage(null)

    try {
      await api('/orders/sync', { method: 'POST' })
      setMessage({ ok: true, text: 'Sync started. New orders will appear here shortly.' })
      list.refresh()
    } catch (err) {
      setMessage({ ok: false, text: err.status === 429 ? 'Too many requests. Please wait a minute.' : err.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="rd-stack or">
      <header className="or-hero">
        <div>
          <h1>Every order, <em>one place.</em></h1>
          <p>{orders ? `${orders.total} order${orders.total === 1 ? '' : 's'} from your connected stores.` : 'Loading your orders...'}</p>
        </div>
        <button type="button" onClick={sync} disabled={busy}>{busy ? 'Starting...' : 'Sync now'}</button>
      </header>

      {message && <p role="status" className={message.ok ? 'or-note' : 'or-note bad'}>{message.text}</p>}

      {stores.length > 0 && (
        <ul className="or-stores">
          {stores.map((s) => (
            <li key={s.id}>
              <b>{s.name}</b>
              <span>{s.last_synced_at ? `synced ${timeAgo(s.last_synced_at)}` : 'not synced yet'}</span>
              {s.last_error && <small>{s.last_error}</small>}
            </li>
          ))}
        </ul>
      )}

      <form onSubmit={find} className="or-filters">
        <input value={text} onChange={(e) => setText(e.target.value)} maxLength={100} placeholder="Search by order number, name or email" aria-label="Search orders" />
        <select value={storeId} onChange={(e) => { setStoreId(e.target.value); setPage(1) }} aria-label="Store">
          <option value="">All stores</option>
          {stores.map((s) => (
            <option key={s.id} value={s.id}>{s.name}</option>
          ))}
        </select>
        <button type="submit">Search</button>
      </form>

      <ErrorBox error={list.error && !list.data ? list.error : null} />

      {list.data && rows.length === 0 && (
        <p className="or-empty">{search || storeId ? 'No orders match.' : 'No orders yet. Press "Sync now" to bring them in.'}</p>
      )}

      {rows.length > 0 && (
        <ul className="or-list">
          {rows.map((o) => (
            <li key={o.id}>
              <div className="or-id">
                <strong>{o.number}</strong>
                <span>{date(o.placed_at)}</span>
              </div>
              <div className="or-who">
                <b>{o.customer_name || o.customer_email || 'Customer not shared'}</b>
                <span>{o.customer_name ? o.customer_email : ''}</span>
              </div>
              <p className="or-items">{(o.items || []).map((i) => `${i.quantity} x ${i.name}`).join(', ') || 'No items'}</p>
              <div className="or-money">
                <strong>{o.total ?? '-'} {o.currency}</strong>
                <span>{(o.payment || '').replaceAll('_', ' ')}</span>
              </div>
              <div className="or-state">
                <span className={`or-badge ${TONES[o.status] || 'wait'}`}>{o.status_label}</span>
                <small>{o.store?.name}</small>
              </div>
            </li>
          ))}
        </ul>
      )}

      {orders && <Pager page={orders.current_page} last={orders.last_page} onPage={setPage} />}
    </div>
  )
}