import { useEffect, useState } from 'react'
import { api, tokenStore } from './api.js'

export function useApi(path) {
  const [state, setState] = useState({ data: null, error: null, loading: true })

  useEffect(() => {
    let cancelled = false
    setState((s) => ({ ...s, loading: true, error: null }))

    api(path)
      .then((data) => {
        if (!cancelled) setState({ data, error: null, loading: false })
      })
      .catch((error) => {
        if (cancelled) return

        // Token expire ya delete ho gaya: dobara login
        if (error.status === 401) {
          tokenStore.clear()
          window.location.assign('/login')
          return
        }

        setState({ data: null, error, loading: false })
      })

    return () => {
      cancelled = true
    }
  }, [path])

  return state
}