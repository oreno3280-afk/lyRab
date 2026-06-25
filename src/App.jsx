import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './context/AuthContext.jsx'
import { homeForRole } from './lib/helpers.js'
import ProtectedRoute from './components/ProtectedRoute.jsx'

import Landing from './pages/Landing.jsx'
import Login from './pages/Login.jsx'
import Register from './pages/Register.jsx'

import PelangganDashboard from './pages/pelanggan/Dashboard.jsx'
import BuatTiket from './pages/pelanggan/BuatTiket.jsx'
import PelangganChat from './pages/pelanggan/Chat.jsx'

import AdminDashboard from './pages/admin/Dashboard.jsx'
import AdminDetailTiket from './pages/admin/DetailTiket.jsx'
import AdminChat from './pages/admin/Chat.jsx'
import AdminLaporan from './pages/admin/Laporan.jsx'
import CetakLaporan from './pages/admin/CetakLaporan.jsx'
import CetakNota from './pages/admin/CetakNota.jsx'

import SuperadminDashboard from './pages/superadmin/Dashboard.jsx'
import KelolaPengguna from './pages/superadmin/KelolaPengguna.jsx'
import ListOrder from './pages/superadmin/ListOrder.jsx'
import SuperadminDetailTiket from './pages/superadmin/DetailTiket.jsx'

// Redirects "/" to the correct home based on auth + role.
function RoleRedirect() {
  const { user, role, loading } = useAuth()
  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50 text-slate-400 text-sm">
        Memuat...
      </div>
    )
  }
  if (!user) return <Navigate to="/landing" replace />
  return <Navigate to={homeForRole(role)} replace />
}

export default function App() {
  return (
    <Routes>
      <Route path="/" element={<RoleRedirect />} />
      <Route path="/landing" element={<Landing />} />
      <Route path="/login" element={<Login />} />
      <Route path="/register" element={<Register />} />

      {/* Pelanggan */}
      <Route
        path="/pelanggan/dashboard"
        element={
          <ProtectedRoute allow={['pelanggan']}>
            <PelangganDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/pelanggan/buat-tiket"
        element={
          <ProtectedRoute allow={['pelanggan']}>
            <BuatTiket />
          </ProtectedRoute>
        }
      />
      <Route
        path="/pelanggan/chat/:tiketId"
        element={
          <ProtectedRoute allow={['pelanggan']}>
            <PelangganChat />
          </ProtectedRoute>
        }
      />

      {/* Admin */}
      <Route
        path="/admin/dashboard"
        element={
          <ProtectedRoute allow={['admin']}>
            <AdminDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/tiket/:id"
        element={
          <ProtectedRoute allow={['admin']}>
            <AdminDetailTiket />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/chat/:tiketId"
        element={
          <ProtectedRoute allow={['admin']}>
            <AdminChat />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/laporan"
        element={
          <ProtectedRoute allow={['admin']}>
            <AdminLaporan />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/cetak-laporan"
        element={
          <ProtectedRoute allow={['admin']}>
            <CetakLaporan />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/cetak-nota/:id"
        element={
          <ProtectedRoute allow={['admin']}>
            <CetakNota />
          </ProtectedRoute>
        }
      />

      {/* Super Admin */}
      <Route
        path="/superadmin/dashboard"
        element={
          <ProtectedRoute allow={['super_admin']}>
            <SuperadminDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/superadmin/kelola-pengguna"
        element={
          <ProtectedRoute allow={['super_admin']}>
            <KelolaPengguna />
          </ProtectedRoute>
        }
      />
      <Route
        path="/superadmin/list-order"
        element={
          <ProtectedRoute allow={['super_admin']}>
            <ListOrder />
          </ProtectedRoute>
        }
      />
      <Route
        path="/superadmin/tiket/:id"
        element={
          <ProtectedRoute allow={['super_admin']}>
            <SuperadminDetailTiket />
          </ProtectedRoute>
        }
      />

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
