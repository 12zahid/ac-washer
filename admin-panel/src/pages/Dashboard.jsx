import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api from '../api/axios'

function MetricCard({ icon, label, value, sub, accent }) {
  const accents = {
    blue:   'border-blue-500/30 bg-blue-500/5',
    green:  'border-green-500/30 bg-green-500/5',
    yellow: 'border-yellow-500/30 bg-yellow-500/5',
    red:    'border-red-500/30 bg-red-500/5',
    purple: 'border-purple-500/30 bg-purple-500/5',
  }
  const iconBg = {
    blue:   'bg-blue-500/20 text-blue-400',
    green:  'bg-green-500/20 text-green-400',
    yellow: 'bg-yellow-500/20 text-yellow-400',
    red:    'bg-red-500/20 text-red-400',
    purple: 'bg-purple-500/20 text-purple-400',
  }
  return (
    <div className={`rounded-2xl border p-5 ${accents[accent]}`}>
      <div className="flex items-start justify-between mb-4">
        <div className={`w-10 h-10 rounded-xl flex items-center justify-center text-lg ${iconBg[accent]}`}>{icon}</div>
      </div>
      <p className="text-3xl font-extrabold text-white tracking-tight">{value ?? '—'}</p>
      <p className="text-sm text-gray-400 mt-1">{label}</p>
      {sub && <p className="text-xs text-gray-600 mt-0.5">{sub}</p>}
    </div>
  )
}

export default function Dashboard() {
  const [stats, setStats] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/admin/dashboard').then(r => setStats(r.data)).finally(() => setLoading(false))
  }, [])

  if (loading) return (
    <div className="flex items-center justify-center h-64">
      <div className="w-8 h-8 border-2 border-blue-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )

  return (
    <div>
      {/* Page title */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-2xl font-extrabold text-white tracking-tight">Overview</h1>
          <p className="text-sm text-gray-500 mt-1">Today's platform snapshot</p>
        </div>
        <div className="flex gap-3">
          <Link to="/withdrawals" className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition">
            Withdrawals
          </Link>
          <Link to="/orders" className="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm font-semibold rounded-xl transition">
            View Orders
          </Link>
        </div>
      </div>

      {/* Revenue hero */}
      <div className="rounded-2xl bg-gradient-to-br from-blue-600 to-blue-800 p-6 mb-6 relative overflow-hidden">
        <div className="absolute top-0 right-0 w-48 h-48 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/2" />
        <p className="text-blue-200 text-sm font-medium">Total Revenue Today</p>
        <p className="text-5xl font-extrabold text-white mt-2 tracking-tight">₹{stats?.revenue_today ?? 0}</p>
        <p className="text-blue-300 text-xs mt-2">Updated in real-time</p>
      </div>

      {/* Metric grid */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <MetricCard icon="📋" label="Orders Today"        value={stats?.orders_today}        accent="blue" />
        <MetricCard icon="🔧" label="Active Providers"    value={stats?.active_providers}    accent="green" />
        <MetricCard icon="📄" label="Pending KYC"         value={stats?.pending_kyc}         accent="yellow" />
        <MetricCard icon="💳" label="Pending Withdrawals" value={stats?.pending_withdrawals} accent="red" />
      </div>

      {/* Quick actions */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {[
          { to: '/customers',   label: 'Manage Customers',  icon: '👥', color: 'hover:bg-gray-800' },
          { to: '/providers',   label: 'Manage Providers',  icon: '🔧', color: 'hover:bg-gray-800' },
          { to: '/pricing',     label: 'Pricing Rules',     icon: '💰', color: 'hover:bg-gray-800' },
          { to: '/settings',    label: 'Settings',          icon: '⚙️',  color: 'hover:bg-gray-800' },
        ].map(a => (
          <Link key={a.to} to={a.to}
            className={`flex items-center gap-3 p-4 rounded-2xl border border-gray-800 bg-gray-900 ${a.color} transition group`}>
            <span className="text-xl">{a.icon}</span>
            <span className="text-sm font-medium text-gray-300 group-hover:text-white transition">{a.label}</span>
          </Link>
        ))}
      </div>
    </div>
  )
}
