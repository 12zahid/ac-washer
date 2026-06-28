import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api from '../api/axios'

const STATUS = {
  pending:     { label: 'Pending',     dot: 'bg-amber-400',   badge: 'bg-amber-50 text-amber-700 border-amber-200' },
  accepted:    { label: 'Accepted',    dot: 'bg-blue-400',    badge: 'bg-blue-50 text-blue-700 border-blue-200' },
  on_the_way:  { label: 'On The Way',  dot: 'bg-violet-400',  badge: 'bg-violet-50 text-violet-700 border-violet-200' },
  arrived:     { label: 'Arrived',     dot: 'bg-fuchsia-400', badge: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200' },
  in_progress: { label: 'In Progress', dot: 'bg-orange-400',  badge: 'bg-orange-50 text-orange-700 border-orange-200' },
  completed:   { label: 'Completed',   dot: 'bg-emerald-400', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  cancelled:   { label: 'Cancelled',   dot: 'bg-red-400',     badge: 'bg-red-50 text-red-700 border-red-200' },
}

export default function Orders() {
  const [orders, setOrders] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/customer/orders').then(r => setOrders(r.data.data)).finally(() => setLoading(false))
  }, [])

  if (loading) return (
    <div className="min-h-screen flex items-center justify-center">
      <div className="w-8 h-8 border-2 border-teal-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-white border-b border-gray-100 sticky top-0 z-10">
        <div className="max-w-xl mx-auto px-4 py-4 flex items-center justify-between">
          <h1 className="text-lg font-extrabold text-gray-900 tracking-tight">My Orders</h1>
          <Link to="/" className="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
            + New
          </Link>
        </div>
      </div>

      <div className="max-w-xl mx-auto px-4 py-5">
        {orders.length === 0 ? (
          <div className="bg-white rounded-3xl border border-gray-100 p-12 text-center shadow-sm">
            <div className="text-5xl mb-4">🧊</div>
            <p className="font-bold text-gray-800 text-lg">No orders yet</p>
            <p className="text-gray-500 text-sm mt-1 mb-5">Your bookings will appear here</p>
            <Link to="/" className="inline-block bg-teal-600 hover:bg-teal-700 text-white font-semibold px-6 py-2.5 rounded-xl transition">
              Book Now
            </Link>
          </div>
        ) : (
          <div className="space-y-3">
            {orders.map(o => {
              const s = STATUS[o.status] || STATUS.pending
              return (
                <Link key={o.id} to={`/orders/${o.id}`}
                  className="block bg-white rounded-2xl border border-gray-100 p-4 shadow-sm hover:shadow-md hover:border-teal-200 transition">
                  <div className="flex items-start justify-between mb-3">
                    <div>
                      <p className="font-bold text-gray-900">Order #{o.id}</p>
                      <p className="text-xs text-gray-400 mt-0.5">
                        {new Date(o.scheduled_at).toLocaleDateString('en-IN', { day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' })}
                      </p>
                    </div>
                    <span className={`flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border ${s.badge}`}>
                      <span className={`w-1.5 h-1.5 rounded-full ${s.dot}`} />
                      {s.label}
                    </span>
                  </div>
                  <div className="flex items-center justify-between">
                    <div className="flex gap-1.5">
                      {o.items?.slice(0,2).map((item, i) => (
                        <span key={i} className="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-lg">
                          {item.ac_type} {item.tonnage}T
                        </span>
                      ))}
                      {o.items?.length > 2 && <span className="text-xs text-gray-400">+{o.items.length - 2}</span>}
                    </div>
                    <p className="font-extrabold text-teal-700">₹{o.total_amount}</p>
                  </div>
                </Link>
              )
            })}
          </div>
        )}
      </div>
    </div>
  )
}
