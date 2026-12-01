import { useCallback, useEffect, useRef, useState } from 'react'
import { api, tokenStore } from './api.js'

// path null ho to kuch nahi bulata. Naya data aane tak purana data screen par rehta hai.
export function usePoll(path, intervalMs = 5000) {
  const [state, setState] = useState({ data: null, error: null, loading: Boolean(path) })
  const [tick, setTick] = useState(0)
  const lastPath = useRef(path)

  useEffect(() => {
    if (!path) {
      setState({ data: null, error: null, loading: false })
      return
    }

    let cancelled = false

    if (lastPath.current !== path) {
      lastPath.current = path
      setState({ data: null, error: null, loading: true })
    }

    const load = () =>
      api(path)
        .then((data) => {
          if (!cancelled) setState({ data, error: null, loading: false })
        })
        .catch((error) => {
          if (cancelled) return

          if (error.status === 401) {
            tokenStore.clear()
            window.location.assign('/login')
            return
          }

          setState((s) => ({ ...s, error, loading: false }))
        })

    load()

    const id = setInterval(() => {
      if (document.visibilityState === 'visible') load()
    }, intervalMs)

    return () => {
      cancelled = true
      clearInterval(id)
    }
  }, [path, intervalMs, tick])

  const refresh = useCallback(() => setTick((t) => t + 1), [])

  return { ...state, refresh }
}