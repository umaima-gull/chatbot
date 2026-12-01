import { useState } from 'react'
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router-dom'
import AuthLayout from '../components/AuthLayout.jsx'
import Field from '../components/Field.jsx'
import { useAuth } from '../auth.jsx'

export default function AcceptInvitation() {
  const { user, acceptInvitation } = useAuth()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const token = params.get('token') || ''

  const [form, setForm] = useState({ name: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [general, setGeneral] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/app" replace />

  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }))
  const fieldError = (key) => errors[key]?.[0]

  async function onSubmit(e) {
    e.preventDefault()
    setErrors({})
    setGeneral('')
    setBusy(true)

    try {
      await acceptInvitation({ ...form, name: form.name.trim(), token })
      navigate('/app', { replace: true })
    } catch (err) {
      if (err.status === 422 && Object.keys(err.errors).length > 0) {
        setErrors(err.errors)
      } else if (err.status === 422) {
        setGeneral('This invitation link is invalid or has expired. Please ask your team for a new one.')
      } else if (err.status === 429) {
        setGeneral('Too many attempts. Please wait a minute and try again.')
      } else {
        setGeneral(err.message)
      }
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout
      title="Join your team"
      subtitle="Choose a name and password to finish setting up your account."
      footer={
        <>
          Already have an account?{' '}
          <Link to="/login" className="font-semibold text-teal-600 hover:underline dark:text-teal-400">
            Log in
          </Link>
        </>
      }
    >
      {!token ? (
        <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
          This invitation link is incomplete. Please open the link from your email again.
        </p>
      ) : (
        <form onSubmit={onSubmit} className="space-y-4" noValidate>
          {general && (
            <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
              {general}
            </p>
          )}
          <Field label="Your name" autoComplete="name" value={form.name} onChange={set('name')} error={fieldError('name')} required />
          <Field
            label="Password (at least 8 characters)"
            type="password"
            autoComplete="new-password"
            value={form.password}
            onChange={set('password')}
            error={fieldError('password')}
            required
          />
          <Field
            label="Confirm password"
            type="password"
            autoComplete="new-password"
            value={form.password_confirmation}
            onChange={set('password_confirmation')}
            required
          />
          <button
            type="submit"
            disabled={busy}
            className="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60"
          >
            {busy ? 'Creating your account...' : 'Join team'}
          </button>
        </form>
      )}
    </AuthLayout>
  )
}