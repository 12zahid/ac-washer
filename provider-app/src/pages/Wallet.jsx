import { useEffect, useState } from 'react'
import api from '../api/axios'

export default function Wallet() {
  const [wallet, setWallet] = useState(null)
  const [transactions, setTransactions] = useState([])
  const [withdrawals, setWithdrawals] = useState([])
  const [form, setForm] = useState({ amount: '', bank_account_name: '', bank_account_number: '', bank_ifsc: '' })
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [msg, setMsg] = useState('')
  const [isErr, setIsErr] = useState(false)
  const [tab, setTab] = useState('withdraw') // withdraw | history | requests

  const load = () => {
    Promise.all([
      api.get('/provider/wallet'),
      api.get('/provider/wallet/transactions'),
      api.get('/provider/withdrawals'),
    ]).then(([w, t, wr]) => {
      setWallet(w.data)
      setTransactions(t.data.data || [])
      setWithdrawals(wr.data.data || [])
    }).finally(() => setLoading(false))
  }

  useEffect(() => { load() }, [])

  const withdraw = async e => {
    e.preventDefault(); setSubmitting(true); setMsg(''); setIsErr(false)
    try {
      await api.post('/provider/withdrawals', form)
      setMsg('Withdrawal request submitted successfully!')
      setForm({ amount: '', bank_account_name: '', bank_account_number: '', bank_ifsc: '' })
      load()
    } catch (err) {
      setMsg(err.response?.data?.message || 'Failed to submit request.')
      setIsErr(true)
    } finally { setSubmitting(false) }
  }

  if (loading) return (
    <div className="min-h-screen flex items-center justify-center">
      <div className="w-10 h-10 border-4 border-orange-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )

  const statusStyle = {
    pending:  'bg-amber-100 text-amber-700',
    approved: 'bg-emerald-100 text-emerald-700',
    rejected: 'bg-red-100 text-red-700',
  }

  return (
    <div className="min-h-screen bg-gray-100">
      {/* Balance hero */}
      <div className="bg-gradient-to-br from-orange-500 via-orange-600 to-rose-600 px-4 pt-8 pb-16">
        <div className="max-w-lg mx-auto text-center">
          <p className="text-white/70 text-sm font-medium mb-1">Available Balance</p>
          <p className="text-5xl font-extrabold text-white tracking-tight">₹{wallet?.balance || '0.00'}</p>
          <p className="text-white/60 text-xs mt-2">Withdraw anytime to your bank account</p>
        </div>
      </div>

      {/* Tab card floating over hero */}
      <div className="max-w-lg mx-auto px-4 -mt-8">
        <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
          {/* Tabs */}
          <div className="flex border-b border-gray-100">
            {[
              { key: 'withdraw', label: '💸 Withdraw' },
              { key: 'history',  label: '📊 History' },
              { key: 'requests', label: '📋 Requests' },
            ].map(t => (
              <button key={t.key} onClick={() => setTab(t.key)}
                className={`flex-1 py-3.5 text-sm font-semibold transition border-b-2 ${tab === t.key ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700'}`}>
                {t.label}
              </button>
            ))}
          </div>

          <div className="p-5">
            {/* Withdraw tab */}
            {tab === 'withdraw' && (
              <div>
                {msg && (
                  <div className={`mb-4 p-3 rounded-xl text-sm font-medium flex items-start gap-2 ${isErr ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'}`}>
                    <span>{isErr ? '⚠️' : '✅'}</span><span>{msg}</span>
                  </div>
                )}
                <form onSubmit={withdraw} className="space-y-3">
                  <div>
                    <label className="block text-xs font-semibold text-gray-600 mb-1">Amount (₹)</label>
                    <input type="number" value={form.amount} onChange={e => setForm({...form, amount: e.target.value})}
                      placeholder="Enter amount" required
                      className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white" />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-gray-600 mb-1">Account Holder Name</label>
                    <input type="text" value={form.bank_account_name} onChange={e => setForm({...form, bank_account_name: e.target.value})}
                      placeholder="Full name as per bank" required
                      className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white" />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-gray-600 mb-1">Account Number</label>
                    <input type="text" value={form.bank_account_number} onChange={e => setForm({...form, bank_account_number: e.target.value})}
                      placeholder="Bank account number" required
                      className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white" />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-gray-600 mb-1">IFSC Code</label>
                    <input type="text" value={form.bank_ifsc} onChange={e => setForm({...form, bank_ifsc: e.target.value.toUpperCase()})}
                      placeholder="e.g. SBIN0001234" required
                      className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white" />
                  </div>
                  <button disabled={submitting}
                    className="w-full bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white font-bold py-3 rounded-xl transition">
                    {submitting ? 'Submitting...' : '💸 Request Withdrawal'}
                  </button>
                </form>
              </div>
            )}

            {/* History tab */}
            {tab === 'history' && (
              <div>
                {transactions.length === 0 ? (
                  <div className="text-center py-10">
                    <p className="text-3xl mb-2">📊</p>
                    <p className="text-gray-400 text-sm">No transactions yet</p>
                  </div>
                ) : (
                  <div className="space-y-2">
                    {transactions.map(t => (
                      <div key={t.id} className={`flex items-center justify-between p-3 rounded-xl ${t.type === 'credit' ? 'bg-emerald-50' : 'bg-red-50'}`}>
                        <div>
                          <p className="text-sm font-semibold capitalize text-gray-800">{t.type}</p>
                          <p className="text-xs text-gray-500">{t.description || t.reference_type || '—'}</p>
                          <p className="text-xs text-gray-400">{new Date(t.created_at).toLocaleDateString()}</p>
                        </div>
                        <div className="text-right">
                          <p className={`font-extrabold text-lg ${t.type === 'credit' ? 'text-emerald-600' : 'text-red-600'}`}>
                            {t.type === 'credit' ? '+' : '-'}₹{t.amount}
                          </p>
                          <p className="text-xs text-gray-400">Bal: ₹{t.balance_after}</p>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            )}

            {/* Requests tab */}
            {tab === 'requests' && (
              <div>
                {withdrawals.length === 0 ? (
                  <div className="text-center py-10">
                    <p className="text-3xl mb-2">📋</p>
                    <p className="text-gray-400 text-sm">No withdrawal requests yet</p>
                  </div>
                ) : (
                  <div className="space-y-3">
                    {withdrawals.map(w => (
                      <div key={w.id} className="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <div className="flex justify-between items-start mb-2">
                          <p className="font-bold text-gray-800">₹{w.amount}</p>
                          <span className={`text-xs font-semibold px-2.5 py-1 rounded-full ${statusStyle[w.status] || 'bg-gray-100 text-gray-600'}`}>
                            {w.status}
                          </span>
                        </div>
                        <p className="text-xs text-gray-500">{w.bank_account_name} • {w.bank_ifsc}</p>
                        <p className="text-xs text-gray-400 mt-1">{new Date(w.created_at).toLocaleDateString()}</p>
                        {w.admin_note && (
                          <p className="text-xs text-red-600 mt-1 bg-red-50 px-2 py-1 rounded-lg">Note: {w.admin_note}</p>
                        )}
                      </div>
                    ))}
                  </div>
                )}
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="h-8" />
    </div>
  )
}
