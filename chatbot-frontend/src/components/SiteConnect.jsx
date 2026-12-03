import { useState } from 'react'
import { api } from '../api.js'
import { usePoll } from '../usePoll.js'

// Replio ka apna address (widget.js aur plugin yahin se milte hain)
const SERVER = new URL(import.meta.env.VITE_API_URL || 'http://localhost:8000/api', window.location.href).origin

function Pill({ on, label, offText }) {
  return (
    <span className={on ? 'sc-pill on' : 'sc-pill'}>
      {label}: {on ? 'Connected' : offText}
    </span>
  )
}

export default function SiteConnect({ store, onChanged }) {
  const [tab, setTab] = useState('script')
  const [copied, setCopied] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const bots = usePoll('/chatbots', 60000)
  const list = Array.isArray(bots.data) ? bots.data : bots.data?.data || bots.data?.chatbots || []
  const bot = list.find((b) => b.store_id === store.id) || list.find((b) => b.is_enabled) || list[0]

  const chatOn = Boolean(store.script_seen_at || store.plugin_connected_at)
  const ordersOn = Boolean(store.plugin_connected_at)
  const snippet = bot
    ? `<script src="${SERVER}/widget.js" data-key="${bot.public_key}" data-site="${store.site_key}" defer></script>`
    : ''

  async function copy(text, id) {
    try {
      await navigator.clipboard.writeText(text)
      setCopied(id)
      setTimeout(() => setCopied(''), 2000)
    } catch {
      setError('Could not copy. Select the text and copy it by hand.')
    }
  }

  async function reset() {
    if (!window.confirm('Make a new connect code? The plugin on your website will be disconnected until you connect it again.')) return

    setBusy(true)
    setError('')

    try {
      await api(`/stores/${store.id}/reset-connection`, { method: 'POST' })
      onChanged()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="sc">
      <div className="sc-pills">
        <Pill on={chatOn} label="Chat icon" offText="waiting" />
        <Pill on={ordersOn} label="Orders" offText="needs the plugin" />
      </div>

      <div className="sc-tabs" role="tablist">
        <button type="button" role="tab" aria-selected={tab === 'script'} className={tab === 'script' ? 'on' : ''} onClick={() => setTab('script')}>
          Script tag
        </button>
        <button type="button" role="tab" aria-selected={tab === 'plugin'} className={tab === 'plugin' ? 'on' : ''} onClick={() => setTab('plugin')}>
          Plugin
        </button>
      </div>

      {tab === 'script' ? (
        <div className="sc-body">
          <p>Paste this just before the closing &lt;/body&gt; tag (footer) of your website. The chat icon will appear and this store will show as connected. Orders need the plugin.</p>
          {bot ? (
            <>
              <textarea readOnly rows={3} value={snippet} onFocus={(e) => e.target.select()} aria-label="Script tag" />
              <button type="button" onClick={() => copy(snippet, 'script')}>{copied === 'script' ? 'Copied' : 'Copy code'}</button>
            </>
          ) : (
            <p className="sc-warn">Create and turn on your chatbot first on the Chatbot page.</p>
          )}
        </div>
      ) : (
        <div className="sc-body">
          <ol>
            <li>
              <a href={`${SERVER}/downloads/replio-connector.zip`} download>Download the plugin</a>
            </li>
            <li>In WordPress open Plugins, then Add New, then Upload Plugin. Install and activate it.</li>
            <li>Open Settings, then Replio. Paste this code and press Connect.</li>
          </ol>

          {store.connect_code ? (
            <>
              <code className="sc-code">{store.connect_code}</code>
              <button type="button" onClick={() => copy(store.connect_code, 'code')}>{copied === 'code' ? 'Copied' : 'Copy code'}</button>
            </>
          ) : (
            <p>{ordersOn ? 'The plugin is connected. The chat icon and orders work.' : 'The code was used or reset. Make a new one.'}</p>
          )}

          <button type="button" className="sc-ghost" onClick={reset} disabled={busy}>
            {busy ? 'Working...' : 'Make a new code'}
          </button>
        </div>
      )}

      {error && <p role="alert" className="sc-warn">{error}</p>}
    </div>
  )
}