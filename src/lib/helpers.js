// Shared formatting + status helpers used across all role modules.

export function formatRupiah(value) {
  const n = Number(value) || 0
  return 'Rp ' + n.toLocaleString('id-ID')
}

export function formatTanggal(value, withTime = false) {
  if (!value) return '-'
  const d = new Date(value)
  const opts = withTime
    ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
    : { day: '2-digit', month: 'short', year: 'numeric' }
  return d.toLocaleDateString('id-ID', opts)
}

export function formatJam(value) {
  if (!value) return ''
  return new Date(value).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

// Status values stored on tiket_service (matches the original MySQL enum).
export const STATUS_LIST = [
  'menunggu',
  'dicek',
  'menunggu_persetujuan',
  'diperbaiki',
  'selesai',
  'diambil',
  'ditolak',
]

// Tailwind classes + label for rendering a status badge consistently.
export function statusBadge(status) {
  switch (status) {
    case 'menunggu':
      return { label: 'Menunggu', cls: 'bg-amber-50 text-amber-700 border-amber-200' }
    case 'dicek':
    case 'menunggu_persetujuan':
      return { label: 'Sedang Dicek', cls: 'bg-blue-50 text-blue-700 border-blue-200' }
    case 'diperbaiki':
      return { label: 'Diperbaiki', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' }
    case 'selesai':
      return { label: 'Selesai', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' }
    case 'diambil':
      return { label: 'Diambil', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' }
    case 'ditolak':
      return { label: 'Ditolak', cls: 'bg-rose-50 text-rose-700 border-rose-200' }
    default:
      return { label: status || '-', cls: 'bg-slate-100 text-slate-600 border-slate-200' }
  }
}

// Default landing route per role after login.
export function homeForRole(role) {
  if (role === 'super_admin') return '/superadmin/dashboard'
  if (role === 'admin') return '/admin/dashboard'
  return '/pelanggan/dashboard'
}
