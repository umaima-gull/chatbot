import { useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import Problems from '../../components/Problems.jsx'
import { problems } from '../../problems.js'
import { usePoll } from '../../usePoll.js'
import './Admin.css'

const EMPTY = {
  name: '',
  slug: '',
  description: '',
  max_team_members: 3,
  max_knowledge_sources: 10,
  max_monthly_conversations: 100,
  is_active: true,
}

const slugify = (s) =>
  s
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')

function PlanForm({ plan, onDone, onCancel }) {
  const editing = Boolean(plan)
  const [f, setF] = useState(plan ? { ...EMPTY, ...plan, description: plan.description ?? '' } : EMPTY)
  const [slugTouched, setSlugTouched] = useState(editing)
  const [busy, setBusy] = useState(false)
  const [list, setList] = useState([])

  const set = (key) => (value) => setF((x) => ({ ...x, [key]: value }))

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setList([])

    try {
      await api(editing ? `/admin/plans/${plan.id}` : '/admin/plans', {
        method: editing ? 'PATCH' : 'POST',
        body: {
          name: f.name.trim(),
          slug: f.slug.trim(),
          description: f.description.trim() || null,
          max_team_members: Number(f.max_team_members),
          max_knowledge_sources: Number(f.max_knowledge_sources),
          max_monthly_conversations: Number(f.max_monthly_conversations),
          is_active: f.is_active,
        },
      })
      onDone()
    } catch (err) {
      setList(problems(err))
    } finally {
      setBusy(false)
    }
  }

  const number = (key, label) => (
    <label className="ad-field">
      <span>{label}</span>
      <input type="number" min={1} value={f[key]} onChange={(e) => set(key)(e.target.value)} />
    </label>
  )

  return (
    <form onSubmit={submit} className="ad-form" noValidate>
      <h2>{editing ? `Edit ${plan.name}` : 'New plan'}</h2>

      <div className="ad-two">
        <label className="ad-field">
          <span>Name</span>
          <input
            value={f.name}
            maxLength={100}
            onChange={(e) => {
              set('name')(e.target.value)
              if (!slugTouched) set('slug')(slugify(e.target.value))
            }}
          />
        </label>
        <label className="ad-field">
          <span>Slug</span>
          <input
            value={f.slug}
            maxLength={100}
            onChange={(e) => {
              setSlugTouched(true)
              set('slug')(e.target.value)
            }}
          />
          <small>Letters, numbers, dashes. Must be unique.</small>
        </label>
      </div>

      <label className="ad-field">
        <span>Description</span>
        <textarea value={f.description} onChange={(e) => set('description')(e.target.value)} maxLength={1000} rows={2} />
      </label>

      <div className="ad-three">
        {number('max_team_members', 'Team members')}
        {number('max_knowledge_sources', 'Knowledge sources')}
        {number('max_monthly_conversations', 'Chats per month')}
      </div>

      <label className="ad-check">
        <input type="checkbox" checked={f.is_active} onChange={(e) => set('is_active')(e.target.checked)} />
        <span>Active (shown on the public pricing list)</span>
      </label>

      <Problems list={list} />

      <div className="ad-actions">
        <button type="submit" disabled={busy || !f.name.trim() || !f.slug.trim()} className="ad-primary">
          {busy ? 'Saving...' : editing ? 'Save changes' : 'Create plan'}
        </button>
        <button type="button" onClick={onCancel} className="ad-ghost">Cancel</button>
      </div>
    </form>
  )
}

export default function Plans() {
  const list = usePoll('/admin/plans', 60000)
  const [adding, setAdding] = useState(false)
  const [editingId, setEditingId] = useState(null)

  const plans = list.data || []

  function done() {
    setAdding(false)
    setEditingId(null)
    list.refresh()
  }

  return (
    <div className="rd-stack ad">
      <div className="rd-head">
        <h1>Plans</h1>
        {!adding && (
          <button
            type="button"
            onClick={() => {
              setAdding(true)
              setEditingId(null)
            }}
            className="ad-primary"
          >
            New plan
          </button>
        )}
      </div>

      <p className="rd-muted">
        Limits apply to every business on the plan: team members, knowledge sources and new chats per month. Changing a plan
        affects its businesses right away.
      </p>

      <ErrorBox error={list.error && !list.data ? list.error : null} />
      {list.loading && !list.data && <p className="rd-muted">Loading...</p>}

      {adding && <PlanForm onDone={done} onCancel={() => setAdding(false)} />}

      <ul className="ad-plans">
        {plans.map((p) =>
          editingId === p.id ? (
            <li key={p.id} className="ad-wide">
              <PlanForm plan={p} onDone={done} onCancel={() => setEditingId(null)} />
            </li>
          ) : (
            <li key={p.id} className="ad-plan">
              <div className="ad-top">
                <span className="ad-slug">{p.slug}</span>
                <span className={p.is_active ? 'ad-status on' : 'ad-status'}>{p.is_active ? 'Active' : 'Inactive'}</span>
              </div>
              <h3>{p.name}</h3>
              {p.description && <p className="ad-desc">{p.description}</p>}
              <dl>
                <div><dt>team members</dt><dd>{p.max_team_members}</dd></div>
                <div><dt>knowledge sources</dt><dd>{p.max_knowledge_sources}</dd></div>
                <div><dt>chats/month</dt><dd>{p.max_monthly_conversations}</dd></div>
              </dl>
              <button
                type="button"
                onClick={() => {
                  setEditingId(p.id)
                  setAdding(false)
                }}
                className="ad-ghost"
              >
                Edit
              </button>
            </li>
          ),
        )}
      </ul>
    </div>
  )
}