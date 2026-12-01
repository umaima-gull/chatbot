import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api.js'
import AuthLayout from '../components/AuthLayout.jsx'
import Field from '../components/Field.jsx'

export default function ContactSales() {
  const [plans, setPlans] = useState([])
  const [form, setForm] = useState({ name: '', email: '', phone: '', plan_id: '', message: '' })
  const [errors, setErrors] = useState({})
  const [general, setGeneral] = useState('')
  const [busy, setBusy] = useState(false)
  const [sent, setSent] = useState(false)

  useEffect(() => {
    api('/plans', { auth: false })
      .then((data) => setPlans(Array.isArray(data) ? data : []))
      .catch(() => {})
  }, [])

  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }))
  const fieldError = (key) => errors[key]?.[0]

  async function submit(e) {
    e.preventDefault()
    setErrors({})
    setGeneral('')
    setBusy(true)

    try {
      await api('/contact-sales', {
        method: 'POST',
        auth: false,
        body: {
          name: form.name.trim(),
          email: form.email.trim(),
          phone: form.phone.trim() || undefined,
          plan_id: form.plan_id ? Number(form.plan_id) : undefined,
          message: form.message.trim() || undefined,
        },
      })
      setSent(true)
    } catch (err) {
      if (err.status === 422) setErrors(err.errors)
      else if (err.status === 429) setGeneral('Too many attempts. Please wait a minute and try again.')
      else setGeneral(err.message)
    } finally {
      setBusy(false)
    }
  }

  if (sent) {
    return (
      <AuthLayout title="Thank you" subtitle="We have received your request and will get back to you soon.">
        <Link to="/" className="inline-block rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">
          Back to home
        </Link>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout
      title="Talk to sales"
      subtitle="Tell us about your store and we will set up a plan that fits."
      footer={
        <>
          Just want to try it?{' '}
          <Link to="/register" className="font-semibold text-teal-600 hover:underline dark:text-teal-400">
            Start your free trial
          </Link>
        </>
      }
    >
      <form onSubmit={submit} className="space-y-4" noValidate>
        {general && (
          <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
            {general}
          </p>
        )}
        <Field label="Your name" autoComplete="name" value={form.name} onChange={set('name')} error={fieldError('name')} required />
        <Field label="Email" type="email" autoComplete="email" value={form.email} onChange={set('email')} error={fieldError('email')} required />
        <Field label="Phone (optional)" type="tel" autoComplete="tel" value={form.phone} onChange={set('phone')} error={fieldError('phone')} />

        {plans.length > 0 && (
          <label className="block text-sm">
            <span className="font-medium text-slate-700 dark:text-slate-200">Plan you are interested in (optional)</span>
            <select
              value={form.plan_id}
              onChange={set('plan_id')}
              className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900"
            >
              <option value="">Not sure yet</option>
              {plans.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.name}
                </option>
              ))}
            </select>
          </label>
        )}

        <label className="block text-sm">
          <span className="font-medium text-slate-700 dark:text-slate-200">Message (optional)</span>
          <textarea
            value={form.message}
            onChange={set('message')}
            maxLength={2000}
            rows={4}
            className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-900"
          />
          {fieldError('message') && <span className="mt-1 block text-xs text-red-600 dark:text-red-400">{fieldError('message')}</span>}
        </label>

        <button
          type="submit"
          disabled={busy || !form.name.trim() || !form.email.trim()}
          className="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60"
        >
          {busy ? 'Sending...' : 'Send request'}
        </button>
      </form>
    </AuthLayout>
  )
}