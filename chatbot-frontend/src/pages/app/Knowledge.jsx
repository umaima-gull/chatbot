import { useRef, useState } from 'react'
import { api } from '../../api.js'
import ErrorBox from '../../components/ErrorBox.jsx'
import { timeAgo } from '../../format.js'
import { usePoll } from '../../usePoll.js'
import './Knowledge.css'

const MAX_FILE_BYTES = 5 * 1024 * 1024

const STATUS = {
  processing: 'Processing',
  ready: 'Ready',
  failed: 'Failed',
  pending: 'Pending',
}

// Validation ke errors ho to wo, warna plan limit ka matlab
function saveProblem(err) {
  if (err.status === 402) return 'Your trial or subscription has ended.'

  if (err.status === 422) {
    const list = Object.values(err.errors || {}).map((m) => m[0])
    if (list.length) return list.join(' ')

    return "Your plan's limit for knowledge sources has been reached."
  }

  if (err.status === 429) return 'Too many requests. Please wait a minute.'

  return err.message
}

function AddManual({ disabled, onAdded }) {
  const [title, setTitle] = useState('')
  const [content, setContent] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [done, setDone] = useState(false)

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setError('')
    setDone(false)

    try {
      await api('/knowledge/manual', { method: 'POST', body: { title: title.trim(), content: content.trim() } })
      setTitle('')
      setContent('')
      setDone(true)
      onAdded()
    } catch (err) {
      setError(saveProblem(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="kb-card kb-manual" noValidate>
      <h2>Add text</h2>
      <input value={title} onChange={(e) => setTitle(e.target.value)} maxLength={255} placeholder="Title, e.g. Return policy" className="kb-input" />
      <textarea
        value={content}
        onChange={(e) => setContent(e.target.value)}
        maxLength={50000}
        rows={8}
        placeholder="Write your policy or answers here. Keep one topic per paragraph and use full sentences."
        className="kb-input kb-area"
      />
      {error && <p role="alert" className="kb-error">{error}</p>}
      {done && <p className="kb-done">Added. It is processing and will be searchable in a few seconds.</p>}
      <button type="submit" disabled={busy || disabled || !title.trim() || !content.trim()} className="kb-primary">
        {busy ? 'Saving...' : 'Add to knowledge base'}
      </button>
    </form>
  )
}

function UploadFile({ disabled, onAdded }) {
  const input = useRef(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [done, setDone] = useState(false)

  async function onPick(e) {
    const file = e.target.files?.[0]
    e.target.value = ''
    if (!file) return

    setError('')
    setDone(false)

    if (!/\.(pdf|docx|txt)$/i.test(file.name)) {
      setError('Only PDF, DOCX and TXT files are supported.')
      return
    }

    if (file.size > MAX_FILE_BYTES) {
      setError('This file is larger than 5 MB.')
      return
    }

    const form = new FormData()
    form.append('file', file)

    setBusy(true)

    try {
      await api('/knowledge/file', { method: 'POST', body: form })
      setDone(true)
      onAdded()
    } catch (err) {
      setError(saveProblem(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="kb-card kb-upload">
      <h2>Upload a file</h2>
      <p>PDF, Word (.docx) or text file up to 5 MB. Scanned PDFs cannot be read.</p>
      <input ref={input} type="file" accept=".pdf,.docx,.txt" onChange={onPick} className="hidden" />
      <button type="button" onClick={() => input.current?.click()} disabled={busy || disabled} className="kb-white">
        {busy ? 'Uploading...' : 'Choose file'}
      </button>
      {error && <p role="alert" className="kb-error">{error}</p>}
      {done && <p className="kb-done">Uploaded. It is processing and will be searchable shortly.</p>}
    </div>
  )
}

function SearchTest() {
  const [q, setQ] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [results, setResults] = useState(null)

  async function run(e) {
    e.preventDefault()
    setBusy(true)
    setError('')

    try {
      const res = await api('/knowledge/search', { method: 'POST', body: { query: q.trim() } })
      setResults(res.results || [])
    } catch (err) {
      setResults(null)
      setError(err.status === 502 ? 'The AI service is not reachable. Make sure it is running.' : saveProblem(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="kb-card">
      <h2>Test search</h2>
      <p className="kb-muted">Ask a question the way a customer would and see which parts of your knowledge are found.</p>
      <form onSubmit={run} className="kb-search" noValidate>
        <input value={q} onChange={(e) => setQ(e.target.value)} maxLength={1000} placeholder="e.g. How many days do I have to return an item?" className="kb-input" />
        <button type="submit" disabled={busy || !q.trim()} className="kb-primary">
          {busy ? 'Searching...' : 'Search'}
        </button>
      </form>

      {error && <p role="alert" className="kb-error">{error}</p>}
      {results && results.length === 0 && <p className="kb-muted">Nothing found. Add knowledge first.</p>}

      {results && results.length > 0 && (
        <ul className="kb-results">
          {results.map((r) => (
            <li key={r.chunk_id}>
              <p>{r.text}</p>
              <span>Match score {r.score} (a rough guide, not a guarantee)</span>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

export default function Knowledge() {
  const list = usePoll('/knowledge', 5000)
  const usage = usePoll('/usage', 30000)
  const [error, setError] = useState('')
  const [busyId, setBusyId] = useState(null)

  const sources = list.data || []
  const limit = usage.data?.knowledge_sources?.limit
  const used = usage.data?.knowledge_sources?.used ?? sources.length
  const full = limit != null && used >= limit

  function refresh() {
    list.refresh()
    usage.refresh()
  }

  async function remove(s) {
    if (!window.confirm(`Delete "${s.title}"? The assistant will stop using it.`)) return

    setBusyId(s.id)
    setError('')

    try {
      await api(`/knowledge/${s.id}`, { method: 'DELETE' })
      refresh()
    } catch (err) {
      if (err.status === 502) setError('The AI service could not remove it. Make sure it is running and try again. Nothing was deleted.')
      else if (err.status === 404) refresh()
      else setError(saveProblem(err))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="rd-stack kb">
      <div className="rd-head">
        <div>
          <h1>Knowledge base</h1>
          <p>The assistant answers from what you add here. Add your return, delivery and payment policies.</p>
        </div>
        <span className="kb-count">{used} / {limit ?? 'no limit'} sources</span>
      </div>

      <ErrorBox error={list.error && !list.data ? list.error : null} />

      {full && (
        <p className="rd-banner">Your plan's limit for knowledge sources is reached. Delete one or contact sales for a bigger plan.</p>
      )}

      <div className="kb-grid">
        <AddManual disabled={full} onAdded={refresh} />
        <div className="kb-column">
          <UploadFile disabled={full} onAdded={refresh} />
          <SearchTest />
        </div>
      </div>

      {error && <p role="alert" className="kb-error">{error}</p>}

      {list.loading && !list.data ? (
        <p className="rd-muted">Loading...</p>
      ) : sources.length === 0 ? (
        <p className="kb-empty">Nothing added yet.</p>
      ) : (
        <ul className="kb-sources">
          {sources.map((s) => {
            const status = STATUS[s.status] ? s.status : 'pending'

            return (
              <li key={s.id}>
                <div className="kb-top">
                  <span className="kb-type">{s.type === 'document' ? 'File' : 'Text'}</span>
                  <span className={`kb-status ${status}`}>{STATUS[status]}</span>
                </div>
                <h3>{s.title}</h3>
                {s.status === 'failed' && (
                  <p className="kb-error">
                    Could not be processed. Check that the AI service is running, then delete this and add it again.
                  </p>
                )}
                <div className="kb-foot">
                  <span>added {timeAgo(s.created_at)}</span>
                  <button type="button" onClick={() => remove(s)} disabled={busyId === s.id}>Delete</button>
                </div>
              </li>
            )
          })}
        </ul>
      )}
    </div>
  )
}