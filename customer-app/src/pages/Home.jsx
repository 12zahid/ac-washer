import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import api from '../api/axios'

export default function Home() {
  const [states, setStates] = useState([])
  const [districts, setDistricts] = useState([])
  const [companies, setCompanies] = useState([])
  const [form, setForm] = useState({
    state_id: '', district_id: '', ac_company_id: '',
    ac_type: 'split', tonnage: '1.5', quantity: 1,
    payment_method: 'cod', scheduled_at: '',
  })
  const [priceResult, setPriceResult] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    Promise.all([api.get('/common/states'), api.get('/common/ac-companies')])
      .then(([s, c]) => { setStates(s.data); setCompanies(c.data) })
  }, [])

  const loadDistricts = sid => {
    if (!sid) return
    api.get(`/common/districts?state_id=${sid}`).then(r => setDistricts(r.data))
  }

  const calcPrice = async () => {
    if (!form.district_id) return
    try {
      const { data } = await api.post('/customer/pricing/calculate', {
        district_id: form.district_id,
        items: [{ ac_type: form.ac_type, tonnage: form.tonnage, quantity: form.quantity }],
      })
      setPriceResult(data)
    } catch { setPriceResult(null) }
  }

  useEffect(() => { calcPrice() }, [form.district_id, form.ac_type, form.tonnage, form.quantity])

  const placeOrder = async e => {
    e.preventDefault(); setLoading(true); setError('')
    try {
      const { data } = await api.post('/customer/orders', {
        district_id: form.district_id,
        scheduled_at: form.scheduled_at,
        payment_method: form.payment_method,
        items: [{ ac_company_id: form.ac_company_id, ac_type: form.ac_type, tonnage: form.tonnage, quantity: form.quantity }],
      })
      navigate(`/orders/${data.id}`)
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to place order.')
    } finally { setLoading(false) }
  }

  const Field = ({ label, children }) => (
    <div>
      <label className="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{label}</label>
      {children}
    </div>
  )

  const selectClass = "w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition"

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero */}
      <div className="bg-gradient-to-br from-teal-600 to-cyan-700 px-4 pt-8 pb-20">
        <div className="max-w-xl mx-auto text-center">
          <div className="inline-flex items-center gap-2 bg-white/20 text-white text-xs font-semibold px-3 py-1.5 rounded-full mb-4">
            ❄️ Professional AC Cleaning
          </div>
          <h1 className="text-3xl font-extrabold text-white tracking-tight">Book a Service</h1>
          <p className="text-teal-100 text-sm mt-2">Fast, reliable AC cleaning at your doorstep</p>
        </div>
      </div>

      {/* Floating form card */}
      <div className="max-w-xl mx-auto px-4 -mt-12">
        <div className="bg-white rounded-3xl shadow-xl overflow-hidden">

          {/* Price preview strip */}
          {priceResult && (
            <div className="bg-teal-600 px-6 py-4 flex items-center justify-between">
              <div className="text-teal-100 text-sm">Estimated Price</div>
              <div className="text-white font-extrabold text-2xl">₹{priceResult.total_amount}</div>
            </div>
          )}

          <div className="p-6">
            {error && (
              <div className="bg-red-50 border border-red-100 text-red-700 text-sm p-3 rounded-xl mb-5 flex items-start gap-2">
                <span>⚠️</span><span>{error}</span>
              </div>
            )}

            <form onSubmit={placeOrder} className="space-y-4">
              <div className="grid grid-cols-2 gap-3">
                <Field label="State">
                  <select value={form.state_id} onChange={e => { setForm({...form, state_id: e.target.value, district_id: ''}); loadDistricts(e.target.value) }} required className={selectClass}>
                    <option value="">Select state</option>
                    {states.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                  </select>
                </Field>
                <Field label="District">
                  <select value={form.district_id} onChange={e => setForm({...form, district_id: e.target.value})} required className={selectClass}>
                    <option value="">Select district</option>
                    {districts.map(d => <option key={d.id} value={d.id}>{d.name}</option>)}
                  </select>
                </Field>
              </div>

              <Field label="AC Brand">
                <select value={form.ac_company_id} onChange={e => setForm({...form, ac_company_id: e.target.value})} required className={selectClass}>
                  <option value="">Select brand</option>
                  {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              </Field>

              <div className="grid grid-cols-3 gap-3">
                <Field label="Type">
                  <select value={form.ac_type} onChange={e => setForm({...form, ac_type: e.target.value})} className={selectClass}>
                    {['window','split','cassette'].map(t => <option key={t} value={t}>{t}</option>)}
                  </select>
                </Field>
                <Field label="Tonnage">
                  <select value={form.tonnage} onChange={e => setForm({...form, tonnage: e.target.value})} className={selectClass}>
                    {['1.0','1.5','2.0'].map(t => <option key={t} value={t}>{t}T</option>)}
                  </select>
                </Field>
                <Field label="Qty">
                  <input type="number" value={form.quantity} onChange={e => setForm({...form, quantity: parseInt(e.target.value)})} min={1} max={10} className={selectClass} />
                </Field>
              </div>

              <div className="grid grid-cols-2 gap-3">
                <Field label="Schedule">
                  <input type="datetime-local" value={form.scheduled_at} onChange={e => setForm({...form, scheduled_at: e.target.value})} required className={selectClass} />
                </Field>
                <Field label="Payment">
                  <select value={form.payment_method} onChange={e => setForm({...form, payment_method: e.target.value})} className={selectClass}>
                    <option value="cod">Cash on Delivery</option>
                    <option value="online">Online</option>
                  </select>
                </Field>
              </div>

              <button disabled={loading}
                className="w-full bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white font-bold py-3.5 rounded-2xl transition text-base mt-2">
                {loading ? 'Booking...' : '🔧 Book Now'}
              </button>
            </form>
          </div>
        </div>

        {/* Feature pills */}
        <div className="flex gap-3 mt-5 justify-center flex-wrap pb-8">
          {['⚡ Fast Booking', '🧼 Pro Cleaning', '📍 Live Tracking', '⭐ Rated Providers'].map(f => (
            <span key={f} className="bg-white border border-gray-200 text-gray-600 text-xs font-medium px-3 py-1.5 rounded-full shadow-sm">{f}</span>
          ))}
        </div>
      </div>
    </div>
  )
}
