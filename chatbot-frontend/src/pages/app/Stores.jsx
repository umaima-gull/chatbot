import { useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import Problems from '../../components/Problems.jsx'
import SiteConnect from '../../components/SiteConnect.jsx'
import StoreTools from '../../components/StoreTools.jsx'
import { timeAgo } from '../../format.js'
import { problems } from '../../problems.js'
import { usePoll } from '../../usePoll.js'
import './Stores.css'

const PLATFORMS = {
  website: {
    label: 'Website',
    urlHint: 'https://your-website.com',
    fields: [],
  },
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
// Form mein dikhne wale options: [value, title, ek line ki wazahat, badge]
const PICK = [
  ['website', 'Website', 'Add a script tag or install the WordPress plugin. The easiest way to start.', 'Recommended'],
  ['shopify', 'Shopify', 'Connect with your Shopify API keys.'],
  ['woocommerce', 'WooCommerce', 'Connect with your WooCommerce API keys.'],
  ['custom', 'Custom website', 'Your own website that uses the Replio API.'],
]
const STATUS = {
  pending: 'Not tested yet',
  connected: 'Connected',
  error: 'Error',
}

function statusText(s, status) {
  return s.platform === 'website' && status === 'pending' ? 'Waiting to connect' : STATUS[status]
}

function StoreForm({ store, onDone, onCancel }) {
  const editing = Boolean(store)
  const [platform, setPlatform] = useState(store?.platform ?? 'website')
  const [name, setName] = useState(store?.name ?? '')
  const [url, setUrl] = useState(store?.store_url ?? '')
  const [creds, setCreds] = useState({})
  const [busy, setBusy] = useState(false)
  const [list, setList] = useState([])

  const spec = PLATFORMS[platform]
  const simple = platform === 'website'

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

    // Website ko chabiyan nahi chahiye; Shopify aur WooCommerce ko chahiye
    if ((!editing && platform !== 'custom' && !simple) || Object.keys(credentials).length) body.credentials = credentials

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
        <p className="st-muted">Type: {spec.label} (cannot be changed)</p>
      ) : (
               <fieldset className="st-pick">
          <legend>How do you want to connect?</legend>
          <div className="st-pick-grid">
            {PICK.map(([value, title, text, badge]) => (
              <label key={value} className={platform === value ? 'st-opt on' : 'st-opt'}>
                <input
                  type="radio"
                  name="platform"
                  value={value}
                  checked={platform === value}
                  onChange={() => {
                    setPlatform(value)
                    setCreds({})
                  }}
                />
                <span className="st-opt-icon">{title[0]}</span>
                <span className="st-opt-text">
                  <strong>{title}</strong>
                  <small>{text}</small>
                </span>
                {badge && <em>{badge}</em>}
              </label>
            ))}
          </div>
        </fieldset>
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

      {simple ? (
        <p className="st-muted">You only need the name and address. After saving, Replio gives you a script tag and a plugin to connect your website.</p>
      ) : (
        <p className="st-muted">Keys are stored encrypted and are never shown again. To change one, type the new value.</p>
      )}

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
  const list = usePoll('/stores', 10000)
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
    if (!window.confirm(`Delete "${s.name}"? Its saved orders will be removed from Replio too.`)) return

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
        Add your website with its name and address, then connect it with a script tag or the plugin. The plugin also
        brings your orders into Replio.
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
          const site = s.platform === 'website'

          return (
            <li key={s.id} className={`st-card ${s.platform}`}>
              <div className="st-top">
                <span className="st-icon">{label[0].toUpperCase()}</span>
                <span className={`st-status ${status}`}>{statusText(s, status)}</span>
              </div>

              <div>
                <h3>{s.name}</h3>
                <p className="st-url">{s.store_url || 'no URL'}</p>
              </div>

              <p className="st-muted">{label} · added {timeAgo(s.created_at)}</p>
              {!site && <p className="st-keys">Saved keys: {s.credentials_set?.length ? s.credentials_set.join(', ') : 'none'}</p>}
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
                {site ? <SiteConnect store={s} onChanged={list.refresh} /> : <StoreTools store={s} onChanged={list.refresh} />}
              </div>
            </li>
          )
        })}
      </ul>
    </div>
  )
}