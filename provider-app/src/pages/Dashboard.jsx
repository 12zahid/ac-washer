import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api from '../api/axios'

const STATUS_COLORS = {
  pending:     { bg: 'bg-amber-50',   text: 'text-amber-700',   border: 'border-amber-200' },
  accepted:    { bg: 'bg-sky-50',     text: 'text-sky-700',     border: 'border-sky-200' },
  on_the_way:  { bg: 'bg-violet-50',  text: 'text-violet-700',  border: 'border-violet-200' },
  arrived:     { bg: 'bg-fuchsia-50', text: 'text-fuchsia-700', border: 'border-fuchsia-200' },
  in_progress: { bg: 'bg-orange-50',  text: 'text-orange-700',  border: 'border-orange-200' },
  completed:   { bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
}

const NEXT = {
  accepted:   { status: 'on_the_way', label: '🚗 Start Journey',   color: 'bg-sky-600 hover:bg-sky-700' },
  on_the_way: { status: 'arrived',    label: '📍 Mark Arrived',    color: 'bg-violet-600 hover:bg-violet-700' },
  in_progress:{ status: 'completed',  label: '✅ Complete Job',    color: 'bg-emerald-600 hover:bg-emerald-700' },
}

export default function Dashboard() {
  const [orders, setOrders] = useState([])
  const [availableOrders, setAvailableOrders] = useState([])
  const [wallet, setWallet] = useState(null)
  const [isOnline, setIsOnline] = useState(false)
  const [toggling, setToggling] = useState(false)
  const [loading, setLoading] = useState(true)

  const load = () => {
    Promise.all([
      api.get('/provider/orders'),
      api.get('/provider/orders/available'),
      api.get('/provider/wallet'),
      api.get('/provider/profile'),
    ]).then(([o, av, w, p]) => {
      setOrders(o.data.data || [])
      setAvailableOrders(av.data.data || [])
      setWallet(w.data)
      setIsOnline(p.data.provider_profile?.is_online || false)
    }).catch(() => {}).finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
    const t = setInterval(load, 15000)
    return () => clearInterval(t)
  }, [])

  const toggleOnline = async () => {
    setToggling(true)
    try {
      await api.patch('/provider/status', { is_online: !isOnline })
      setIsOnline(v => !v)
    } finally { setToggling(false) }
  }

  const advance = async (orderId, status) => {
    try { await api.patch(`/provider/orders/${orderId}/status`, { status }); load() }
    catch (e) { alert(e.response?.data?.message || 'Error') }
  }

  const activeOrders = orders.filter(o => !['completed', 'cancelled'].includes(o.status))

  if (loading) return (
    <div className="min-h-screen flex items-center justify-center">
      <div className="w-10 h-10 border-4 border-orange-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )

  return (
    <div className="min-h-screen bg-gray-100">
      {/* Header bar */}
      <div className={`${isOnline ? 'bg-emerald-600' : 'bg-gray-700'} transition-colors duration-500`}>
        <div className="max-w-lg mx-auto px-4 py-4 flex items-center justify-between">
          <div>
            <p className="text-white font-bold text-lg">My Dashboard</p>
            <p className="text-white/70 text-xs">{isOnline ? 'Accepting new orders' : 'Not accepting orders'}</p>
          </div>
          {/* Big prominent online/offline button */}
          <button
            onClick={toggleOnline}
            disabled={toggling}
            className={`px-5 py-2.5 rounded-full font-bold text-sm transition-all shadow-lg disabled:opacity-60
              ${isOnline
                ? 'bg-white text-emerald-700 hover:bg-emerald-50'
                : 'bg-emerald-500 text-white hover:bg-emerald-400'
              }`}
          >
            {toggling ? '...' : isOnline ? '🟢 Online' : '⚫ Go Online'}
          </button>
        </div>
      </div>

      <div className="max-w-lg mx-auto px-4 py-5 space-y-5">

        {/* Wallet strip */}
        <div className="bg-white rounded-2xl shadow-sm p-4 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-11 h-11 bg-orange-100 rounded-xl flex items-center justify-center text-xl">💰</div>
            <div>
              <p className="text-xs text-gray-500 font-medium">Wallet Balance</p>
              <p className="text-2xl font-extrabold text-gray-800">₹{wallet?.balance || '0.00'}</p>
            </div>
          </div>
          <Link to="/wallet"
            className="text-sm font-semibold text-orange-600 bg-orange-50 hover:bg-orange-100 px-4 py-2 rounded-xl transition">
            Withdraw →
          </Link>
        </div>

        {/* New order requests */}
        {availableOrders.length > 0 && (
          <div>
            <div className="flex items-center gap-2 mb-3">
              <span className="w-2.5 h-2.5 bg-green-500 rounded-full animate-ping inline-block" />
              <h2 className="font-bold text-gray-800">New Requests <span className="text-green-600">({availableOrders.length})</span></h2>
            </div>
            <div className="space-y-3">
              {availableOrders.map(o => (
                <div key={o.id} className="bg-white rounded-2xl shadow-sm border-l-4 border-green-500 p-4">
                  <div className="flex justify-between items-center mb-2">
                    <div>
                      <p className="font-bold text-gray-800">Order #{o.id}</p>
                      <p className="text-xs text-gray-500">{o.customer?.name}</p>
                    </div>
                    <p className="text-xl font-extrabold text-green-600">₹{o.total_amount}</p>
                  </div>
                  <div className="flex flex-wrap gap-1 mb-3">
                    {o.items?.map((item, i) => (
                      <span key={i} className="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full">
                        {item.ac_type} {item.tonnage}t ×{item.quantity}
                      </span>
                    ))}
                  </div>
                  <button onClick={() => advance(o.id, 'accepted')}
                    className="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 rounded-xl text-sm transition">
                    Accept Order
                  </button>
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Active jobs */}
        <div>
          <h2 className="font-bold text-gray-800 mb-3">
            Active Jobs {activeOrders.length > 0 && <span className="text-orange-600">({activeOrders.length})</span>}
          </h2>
          {activeOrders.length === 0 ? (
            <div className="bg-white rounded-2xl shadow-sm p-8 text-center">
              <p className="text-4xl mb-2">🛠️</p>
              <p className="text-gray-400 text-sm">No active jobs right now</p>
            </div>
          ) : (
            <div className="space-y-3">
              {activeOrders.map(o => {
                const sc = STATUS_COLORS[o.status] || STATUS_COLORS.accepted
                const nx = NEXT[o.status]
                return (
                  <div key={o.id} className={`bg-white rounded-2xl shadow-sm border-l-4 ${sc.border} p-4`}>
                    <div className="flex justify-between items-start mb-2">
                      <div>
                        <p className="font-bold text-gray-800">Order #{o.id}</p>
                        <p className="text-xs text-gray-500">{o.customer?.name}</p>
                      </div>
                      <span className={`text-xs font-semibold px-2.5 py-1 rounded-full ${sc.bg} ${sc.text}`}>
                        {o.status.replace(/_/g, ' ')}
                      </span>
                    </div>
                    <div className="flex flex-wrap gap-1 mb-3">
                      {o.items?.map((item, i) => (
                        <span key={i} className="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full">
                          {item.ac_type} {item.tonnage}t ×{item.quantity}
                        </span>
                      ))}
                      <span className="text-xs font-bold text-gray-700 ml-auto">₹{o.total_amount}</span>
                    </div>
                    <div className="flex gap-2">
                      {nx && (
                        <button onClick={() => advance(o.id, nx.status)}
                          className={`flex-1 ${nx.color} text-white font-semibold py-2 rounded-xl text-sm transition`}>
                          {nx.label}
                        </button>
                      )}
                      {o.status === 'arrived' && (
                        <Link to={`/otp/${o.id}`}
                          className="flex-1 bg-fuchsia-600 hover:bg-fuchsia-700 text-white font-semibold py-2 rounded-xl text-sm transition text-center">
                          🔐 Enter OTP
                        </Link>
                      )}
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </div>

      </div>
    </div>
  )
}
