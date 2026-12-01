import { useState } from 'react'
import { api } from '../api.js'

const field = 'min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-slate-500 dark:border-slate-700 dark:bg-slate-900'
const button = 'rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200'

function reason(err, notFound) {
  if (err.status === 402) return 'Your trial or subscription has ended.'
  if (err.status === 429) return 'Too many requests. Please wait a minute and try again.'
  if (err.status === 404 && notFound) return notFound

  return err.message
}

export default function StoreTools({ store, onChanged }) {
  const [testing, setTesting] = useState(false)
  const [result, setResult] = useState(null)
  const [number, setNumber] = useState('')
  const [looking, setLooking] = useState(false)
  const [order, setOrder] = useState(null)
  const [orderError, setOrderError] = useState('')

  async function test() {
    setTesting(true)
    setResult(null)

    try {
      const res = await api(`/stores/${store.id}/test`, { method: 'POST' })
      setResult({ ok: true, text: `Connected to ${res.shop?.name || 'the store'}.` })
    } catch (err) {
      setResult({ ok: false, text: reason(err) })
    } finally {
      setTesting(false)
      onChanged?.()
    }
  }

  async function lookup(e) {
    e.preventDefault()
    setLooking(true)
    setOrder(null)
    setOrderError('')

    try {
      setOrder(await api(`/stores/${store.id}/lookup-order`, { method: 'POST', body: { number: number.trim() } }))
    } catch (err) {
      setOrderError(reason(err, 'No order was found with that number.'))
    } finally {
      setLooking(false)
    }
  }

  return (
    <div className="mt-1 space-y-4 border-t border-slate-200 pt-4 dark:border-slate-800">
      <div className="flex flex-wrap items-center gap-3">
        <button type="button" onClick={test} disabled={testing} className={button}>
          {testing ? 'Testing...' : 'Test connection'}
        </button>
        {result && (
          <p role={result.ok ? 'status' : 'alert'} className={`text-sm ${result.ok ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300'}`}>
            {result.text}
          </p>
        )}
      </div>

      <form onSubmit={lookup} className="flex flex-wrap items-center gap-2" noValidate>
        <input value={number} onChange={(e) => setNumber(e.target.value)} placeholder="Order number, e.g. 1001" aria-label="Order number" maxLength={20} className={field} />
        <button type="submit" disabled={looking || !number.trim()} className={button}>
          {looking ? 'Looking...' : 'Look up order'}
        </button>
      </form>

      {orderError && <p role="alert" className="text-sm text-red-700 dark:text-red-300">{orderError}</p>}

      {order && (
        <div className="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800/60">
          <p className="font-semibold">
            {order.number} &middot; {order.status_label}
          </p>
          <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
            Payment: {order.payment || 'unknown'} &middot; Total: {order.total} {order.currency}
            {order.placed_at ? ` · placed ${new Date(order.placed_at).toLocaleDateString()}` : ''}
          </p>
          {order.email && <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">Customer email: {order.email}</p>}
          <ul className="mt-2 list-disc pl-5">
            {order.items.map((i, n) => (
              <li key={n}>
                {i.quantity} x {i.name}
              </li>
            ))}
          </ul>
          {order.tracking?.length > 0 && (
            <ul className="mt-2 space-y-1">
              {order.tracking.map((t, n) => (
                <li key={n}>
                  Tracking:{' '}
                  {/^https?:\/\//i.test(t.url || '') ? (
                    <a href={t.url} target="_blank" rel="noreferrer" className="underline">
                      {t.company || 'Carrier'} {t.number}
                    </a>
                  ) : (
                    `${t.company || 'Carrier'} ${t.number || ''}`
                  )}
                </li>
              ))}
            </ul>
          )}
          {order.warning && <p className="mt-2 text-xs text-amber-700 dark:text-amber-300">{order.warning}</p>}
        </div>
      )}
    </div>
  )
}