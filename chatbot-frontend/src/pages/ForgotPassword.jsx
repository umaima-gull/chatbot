import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api.js'
import AuthLayout from '../components/AuthLayout.jsx'
import Field from '../components/Field.jsx'

export default function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [sent, setSent] = useState(false)

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setError('')

    try {
      await api('/forgot-password', { method: 'POST', auth: false, body: { email: email.trim() } })
      setSent(true)
    } catch (err) {
      if (err.status === 429) setError('Too many attempts. Please wait a minute and try again.')
      else if (err.status === 422) setError('Please enter a valid email address.')
      else setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const back = (
    <>
      Remembered it?{' '}
      <Link to="/login" className="font-semibold text-brand-600 hover:underline dark:text-brand-400">
        Log in
      </Link>
    </>
  )

  return (
    <AuthLayout title="Reset your password" subtitle="Enter your email and we will send you a link to choose a new password." footer={back}>
      {sent ? (
        <div className="space-y-3">
          <p role="status" className="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
            If that email is registered, we have sent a link to reset the password.
          </p>
          <p className="text-sm text-slate-600 dark:text-slate-400">
            The link works for one hour. If you do not see the email, check your spam folder.
          </p>
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-4" noValidate>
          {error && (
            <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
              {error}
            </p>
          )}
          <Field label="Email" type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
          <button
            type="submit"
            disabled={busy || !email.trim()}
            className="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
          >
            {busy ? 'Sending...' : 'Send reset link'}
          </button>
        </form>
      )}
    </AuthLayout>
  )
}