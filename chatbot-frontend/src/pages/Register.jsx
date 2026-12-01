import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import AuthLayout from '../components/AuthLayout.jsx'
import Field from '../components/Field.jsx'
import { useAuth } from '../auth.jsx'

export default function Register() {
  const { user, register } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({
    business_name: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
  })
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
      await register({ ...form, email: form.email.trim(), business_name: form.business_name.trim(), name: form.name.trim() })
      navigate('/app', { replace: true })
    } catch (err) {
      if (err.status === 422) setErrors(err.errors)
      else if (err.status === 429) setGeneral('Too many attempts. Please wait a minute and try again.')
      else setGeneral(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout
      title="Start your free trial"
      subtitle="14 days free. No payment details needed."
      footer={
        <>
          Already have an account?{' '}
          <Link to="/login" className="font-semibold text-teal-600 hover:underline dark:text-teal-400">
            Log in
          </Link>
        </>
      }
    >
      <form onSubmit={onSubmit} className="space-y-4" noValidate>
        {general && (
          <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
            {general}
          </p>
        )}
        <Field label="Business name" value={form.business_name} onChange={set('business_name')} error={fieldError('business_name')} required />
        <Field label="Your name" autoComplete="name" value={form.name} onChange={set('name')} error={fieldError('name')} required />
        <Field label="Work email" type="email" autoComplete="email" value={form.email} onChange={set('email')} error={fieldError('email')} required />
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
          {busy ? 'Creating your workspace...' : 'Create workspace'}
        </button>
      </form>
    </AuthLayout>
  )
}