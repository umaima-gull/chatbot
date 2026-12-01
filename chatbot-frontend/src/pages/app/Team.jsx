import { useState } from 'react'
import { api } from '../../api.js'
import { useAuth } from '../../auth.jsx'
import ErrorBox from '../../components/ErrorBox.jsx'
import { timeAgo } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Team.css'

const ROLE_LABELS = { owner: 'Owner', manager: 'Manager', agent: 'Agent' }

function roleOf(u) {
  return ['owner', 'manager', 'agent'].find((r) => u.roles.some((x) => x.name === r)) || 'agent'
}

function problem(err, fallbacks = {}) {
  if (err.status === 402) return 'Your trial or subscription has ended.'
  if (fallbacks[err.status]) return fallbacks[err.status]

  return err.message
}

function InviteForm({ isOwner, usage, onInvited }) {
  const [email, setEmail] = useState('')
  const [role, setRole] = useState('agent')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [result, setResult] = useState(null)

  const team = usage?.team_members
  const limit = team?.limit
  const used = team ? team.used + team.pending_invitations : 0
  const full = limit != null && used >= limit

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setError('')
    setResult(null)

    try {
      const res = await api('/team/invite', { method: 'POST', body: { email: email.trim(), role } })
      const link = res.token ? `${window.location.origin}/accept-invitation?token=${res.token}` : null
      setResult({ email: email.trim(), link })
      setEmail('')
      onInvited()
    } catch (err) {
      if (err.status === 422 && err.errors?.email) setError(err.errors.email[0])
      else if (err.status === 422) setError('Your plan\'s team limit has been reached.')
      else setError(problem(err, { 403: 'A manager can only invite agents.' }))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="tm-invite">
      <div className="tm-invite-head">
        <h2>Invite a teammate</h2>
        {team && (
          <div className="tm-seats">
            <span>
              {used} / {limit ?? 'no limit'} seats used
              {team.pending_invitations > 0 ? ` (${team.pending_invitations} invited)` : ''}
            </span>
            {limit ? (
              <div className="tm-bar">
                <div style={{ width: `${Math.min(100, (used / limit) * 100)}%` }} />
              </div>
            ) : null}
          </div>
        )}
      </div>

      <form onSubmit={submit} className="tm-form" noValidate>
        <input
          type="email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          placeholder="name@company.com"
          aria-label="Email"
        />
        <select value={role} onChange={(e) => setRole(e.target.value)} aria-label="Role">
          <option value="agent">Agent</option>
          {isOwner && <option value="manager">Manager</option>}
        </select>
        <button type="submit" disabled={busy || !email.trim() || full}>
          {busy ? 'Sending...' : 'Send invite'}
        </button>
      </form>

      {full && <p className="tm-note warn">Your plan's team limit is reached. Contact sales to add more seats.</p>}
      {error && <p role="alert" className="tm-note error">{error}</p>}

      {result && (
        <div className="tm-note success">
          <p>Invitation created for {result.email}. An email has been queued.</p>
          {result.link && (
            <p className="tm-link">
              <b>Development only:</b> emails are not delivered yet, so open this link to accept the invitation:{' '}
              <span>{result.link}</span>
            </p>
          )}
        </div>
      )}
    </div>
  )
}

export default function Team() {
  const { user, roles } = useAuth()
  const isOwner = roles.includes('owner')
  const team = usePoll('/team', 15000)
  const usage = usePoll('/usage', 30000)
  const [error, setError] = useState('')
  const [busyId, setBusyId] = useState(null)

  const members = team.data || []

  // Manager sirf agents ko manage kar sakta hai, owner ko koi nahi
  const canToggle = (u) => u.id !== user.id && roleOf(u) !== 'owner' && (isOwner || roleOf(u) === 'agent')

  async function toggle(u) {
    if (u.is_active && !window.confirm(`Deactivate ${u.name}? They will be logged out and cannot log in until you reactivate them.`)) {
      return
    }

    setBusyId(u.id)
    setError('')

    try {
      await api(`/team/${u.id}/toggle`, { method: 'PATCH' })
      team.refresh()
    } catch (err) {
      setError(
        problem(err, {
          403: isOwner ? 'The owner cannot be deactivated.' : 'A manager can only manage agents.',
          404: 'That person was not found in your team.',
          422: 'You cannot deactivate yourself.',
        }),
      )
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="rd-stack">
      <div className="rd-head">
        <div>
          <h1>Team members</h1>
          <p>Invite teammates and manage their access.</p>
        </div>
      </div>

      <ErrorBox error={team.error && !team.data ? team.error : null} />

      <InviteForm
        isOwner={isOwner}
        usage={usage.data}
        onInvited={() => {
          team.refresh()
          usage.refresh()
        }}
      />

      {error && <p role="alert" className="tm-note error">{error}</p>}

      {team.loading && !team.data ? (
        <p className="rd-muted">Loading...</p>
      ) : (
        <ul className="tm-grid">
          {members.map((u) => {
            const role = roleOf(u)

            return (
              <li key={u.id} className={u.is_active ? `tm-card ${role}` : `tm-card ${role} off`}>
                <div className="tm-who">
                  <span className="tm-avatar">
                    {u.name[0].toUpperCase()}
                    {u.is_active && u.online && <i />}
                  </span>
                  <div>
                    <p className="tm-name">
                      {u.name}
                      {u.id === user.id && <small> (you)</small>}
                    </p>
                    <span className="tm-role">{ROLE_LABELS[role]}</span>
                  </div>
                </div>

                <p className="tm-email">{u.email}</p>

                <div className="tm-foot">
                  {u.is_active ? (
                    <span>{u.online ? 'Online' : u.last_seen_at ? `Seen ${timeAgo(u.last_seen_at)}` : 'Offline'}</span>
                  ) : (
                    <span className="tm-off">Deactivated</span>
                  )}

                  {canToggle(u) && (
                    <button type="button" onClick={() => toggle(u)} disabled={busyId === u.id}>
                      {u.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  )}
                </div>
              </li>
            )
          })}
        </ul>
      )}
    </div>
  )
}