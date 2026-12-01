import { useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../../api.js'
import BizStatus from '../../components/BizStatus.jsx'
import ErrorBox from '../../components/ErrorBox.jsx'
import Problems from '../../components/Problems.jsx'
import { dateOnly } from '../../format.js'
import { problems } from '../../problems.js'
import { usePoll } from '../../usePoll.js'
import './Businesses.css'

const toEndOfDay = (d) => (d ? `${d} 23:59:59` : null)

function Editor({ b, plans, onSaved }) {
  const [status, setStatus] = useState(b.status)
  const [planId, setPlanId] = useState(b.plan_id ? String(b.plan_id) : '')
  const [trialEnds, setTrialEnds] = useState(dateOnly(b.trial_ends_at))
  const [subEnds, setSubEnds] = useState(dateOnly(b.subscription_ends_at))
  const [busy, setBusy] = useState(false)
  const [list, setList] = useState([])
  const [saved, setSaved] = useState(false)

  const [days, setDays] = useState(7)
  const [extraBusy, setExtraBusy] = useState(false)
  const [extraError, setExtraError] = useState('')

  async function save(e) {
    e.preventDefault()
    setBusy(true)
    setList([])
    setSaved(false)

    try {
      await api(`/admin/businesses/${b.id}`, {
        method: 'PATCH',
        body: {
          status,
          plan_id: planId === '' ? null : Number(planId),
          trial_ends_at: toEndOfDay(trialEnds),
          subscription_ends_at: toEndOfDay(subEnds),
        },
      })
      setSaved(true)
      onSaved()
    } catch (err) {
      setList(problems(err))
    } finally {
      setBusy(false)
    }
  }

  async function extend() {
    setExtraBusy(true)
    setExtraError('')

    try {
      await api(`/admin/businesses/${b.id}/extend-trial`, { method: 'POST', body: { days: Number(days) } })
      onSaved()
    } catch (err) {
      setExtraError(err.status === 422 && !err.errors?.days ? 'Unsuspend this business first.' : problems(err)[0])
    } finally {
      setExtraBusy(false)
    }
  }

  return (
    <>
      <dl className="bz-stats">
        {[
          ['Users', b.users_count],
          ['Conversations (all time)', b.conversations_count],
          ['Open tickets', b.open_tickets_count],
          ['Created', dateOnly(b.created_at)],
        ].map(([k, v]) => (
          <div key={k}>
            <dt>{k}</dt>
            <dd>{v}</dd>
          </div>
        ))}
      </dl>

      <div className="bz-split">
        <form onSubmit={save} className="bz-panel">
          <h2>Subscription</h2>

          <label className="bz-field">
            <span>Status</span>
            <select value={status} onChange={(e) => setStatus(e.target.value)}>
              <option value="trial">Trial</option>
              <option value="active">Active (paid)</option>
              <option value="expired">Expired</option>
              <option value="suspended">Suspended</option>
            </select>
          </label>

          <label className="bz-field">
            <span>Plan</span>
            <select value={planId} onChange={(e) => setPlanId(e.target.value)}>
              <option value="">No plan (no limits)</option>
              {plans.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.name}
                  {p.is_active ? '' : ' (inactive)'}
                </option>
              ))}
            </select>
          </label>

          <div className="bz-dates">
            <label className="bz-field">
              <span>Trial ends</span>
              <input type="date" value={trialEnds} onChange={(e) => setTrialEnds(e.target.value)} />
            </label>
            <label className="bz-field">
              <span>Subscription ends</span>
              <input type="date" value={subEnds} onChange={(e) => setSubEnds(e.target.value)} />
            </label>
          </div>

          <p className="bz-hint">
            Access lasts until the end of the chosen day (UTC). An active subscription with no end date never expires. To
            start a paid plan: set status to Active, choose the plan, and set the subscription end date.
          </p>

          <Problems list={list} />

          <div className="bz-actions">
            <button type="submit" disabled={busy} className="bz-primary">
              {busy ? 'Saving...' : 'Save'}
            </button>
            {saved && <span className="bz-saved">Saved</span>}
          </div>
        </form>

        <div className="bz-panel dark-panel">
          <h2>Extend trial</h2>
          <p>
            Adds days to the trial. This also puts the business back on trial status, so use it for trial or expired
            businesses.
          </p>
          <div className="bz-actions">
            <input type="number" min={1} max={365} value={days} onChange={(e) => setDays(e.target.value)} aria-label="Days" />
            <span>days</span>
            <button type="button" onClick={extend} disabled={extraBusy || !days} className="bz-primary">
              {extraBusy ? 'Extending...' : 'Extend'}
            </button>
          </div>
          {extraError && <p className="bz-error">{extraError}</p>}
        </div>
      </div>
    </>
  )
}

export default function BusinessDetail() {
  const { id } = useParams()
  const navigate = useNavigate()
  const biz = usePoll(`/admin/businesses/${id}`, 30000)
  const plans = usePoll('/admin/plans', 60000)

  const b = biz.data

  return (
    <div className="rd-stack bz">
      <button type="button" onClick={() => navigate('/app/businesses')} className="bz-back">
        &larr; All businesses
      </button>

      {biz.loading && !b && <p className="rd-muted">Loading...</p>}

      {biz.error && !b &&
        (biz.error.status === 404 ? (
          <p className="bz-empty">This business was not found.</p>
        ) : (
          <ErrorBox error={biz.error} />
        ))}

      {b && (
        <>
          <div className="bz-hero">
            <span className="bz-avatar">{(b.name || '?')[0].toUpperCase()}</span>
            <div>
              <h1>{b.name}</h1>
              <p>{b.email || 'No email'} · current plan {b.plan?.name || 'none'}</p>
            </div>
            <BizStatus status={b.status} />
          </div>

          <Editor key={b.updated_at} b={b} plans={plans.data || []} onSaved={biz.refresh} />
        </>
      )}
    </div>
  )
}