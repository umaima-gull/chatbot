import { useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import Pager from '../../components/Pager.jsx'
import { timeAgo } from '../../format.js'
import { problems } from '../../problems.js'
import { usePoll } from '../../usePoll.js'
import './Admin.css'

const STATUSES = [
  ['new', 'New'],
  ['contacted', 'Contacted'],
  ['agreed', 'Agreed'],
  ['closed', 'Closed'],
]

const TABS = [['', 'All'], ...STATUSES]

export default function SalesRequests() {
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [error, setError] = useState('')

  const query = new URLSearchParams({ page: String(page) })
  if (status) query.set('status', status)

  const list = usePoll(`/admin/sales-requests?${query}`, 20000)
  const plans = usePoll('/admin/plans', 60000)

  const rows = list.data?.data || []
  const planName = (id) => plans.data?.find((p) => p.id === id)?.name

  async function change(id, value) {
    setError('')

    try {
      await api(`/admin/sales-requests/${id}`, { method: 'PATCH', body: { status: value } })
      list.refresh()
    } catch (err) {
      setError(problems(err)[0])
    }
  }

  return (
    <div className="rd-stack ad">
      <div className="rd-head">
        <h1>Sales requests</h1>
      </div>
      <p className="rd-muted">
        People who used the Contact sales form. Reach out yourself, then update the status here. No email is sent to you
        automatically yet, so check this page regularly.
      </p>

      <div className="ad-tabs">
        {TABS.map(([value, label]) => (
          <button
            key={value}
            type="button"
            onClick={() => {
              setStatus(value)
              setPage(1)
            }}
            className={status === value ? 'ad-tab active' : 'ad-tab'}
          >
            {label}
          </button>
        ))}
      </div>

      <ErrorBox error={list.error && !list.data ? list.error : null} />
      {error && <p role="alert" className="ad-error">{error}</p>}
      {list.loading && !list.data && <p className="rd-muted">Loading...</p>}

      {list.data &&
        (rows.length === 0 ? (
          <p className="ad-empty">No requests here.</p>
        ) : (
          <ul className="ad-requests">
            {rows.map((r) => (
              <li key={r.id} className={`ad-request ${r.status}`}>
                <div className="ad-person">
                  <span className="ad-avatar">{(r.name || '?')[0].toUpperCase()}</span>
                  <div>
                    <h3>{r.name}</h3>
                    <p>
                      <a href={`mailto:${r.email}`}>{r.email}</a>
                      {r.phone ? ` · ${r.phone}` : ''} · {timeAgo(r.created_at)}
                      {r.plan_id ? ` · interested in ${planName(r.plan_id) || 'a plan'}` : ''}
                    </p>
                  </div>
                  <select value={r.status} onChange={(e) => change(r.id, e.target.value)} aria-label="Status">
                    {STATUSES.map(([value, label]) => (
                      <option key={value} value={value}>{label}</option>
                    ))}
                  </select>
                </div>
                {r.message && <p className="ad-message">{r.message}</p>}
              </li>
            ))}
          </ul>
        ))}

      <Pager page={list.data?.current_page || 1} last={list.data?.last_page} onPage={setPage} />
    </div>
  )
}