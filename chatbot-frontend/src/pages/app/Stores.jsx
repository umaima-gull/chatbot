import { useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import Problems from '../../components/Problems.jsx'
import StoreTools from '../../components/StoreTools.jsx'
import { timeAgo } from '../../format.js'
import { problems } from '../../problems.js'
import { usePoll } from '../../usePoll.js'
import './Stores.css'

const PLATFORMS = {
  shopify: {
    label: 'Shopify',
    urlHint: 'https://your-store.myshopify.com',
    fields: [
      ['client_id', 'Client ID (from the Shopify Dev Dashboard)'],
      ['client_secret', 'Client secret'],
      ['access_token', 'Or an Admin API access token (optional)'],
    ],
  },
  woocommerce: {
    label: 'WooCommerce',
    urlHint: 'https://your-store.com',
    fields: [
      ['consumer_key', 'Consumer key'],
      ['consumer_secret', 'Consumer secret'],
    ],
  },
  custom: {
    label: 'Custom website',
    urlHint: 'https://your-store.com',
    fields: [
      ['api_key', 'API key (optional)'],
      ['webhook_secret', 'Webhook secret (optional)'],
    ],
  },
}

const STATUS = {
  pending: 'Not tested yet',
  connected: 'Connected',
  error: 'Error',
}

function StoreForm({ store, onDone, onCancel }) {
  const editing = Boolean(store)
  const [platform, setPlatform] = useState(store?.platform ?? 'shopify')
  const [name, setName] = useState(store?.name ?? '')
  const [url, setUrl] = useState(store?.store_url ?? '')
  const [creds, setCreds] = useState({})
  const [busy, setBusy] = useState(false)
  const [list, setList] = useState([])

  const spec = PLATFORMS[platform]

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setList([])

    const credentials = {}
    for (const [key] of spec.fields) {
      const value = (creds[key] || '').trim()
      if (value) credentials[key] = value
    }

    const body = { name: name.trim(), store_url: url.trim() }

    if (!editing) body.platform = platform

    // Shopify aur WooCommerce ko chabiyan chahiye; edit mein sirf jo likhi jayein wohi badalti hain
    if ((!editing && platform !== 'custom') || Object.keys(credentials).length) body.credentials = credentials

    try {
      await api(editing ? `/stores/${store.id}` : '/stores', { method: editing ? 'PATCH' : 'POST', body })
      onDone()
    } catch (err) {
      setList(problems(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="st-form" noValidate>
      <h2>{editing ? `Edit ${store.name}` : 'Add a store'}</h2>

      {editing ? (
        <p className="st-muted">Platform: {spec.label} (cannot be changed)</p>
      ) : (
        <label className="st-field wide">
          <span>Platform</span>
          <select
            value={platform}
            onChange={(e) => {
              setPlatform(e.target.value)
              setCreds({})
            }}
          >
            {Object.entries(PLATFORMS).map(([value, p]) => (
              <option key={value} value={value}>{p.label}</option>
            ))}
          </select>
        </label>
      )}

      <div className="st-fields">
        <label className="st-field">
          <span>Store name</span>
          <input value={name} onChange={(e) => setName(e.target.value)} maxLength={100} />
        </label>

        <label className="st-field">
          <span>Store URL</span>
          <input value={url} onChange={(e) => setUrl(e.target.value)} placeholder={spec.urlHint} />
          <small>Must start with https:// and be a public website.</small>
        </label>

        {spec.fields.map(([key, label]) => (
          <label key={key} className="st-field">
            <span>{label}</span>
            <input
              type="password"
              autoComplete="off"
              value={creds[key] || ''}
              onChange={(e) => setCreds((c) => ({ ...c, [key]: e.target.value }))}
              placeholder={editing && store.credentials_set?.includes(key) ? 'Saved. Leave blank to keep it.' : ''}
            />
          </label>
        ))}
      </div>

      <p className="st-muted">Keys are stored encrypted and are never shown again. To change one, type the new value.</p>

      <Problems list={list} />

      <div className="st-actions">
        <button type="submit" disabled={busy || !name.trim() || !url.trim()} className="st-primary">
          {busy ? 'Saving...' : editing ? 'Save changes' : 'Add store'}
        </button>
        <button type="button" onClick={onCancel} className="st-ghost">Cancel</button>
      </div>
    </form>
  )
}

export default function Stores() {
  const list = usePoll('/stores', 30000)
  const [adding, setAdding] = useState(false)
  const [editingId, setEditingId] = useState(null)
  const [error, setError] = useState('')
  const [busyId, setBusyId] = useState(null)

  const stores = list.data || []

  function done() {
    setAdding(false)
    setEditingId(null)
    list.refresh()
  }

  async function remove(s) {
    if (!window.confirm(`Delete "${s.name}"? Your chatbot will be unlinked from it.`)) return

    setBusyId(s.id)
    setError('')

    try {
      await api(`/stores/${s.id}`, { method: 'DELETE' })
      list.refresh()
    } catch (err) {
      if (err.status === 404) list.refresh()
      else setError(problems(err)[0])
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="rd-stack st">
      <div className="rd-head">
        <h1>Stores</h1>
        {!adding && (
          <button
            type="button"
            onClick={() => {
              setAdding(true)
              setEditingId(null)
            }}
            className="st-primary"
          >
            Add store
          </button>
        )}
      </div>

      <p className="rd-banner">
        You can test the connection and look up an order for each store. The chatbot does not use your store yet, and
        products and orders are not synced.
      </p>

      <ErrorBox error={list.error && !list.data ? list.error : null} />

      {adding && <StoreForm onDone={done} onCancel={() => setAdding(false)} />}

      {error && <p role="alert" className="st-error">{error}</p>}

      {list.loading && !list.data && <p className="rd-muted">Loading...</p>}

      {list.data && stores.length === 0 && !adding && <p className="st-empty">No stores yet.</p>}

      <ul className="st-grid">
        {stores.map((s) => {
          if (editingId === s.id) {
            return (
              <li key={s.id} className="st-editing">
                <StoreForm store={s} onDone={done} onCancel={() => setEditingId(null)} />
              </li>
            )
          }

          const status = STATUS[s.status] ? s.status : 'pending'
          const label = PLATFORMS[s.platform]?.label || s.platform

          return (
            <li key={s.id} className={`st-card ${s.platform}`}>
              <div className="st-top">
                <span className="st-icon">{label[0].toUpperCase()}</span>
                <span className={`st-status ${status}`}>{STATUS[status]}</span>
              </div>

              <div>
                <h3>{s.name}</h3>
                <p className="st-url">{s.store_url || 'no URL'}</p>
              </div>

              <p className="st-muted">{label} · added {timeAgo(s.created_at)}</p>
              <p className="st-keys">Saved keys: {s.credentials_set?.length ? s.credentials_set.join(', ') : 'none'}</p>
              {s.last_error && <p className="st-error">{s.last_error}</p>}

              <div className="st-actions st-foot">
                <button
                  type="button"
                  onClick={() => {
                    setEditingId(s.id)
                    setAdding(false)
                  }}
                  className="st-ghost"
                >
                  Edit
                </button>
                <button type="button" onClick={() => remove(s)} disabled={busyId === s.id} className="st-ghost danger">
                  Delete
                </button>
              </div>

              <div className="w-full">
                <StoreTools store={s} onChanged={list.refresh} />
              </div>
            </li>
          )
        })}
      </ul>
    </div>
  )
}