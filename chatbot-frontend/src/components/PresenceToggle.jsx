import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'

export default function PresenceToggle() {
  const { user, roles, patchUser } = useAuth()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const applicable = !roles.includes('super_admin') && Boolean(user.business_id)
  const available = Boolean(user.is_available)

  // Online rehne tak har minute heartbeat, warna server 5 minute baad offline ginta hai
  useEffect(() => {
    if (!applicable || !available) return

    const beat = () => api('/presence/heartbeat', { method: 'POST' }).catch(() => {})
    beat()
    const id = setInterval(beat, 60000)

    return () => clearInterval(id)
  }, [applicable, available])

  if (!applicable) return null

  async function toggle() {
    setBusy(true)
    setError('')

    try {
      const res = await api('/presence', { method: 'POST', body: { available: !available } })
      patchUser({ is_available: res.is_available })
    } catch (err) {
      setError(err.status === 402 ? 'Trial or subscription ended' : 'Could not update')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="flex items-center gap-2">
      {error && <span className="hidden text-xs text-red-600 sm:block dark:text-red-400">{error}</span>}
      <button
        type="button"
        onClick={toggle}
        disabled={busy}
        aria-pressed={available}
        className={`flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium transition disabled:opacity-60 ${
          available
            ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/10 dark:text-emerald-300'
            : 'border-slate-300 text-slate-600 dark:border-slate-700 dark:text-slate-300'
        }`}
      >
        <span className={`h-2 w-2 rounded-full ${available ? 'bg-emerald-500' : 'bg-slate-400'}`} />
        {available ? 'Online' : 'Offline'}
      </button>
    </div>
  )
}