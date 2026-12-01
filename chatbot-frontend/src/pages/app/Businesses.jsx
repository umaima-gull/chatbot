import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import BizStatus from '../../components/BizStatus.jsx'
import ErrorBox from '../../components/ErrorBox.jsx'
import Pager from '../../components/Pager.jsx'
import { dateOnly } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Businesses.css'

const TABS = [
  ['', 'All'],
  ['trial', 'Trial'],
  ['active', 'Active'],
  ['expired', 'Expired'],
  ['suspended', 'Suspended'],
]

export default function Businesses() {
  const navigate = useNavigate()
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)

  const query = new URLSearchParams({ page: String(page) })
  if (status) query.set('status', status)

  const list = usePoll(`/admin/businesses?${query}`, 30000)
  const rows = list.data?.data || []

  return (
    <div className="rd-stack bz">
      <div className="rd-head">
        <h1>Businesses</h1>
      </div>

      <div className="bz-tabs">
        {TABS.map(([value, label]) => (
          <button
            key={value}
            type="button"
            onClick={() => {
              setStatus(value)
              setPage(1)
            }}
            className={status === value ? 'bz-tab active' : 'bz-tab'}
          >
            {label}
          </button>
        ))}
      </div>

      <ErrorBox error={list.error && !list.data ? list.error : null} />
      {list.loading && !list.data && <p className="rd-muted">Loading...</p>}

      {list.data &&
        (rows.length === 0 ? (
          <p className="bz-empty">No businesses here.</p>
        ) : (
          <ul className="bz-grid">
            {rows.map((b) => (
              <li key={b.id}>
                <button type="button" onClick={() => navigate(`/app/businesses/${b.id}`)} className="bz-card">
                  <span className="bz-top">
                    <span className="bz-avatar">{(b.name || '?')[0].toUpperCase()}</span>
                    <BizStatus status={b.status} />
                  </span>
                  <span className="bz-name">{b.name}</span>
                  <span className="bz-sub">{b.email || 'no email'}</span>
                  <span className="bz-chips">
                    <span>{b.users_count} user{b.users_count === 1 ? '' : 's'}</span>
                    <span>plan {b.plan?.name || 'none'}</span>
                  </span>
                  <span className="bz-foot">
                    {b.status === 'active'
                      ? `Subscription ends ${dateOnly(b.subscription_ends_at) || 'never'}`
                      : `Trial ends ${dateOnly(b.trial_ends_at) || '-'}`}
                  </span>
                </button>
              </li>
            ))}
          </ul>
        ))}

      <Pager page={list.data?.current_page || 1} last={list.data?.last_page} onPage={setPage} />
    </div>
  )
}