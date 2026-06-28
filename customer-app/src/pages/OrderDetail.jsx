import { useEffect, useState } from 'react'
import { useParams, Link } from 'react-router-dom'
import api from '../api/axios'

const STATUS = {
  pending:     { label: 'Pending',     badge: 'bg-amber-50 text-amber-700 border-amber-200' },
  accepted:    { label: 'Accepted',    badge: 'bg-blue-50 text-blue-700 border-blue-200' },
  on_the_way:  { label: 'On The Way',  badge: 'bg-violet-50 text-violet-700 border-violet-200' },
  arrived:     { label: 'Arrived',     badge: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200' },
  in_progress: { label: 'In Progress', badge: 'bg-orange-50 text-orange-700 border-orange-200' },
  completed:   { label: 'Completed',   badge: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  cancelled:   { label: 'Cancelled',   badge: 'bg-red-50 text-red-700 border-red-200' },
}

const STEPS = ['pending','accepted','on_the_way','arrived','in_progress','completed']
const STEP_INFO = {
  pending:     { label: 'Order Placed',       icon: '📋' },
  accepted:    { label: 'Provider Assigned',  icon: '✅' },
  on_the_way:  { label: 'Provider On The Way',icon: '🚗' },
  arrived:     { label: 'Provider Arrived',   icon: '📍' },
  in_progress: { label: 'Work In Progress',   icon: '🔧' },
  completed:   { label: 'Service Completed',  icon: '🎉' },
}

export default function OrderDetail() {
  const { id } = useParams()
  const [order, setOrder] = useState(null)
  const [loading, setLoading] = useState(true)
  const [review, setReview] = useState({ rating: 5, comment: '' })
  const [reviewed, setReviewed] = useState(false)
  const [cancelling, setCancelling] = useState(false)

  const load = () => api.get(`/customer/orders/${id}`).then(r => setOrder(r.data)).finally(() => setLoading(false))

  useEffect(() => { load() }, [id])

  const cancel = async () => {
    if (!confirm('Cancel this order?')) return
    setCancelling(true)
    try { await api.delete(`/customer/orders/${id}`); load() }
    catch (e) { alert(e.response?.data?.message || 'Cannot cancel') }
    finally { setCancelling(false) }
  }

  const submitReview = async e => {
    e.preventDefault()
    await api.post(`/customer/orders/${id}/reviews`, review)
    setReviewed(true)
  }

  if (loading) return (
    <div className="min-h-screen flex items-center justify-center">
      <div className="w-8 h-8 border-2 border-teal-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )
  if (!order) return <div className="min-h-screen flex items-center justify-center text-red-500">Order not found</div>

  const currentStep = STEPS.indexOf(order.status)
  const s = STATUS[order.status] || STATUS.pending

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-white border-b border-gray-100 sticky top-0 z-10">
        <div className="max-w-xl mx-auto px-4 py-4 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <Link to="/orders" className="text-gray-400 hover:text-gray-600 transition">←</Link>
            <h1 className="text-lg font-extrabold text-gray-900">Order #{order.id}</h1>
          </div>
          <span className={`text-xs font-semibold px-3 py-1.5 rounded-full border ${s.badge}`}>{s.label}</span>
        </div>
      </div>

      <div className="max-w-xl mx-auto px-4 py-5 space-y-4">

        {/* Progress tracker */}
        <div className="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
          <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-4">Order Progress</p>
          <div className="relative">
            {/* Vertical line */}
            <div className="absolute left-4 top-4 bottom-4 w-0.5 bg-gray-100" />
            <div className="space-y-4">
              {STEPS.map((step, i) => {
                const done = i < currentStep
                const active = i === currentStep
                const future = i > currentStep
                const info = STEP_INFO[step]
                return (
                  <div key={step} className={`flex items-center gap-4 relative ${future ? 'opacity-30' : ''}`}>
                    <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm z-10 flex-shrink-0 ${
                      done ? 'bg-teal-600 text-white' : active ? 'bg-teal-100 text-teal-700 ring-2 ring-teal-500' : 'bg-gray-100 text-gray-400'
                    }`}>
                      {done ? '✓' : info.icon}
                    </div>
                    <div>
                      <p className={`text-sm font-semibold ${active ? 'text-teal-700' : 'text-gray-700'}`}>{info.label}</p>
                    </div>
                  </div>
                )
              })}
            </div>
          </div>
        </div>

        {/* Order items */}
        <div className="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
          <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">AC Units</p>
          <div className="space-y-2">
            {order.items?.map((item, i) => (
              <div key={i} className="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                <div className="flex items-center gap-2">
                  <span className="text-lg">❄️</span>
                  <div>
                    <p className="text-sm font-medium text-gray-800 capitalize">{item.ac_type} AC</p>
                    <p className="text-xs text-gray-400">{item.tonnage} ton × {item.quantity}</p>
                  </div>
                </div>
                <p className="font-bold text-gray-800">₹{item.line_total}</p>
              </div>
            ))}
          </div>
          <div className="flex justify-between items-center mt-3 pt-3 border-t border-gray-100">
            <p className="font-bold text-gray-800">Total</p>
            <p className="text-xl font-extrabold text-teal-700">₹{order.total_amount}</p>
          </div>
        </div>

        {/* Provider info */}
        {order.provider && (
          <div className="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
            <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Your Provider</p>
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 bg-teal-100 rounded-full flex items-center justify-center text-lg">🔧</div>
              <div>
                <p className="font-semibold text-gray-800">{order.provider.name}</p>
                <p className="text-sm text-gray-400">{order.provider.phone}</p>
              </div>
            </div>
          </div>
        )}

        {/* Cancel */}
        {['pending','accepted'].includes(order.status) && (
          <button onClick={cancel} disabled={cancelling}
            className="w-full bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 font-semibold py-3 rounded-2xl transition disabled:opacity-50">
            {cancelling ? 'Cancelling...' : '✕ Cancel Order'}
          </button>
        )}

        {/* Review */}
        {order.status === 'completed' && !reviewed && (
          <div className="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
            <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-4">Rate Your Experience</p>
            <form onSubmit={submitReview} className="space-y-4">
              <div className="flex gap-2 justify-center">
                {[1,2,3,4,5].map(n => (
                  <button key={n} type="button" onClick={() => setReview({...review, rating: n})}
                    className={`text-3xl transition ${n <= review.rating ? 'text-yellow-400' : 'text-gray-200'}`}>★</button>
                ))}
              </div>
              <textarea value={review.comment} onChange={e => setReview({...review, comment: e.target.value})}
                placeholder="Tell us about your experience..." rows={3}
                className="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition" />
              <button className="w-full bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 rounded-2xl transition">
                Submit Review
              </button>
            </form>
          </div>
        )}

        {reviewed && (
          <div className="bg-emerald-50 border border-emerald-200 text-emerald-700 text-center p-5 rounded-2xl font-semibold">
            🎉 Thank you for your review!
          </div>
        )}

      </div>
    </div>
  )
}
