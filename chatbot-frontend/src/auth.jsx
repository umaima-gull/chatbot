import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { api, tokenStore } from './api.js'

const AuthContext = createContext(null)

// Register "role" bhejta hai, login aur me "roles"
function normalize(data) {
  const roles = Array.isArray(data.roles) ? data.roles : data.role ? [data.role] : []
  return { user: data.user, roles }
}

export function AuthProvider({ children }) {
  const [state, setState] = useState({ user: null, roles: [] })
  const [loading, setLoading] = useState(() => Boolean(tokenStore.get()))

  useEffect(() => {
    if (!tokenStore.get()) return

    let cancelled = false

    api('/me')
      .then((data) => {
        if (!cancelled) setState(normalize(data))
      })
      .catch((err) => {
        if (err.status === 401) tokenStore.clear()
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => {
      cancelled = true
    }
  }, [])

  const login = useCallback(async (email, password) => {
    const data = await api('/login', { method: 'POST', body: { email, password }, auth: false })
    tokenStore.set(data.token)
    setState(normalize(data))
  }, [])

  const register = useCallback(async (form) => {
    const data = await api('/register', { method: 'POST', body: form, auth: false })
    tokenStore.set(data.token)
    setState(normalize(data))
  }, [])

  const acceptInvitation = useCallback(async (form) => {
    const data = await api('/invitations/accept', { method: 'POST', body: form, auth: false })
    tokenStore.set(data.token)

    // Accept ke jawab mein business nahi hota, isliye /me se poora user lete hain
    const me = await api('/me')
    setState(normalize(me))
  }, [])

  const logout = useCallback(async () => {
    try {
      await api('/logout', { method: 'POST' })
    } catch {}
    tokenStore.clear()
    setState({ user: null, roles: [] })
  }, [])

  const patchUser = useCallback((patch) => {
    setState((s) => ({ ...s, user: { ...s.user, ...patch } }))
  }, [])

  const value = useMemo(
    () => ({ ...state, loading, login, register, acceptInvitation, logout, patchUser }),
    [state, loading, login, register, acceptInvitation, logout, patchUser],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider')
  return ctx
}