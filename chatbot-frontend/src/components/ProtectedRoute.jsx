import { Navigate } from 'react-router-dom'
import { useAuth } from '../auth.jsx'

export default function ProtectedRoute({ children }) {
  const { user, loading } = useAuth()

  if (loading) {
    return (
      <div className="grid min-h-screen place-items-center text-sm text-slate-500 dark:text-slate-400">Loading...</div>
    )
  }

  if (!user) return <Navigate to="/login" replace />

  return children
}