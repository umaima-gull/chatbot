import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api.js'
import AuthLayout from '../components/AuthLayout.jsx'
import Field from '../components/Field.jsx'

const linkCls = 'font-semibold text-brand-600 hover:underline dark:text-brand-400'

export default function ResetPassword() {
  const [params] = useSearchParams()
  const token = params.get('token') || ''
  const email = params.get('email') || ''

  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [errors, setErrors] = useState({})
  const [general, setGeneral] = useState('')
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)

  async function submit(e) {
    e.preventDefault()
    setErrors({})
    setGeneral('')
    setBusy(true)

    try {
      await api('/reset-password', {
        method: 'POST',
        auth: false,
        body: { token, email, password, password_confirmation: confirm },
      })
      setDone(true)
    } catch (err) {
      if (err.status === 422 && err.errors?.password) setErrors(err.errors)
      else if (err.status === 422) setGeneral('invalid')
      else if (err.status === 429) setGeneral('Too many attempts. Please wait a minute and try again.')
      else setGeneral(err.message)
    } finally {
      setBusy(false)
    }
  }

  const broken = !token || !email || general === 'invalid'

  return (
    <AuthLayout
      title="Choose a new password"
      subtitle={done || broken ? undefined : `For ${email}`}
      footer={
        <Link to="/login" className={linkCls}>
          Back to log in
        </Link>
      }
    >
      {done ? (
        <p role="status" className="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
          Your password has been changed. You can log in now.
        </p>
      ) : broken ? (
        <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
          This reset link is invalid or has expired.{' '}
          <Link to="/forgot-password" className={linkCls}>
            Request a new one
          </Link>
        </p>
      ) : (
        <form onSubmit={submit} className="space-y-4" noValidate>
          {general && (
            <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
              {general}
            </p>
          )}
          <Field
            label="New password (at least 8 characters)"
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            error={errors.password?.[0]}
            required
          />
          <Field label="Confirm new password" type="password" autoComplete="new-password" value={confirm} onChange={(e) => setConfirm(e.target.value)} required />
          <button
            type="submit"
            disabled={busy || !password || !confirm}
            className="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
          >
            {busy ? 'Saving...' : 'Change password'}
          </button>
        </form>
      )}
    </AuthLayout>
  )
}