import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext.jsx'
import { homeForRole } from '../lib/helpers.js'

// Guards a route by authentication and (optionally) a list of allowed roles.
export default function ProtectedRoute({ allow, children }) {
  const { user, role, loading } = useAuth()

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50 text-slate-400 text-sm">
        Memuat...
      </div>
    )
  }

  if (!user) return <Navigate to="/login" replace />

  if (allow && !allow.includes(role)) {
    // Logged in but wrong role: send to their own home.
    return <Navigate to={homeForRole(role)} replace />
  }

  return children
}
