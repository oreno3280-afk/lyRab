import { useEffect, useState } from 'react'
import SuperadminLayout from '../../components/SuperadminLayout.jsx'
import { supabase } from '../../lib/supabase.js'
import { useAuth } from '../../context/AuthContext.jsx'

function roledPill(role) {
  switch (role) {
    case 'super_admin':
      return 'bg-purple-50 text-purple-700 border-purple-200'
    case 'admin':
      return 'bg-blue-50 text-blue-700 border-blue-200'
    default:
      return 'bg-slate-100 text-slate-600 border-slate-200'
  }
}

const ROLE_LABEL = { super_admin: 'Super Admin', admin: 'Admin', pelanggan: 'Pelanggan' }

const EMPTY_CREATE = { nama_lengkap: '', email: '', no_hp: '', role: 'admin', password: '' }

export default function KelolaPengguna() {
  const { user } = useAuth()
  const [rows, setRows] = useState([])
  const [loading, setLoading] = useState(true)
  const [alert, setAlert] = useState(null) // { type: 'ok'|'err', msg }
  const [busy, setBusy] = useState(false)

  const [createOpen, setCreateOpen] = useState(false)
  const [createForm, setCreateForm] = useState(EMPTY_CREATE)

  const [editForm, setEditForm] = useState(null) // profile being edited

  async function load() {
    setLoading(true)
    const { data, error } = await supabase
      .from('profiles')
      .select('*')
      .order('created_at', { ascending: false })
    if (error) setAlert({ type: 'err', msg: 'Gagal memuat pengguna: ' + error.message })
    else setRows(data ?? [])
    setLoading(false)
  }

  useEffect(() => {
    load()
  }, [])

  async function submitCreate(e) {
    e.preventDefault()
    setBusy(true)
    setAlert(null)
    const { data, error } = await supabase.functions.invoke('manage-users', {
      body: { action: 'create', ...createForm },
    })
    setBusy(false)
    if (error || data?.error) {
      setAlert({ type: 'err', msg: data?.error || error.message })
      return
    }
    setAlert({ type: 'ok', msg: 'Akun berhasil dibuat.' })
    setCreateOpen(false)
    setCreateForm(EMPTY_CREATE)
    load()
  }

  async function submitEdit(e) {
    e.preventDefault()
    setBusy(true)
    setAlert(null)
    const { error } = await supabase
      .from('profiles')
      .update({
        nama_lengkap: editForm.nama_lengkap,
        no_hp: editForm.no_hp,
        role: editForm.role,
        status: editForm.status,
      })
      .eq('id', editForm.id)
    setBusy(false)
    if (error) {
      setAlert({ type: 'err', msg: 'Gagal menyimpan: ' + error.message })
      return
    }
    setAlert({ type: 'ok', msg: 'Perubahan tersimpan.' })
    setEditForm(null)
    load()
  }

  async function hapus(row) {
    if (row.id === user.id) {
      setAlert({ type: 'err', msg: 'Anda tidak dapat menghapus akun sendiri.' })
      return
    }
    if (!confirm(`Hapus akun "${row.nama_lengkap}"? Tindakan ini tidak dapat dibatalkan.`)) return
    setBusy(true)
    setAlert(null)
    const { data, error } = await supabase.functions.invoke('manage-users', {
      body: { action: 'delete', id: row.id },
    })
    setBusy(false)
    if (error || data?.error) {
      setAlert({ type: 'err', msg: data?.error || error.message })
      return
    }
    setAlert({ type: 'ok', msg: 'Akun berhasil dihapus.' })
    load()
  }

  return (
    <SuperadminLayout>
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-2xl font-black text-slate-800">Kelola Pengguna</h1>
          <p className="text-sm text-slate-500">Kelola akun pelanggan, admin, dan super admin.</p>
        </div>
        <button
          onClick={() => {
            setCreateForm(EMPTY_CREATE)
            setCreateOpen(true)
          }}
          className="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-4 py-2.5 rounded-xl shadow-sm transition"
        >
          + Buat Akun Admin / Super Admin
        </button>
      </div>

      {alert && (
        <div
          className={`mb-4 px-4 py-3 rounded-xl text-sm font-medium border ${
            alert.type === 'ok'
              ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
              : 'bg-rose-50 text-rose-700 border-rose-200'
          }`}
        >
          {alert.msg}
        </div>
      )}

      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-slate-50 text-slate-500 text-left text-xs uppercase tracking-wider">
              <th className="px-4 py-3 font-bold">#</th>
              <th className="px-4 py-3 font-bold">Nama</th>
              <th className="px-4 py-3 font-bold">Email</th>
              <th className="px-4 py-3 font-bold">No HP</th>
              <th className="px-4 py-3 font-bold">Role</th>
              <th className="px-4 py-3 font-bold">Status</th>
              <th className="px-4 py-3 font-bold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-400">
                  Memuat...
                </td>
              </tr>
            ) : rows.length === 0 ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-400">
                  Belum ada pengguna.
                </td>
              </tr>
            ) : (
              rows.map((row, i) => (
                <tr key={row.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 text-slate-400">{i + 1}</td>
                  <td className="px-4 py-3 font-semibold text-slate-800">{row.nama_lengkap}</td>
                  <td className="px-4 py-3 text-slate-600">{row.email}</td>
                  <td className="px-4 py-3 text-slate-600">{row.no_hp || '-'}</td>
                  <td className="px-4 py-3">
                    <span
                      className={`px-2.5 py-1 text-xs font-bold rounded-md border ${roledPill(
                        row.role,
                      )}`}
                    >
                      {ROLE_LABEL[row.role] || row.role}
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    <span
                      className={`px-2.5 py-1 text-xs font-bold rounded-md border ${
                        row.status === 'aktif'
                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                          : 'bg-rose-50 text-rose-700 border-rose-200'
                      }`}
                    >
                      {row.status === 'aktif' ? 'Aktif' : 'Nonaktif'}
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    <div className="flex items-center justify-end gap-2">
                      <button
                        onClick={() => setEditForm({ ...row })}
                        className="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 transition"
                      >
                        Edit
                      </button>
                      <button
                        onClick={() => hapus(row)}
                        disabled={busy}
                        className="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition disabled:opacity-50"
                      >
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {/* Modal Buat Akun */}
      {createOpen && (
        <Modal title="Buat Akun Admin / Super Admin" onClose={() => setCreateOpen(false)}>
          <form onSubmit={submitCreate} className="space-y-4">
            <Field label="Nama Lengkap">
              <input
                required
                value={createForm.nama_lengkap}
                onChange={(e) => setCreateForm({ ...createForm, nama_lengkap: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Email">
              <input
                required
                type="email"
                value={createForm.email}
                onChange={(e) => setCreateForm({ ...createForm, email: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="No HP">
              <input
                value={createForm.no_hp}
                onChange={(e) => setCreateForm({ ...createForm, no_hp: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Role">
              <select
                value={createForm.role}
                onChange={(e) => setCreateForm({ ...createForm, role: e.target.value })}
                className={inputCls}
              >
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </Field>
            <Field label="Password">
              <input
                required
                type="password"
                minLength={6}
                value={createForm.password}
                onChange={(e) => setCreateForm({ ...createForm, password: e.target.value })}
                className={inputCls}
              />
            </Field>
            <ModalActions busy={busy} onCancel={() => setCreateOpen(false)} submitLabel="Buat Akun" />
          </form>
        </Modal>
      )}

      {/* Modal Edit */}
      {editForm && (
        <Modal title="Edit Pengguna" onClose={() => setEditForm(null)}>
          <form onSubmit={submitEdit} className="space-y-4">
            <Field label="Nama Lengkap">
              <input
                required
                value={editForm.nama_lengkap}
                onChange={(e) => setEditForm({ ...editForm, nama_lengkap: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Email (tidak dapat diubah)">
              <input value={editForm.email} readOnly className={`${inputCls} bg-slate-100 text-slate-500`} />
            </Field>
            <Field label="No HP">
              <input
                value={editForm.no_hp || ''}
                onChange={(e) => setEditForm({ ...editForm, no_hp: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Role">
              <select
                value={editForm.role}
                onChange={(e) => setEditForm({ ...editForm, role: e.target.value })}
                className={inputCls}
              >
                <option value="pelanggan">Pelanggan</option>
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </Field>
            <Field label="Status">
              <select
                value={editForm.status}
                onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}
                className={inputCls}
              >
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </Field>
            <ModalActions busy={busy} onCancel={() => setEditForm(null)} submitLabel="Simpan" />
          </form>
        </Modal>
      )}
    </SuperadminLayout>
  )
}

const inputCls =
  'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500'

function Field({ label, children }) {
  return (
    <label className="block">
      <span className="block text-xs font-semibold text-slate-600 mb-1">{label}</span>
      {children}
    </label>
  )
}

function Modal({ title, onClose, children }) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div className="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
        <div className="flex items-center justify-between mb-4">
          <h3 className="text-lg font-bold text-slate-800">{title}</h3>
          <button onClick={onClose} className="text-slate-400 hover:text-slate-600 text-xl leading-none">
            ×
          </button>
        </div>
        {children}
      </div>
    </div>
  )
}

function ModalActions({ busy, onCancel, submitLabel }) {
  return (
    <div className="flex justify-end gap-2 pt-2">
      <button
        type="button"
        onClick={onCancel}
        className="px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
      >
        Batal
      </button>
      <button
        type="submit"
        disabled={busy}
        className="px-4 py-2 rounded-xl text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 transition disabled:opacity-50"
      >
        {busy ? 'Menyimpan...' : submitLabel}
      </button>
    </div>
  )
}
