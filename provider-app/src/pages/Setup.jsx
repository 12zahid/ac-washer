import { useEffect, useMemo, useState } from 'react'
import api from '../api/axios'

const KYC_STYLES = {
  verified:   { bg: 'bg-emerald-100', text: 'text-emerald-700', icon: '✅' },
  pending:    { bg: 'bg-amber-100',   text: 'text-amber-700',   icon: '⏳' },
  rejected:   { bg: 'bg-red-100',     text: 'text-red-700',     icon: '❌' },
  unverified: { bg: 'bg-gray-100',    text: 'text-gray-600',    icon: '📋' },
}

export default function Setup() {
  const [profile, setProfile] = useState(null)
  const [states, setStates] = useState([])
  const [districts, setDistricts] = useState([])
  const [selectedStateId, setSelectedStateId] = useState('')
  const [selectedDistrictIds, setSelectedDistrictIds] = useState([])
  const [govtIdFile, setGovtIdFile] = useState(null)
  const [photoFile, setPhotoFile] = useState(null)
  const [loading, setLoading] = useState(true)
  const [savingDistricts, setSavingDistricts] = useState(false)
  const [submittingKyc, setSubmittingKyc] = useState(false)
  const [msg, setMsg] = useState('')
  const [err, setErr] = useState('')

  const kycStatus = profile?.provider_profile?.kyc_status || 'unverified'
  const kycStyle = KYC_STYLES[kycStatus] || KYC_STYLES.unverified

  const loadProfile = () => api.get('/provider/profile').then(r => setProfile(r.data))
  const loadServiceDistricts = () =>
    api.get('/provider/service-districts').then(r => {
      const list = r.data || []
      setSelectedDistrictIds(list.map(d => d.id))
      if (!selectedStateId && list[0]?.state_id) setSelectedStateId(String(list[0].state_id))
    })
  const loadStates = () => api.get('/common/states').then(r => setStates(r.data || []))

  useEffect(() => {
    setLoading(true)
    Promise.allSettled([loadProfile(), loadServiceDistricts(), loadStates()])
      .finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    if (!selectedStateId) { setDistricts([]); return }
    api.get('/common/districts', { params: { state_id: selectedStateId } })
      .then(r => setDistricts(r.data || []))
      .catch(() => setDistricts([]))
  }, [selectedStateId])

  const toggleDistrict = id => {
    setSelectedDistrictIds(prev => {
      if (prev.includes(id)) return prev.filter(x => x !== id)
      if (prev.length >= 5) return prev
      return [...prev, id]
    })
  }

  const saveDistricts = async () => {
    setSavingDistricts(true); setMsg(''); setErr('')
    try {
      await api.post('/provider/service-districts', { district_ids: selectedDistrictIds })
      setMsg('Service districts saved successfully.')
    } catch (e) {
      setErr(e.response?.data?.message || 'Failed to save districts.')
    } finally { setSavingDistricts(false) }
  }

  const submitKyc = async e => {
    e.preventDefault(); setSubmittingKyc(true); setMsg(''); setErr('')
    try {
      const fd = new FormData()
      fd.append('govt_id', govtIdFile)
      fd.append('photo', photoFile)
      await api.post('/provider/kyc', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      setMsg('KYC submitted. Awaiting admin approval.')
      setGovtIdFile(null); setPhotoFile(null)
      await loadProfile()
    } catch (e2) {
      setErr(e2.response?.data?.message || 'Failed to submit KYC.')
    } finally { setSubmittingKyc(false) }
  }

  if (loading) return (
    <div className="min-h-screen flex items-center justify-center">
      <div className="w-10 h-10 border-4 border-orange-500 border-t-transparent rounded-full animate-spin" />
    </div>
  )

  return (
    <div className="min-h-screen bg-gray-100">
      {/* Page header */}
      <div className="bg-white border-b border-gray-200">
        <div className="max-w-lg mx-auto px-4 py-5">
          <div className="flex items-center justify-between">
            <div>
              <h1 className="text-xl font-extrabold text-gray-900 tracking-tight">Account Setup</h1>
              <p className="text-sm text-gray-500 mt-0.5">Complete both steps to start receiving orders</p>
            </div>
            <div className={`flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold ${kycStyle.bg} ${kycStyle.text}`}>
              <span>{kycStyle.icon}</span>
              <span>KYC {kycStatus}</span>
            </div>
          </div>
        </div>
      </div>

      <div className="max-w-lg mx-auto px-4 py-5 space-y-4">

        {/* Feedback */}
        {(msg || err) && (
          <div className={`p-4 rounded-2xl text-sm font-medium flex items-start gap-2 ${err ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'}`}>
            <span>{err ? '⚠️' : '✅'}</span>
            <span>{err || msg}</span>
          </div>
        )}

        {/* Step 1 — Districts */}
        <div className="bg-white rounded-2xl shadow-sm overflow-hidden">
          <div className="bg-gradient-to-r from-orange-500 to-amber-500 px-5 py-4">
            <div className="flex items-center gap-3">
              <div className="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center text-white font-bold text-sm">1</div>
              <div>
                <p className="text-white font-bold">Service Districts</p>
                <p className="text-white/70 text-xs">Select up to 5 districts</p>
              </div>
              <div className="ml-auto bg-white/20 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                {selectedDistrictIds.length}/5
              </div>
            </div>
          </div>

          <div className="p-5 space-y-4">
            <div>
              <label className="block text-xs font-semibold text-gray-600 mb-1.5">State</label>
              <select value={selectedStateId} onChange={e => setSelectedStateId(e.target.value)}
                className="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white">
                <option value="">Select a state</option>
                {states.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
              </select>
            </div>

            {selectedStateId && (
              <div>
                <label className="block text-xs font-semibold text-gray-600 mb-1.5">Districts</label>
                <div className="max-h-52 overflow-y-auto border border-gray-200 rounded-xl p-3 bg-gray-50 grid grid-cols-2 gap-2">
                  {districts.length === 0 ? (
                    <p className="col-span-2 text-sm text-gray-400 text-center py-4">No districts found</p>
                  ) : districts.map(d => {
                    const checked = selectedDistrictIds.includes(d.id)
                    const disabled = !checked && selectedDistrictIds.length >= 5
                    return (
                      <label key={d.id}
                        className={`flex items-center gap-2 text-sm px-3 py-2 rounded-xl border cursor-pointer transition
                          ${checked ? 'border-orange-300 bg-orange-50 text-orange-800' : 'border-gray-200 bg-white text-gray-700 hover:border-orange-200'}
                          ${disabled ? 'opacity-40 cursor-not-allowed' : ''}`}>
                        <input type="checkbox" checked={checked} disabled={disabled} onChange={() => toggleDistrict(d.id)} className="accent-orange-500" />
                        {d.name}
                      </label>
                    )
                  })}
                </div>
              </div>
            )}

            <button onClick={saveDistricts} disabled={savingDistricts || selectedDistrictIds.length === 0}
              className="w-full bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white font-bold py-3 rounded-xl transition text-sm">
              {savingDistricts ? 'Saving...' : '💾 Save Districts'}
            </button>
          </div>
        </div>

        {/* Step 2 — KYC */}
        <div className="bg-white rounded-2xl shadow-sm overflow-hidden">
          <div className="bg-gradient-to-r from-violet-600 to-purple-600 px-5 py-4">
            <div className="flex items-center gap-3">
              <div className="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center text-white font-bold text-sm">2</div>
              <div>
                <p className="text-white font-bold">KYC Verification</p>
                <p className="text-white/70 text-xs">Upload your identity documents</p>
              </div>
            </div>
          </div>

          <div className="p-5">
            {kycStatus === 'verified' ? (
              <div className="text-center py-6">
                <div className="text-5xl mb-3">✅</div>
                <p className="font-bold text-emerald-700">KYC Verified</p>
                <p className="text-sm text-gray-500 mt-1">Your account is fully verified</p>
              </div>
            ) : kycStatus === 'pending' ? (
              <div className="text-center py-6">
                <div className="text-5xl mb-3">⏳</div>
                <p className="font-bold text-amber-700">Under Review</p>
                <p className="text-sm text-gray-500 mt-1">Admin is reviewing your documents</p>
              </div>
            ) : (
              <form onSubmit={submitKyc} className="space-y-4">
                {kycStatus === 'rejected' && profile?.provider_profile?.kyc_rejection_reason && (
                  <div className="bg-red-50 border border-red-100 rounded-xl p-3 text-sm text-red-700">
                    <p className="font-semibold mb-1">Rejection reason:</p>
                    <p>{profile.provider_profile.kyc_rejection_reason}</p>
                  </div>
                )}
                <div>
                  <label className="block text-xs font-semibold text-gray-600 mb-1.5">Government ID (jpg/png/pdf)</label>
                  <div className="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-violet-300 transition">
                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" required
                      onChange={e => setGovtIdFile(e.target.files?.[0] || null)}
                      className="w-full text-sm text-gray-600" />
                    {govtIdFile && <p className="text-xs text-violet-600 mt-1">📄 {govtIdFile.name}</p>}
                  </div>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-gray-600 mb-1.5">Your Photo (jpg/png)</label>
                  <div className="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-violet-300 transition">
                    <input type="file" accept=".jpg,.jpeg,.png" required
                      onChange={e => setPhotoFile(e.target.files?.[0] || null)}
                      className="w-full text-sm text-gray-600" />
                    {photoFile && <p className="text-xs text-violet-600 mt-1">🖼️ {photoFile.name}</p>}
                  </div>
                </div>
                <button disabled={submittingKyc || !govtIdFile || !photoFile}
                  className="w-full bg-violet-600 hover:bg-violet-700 disabled:opacity-50 text-white font-bold py-3 rounded-xl transition text-sm">
                  {submittingKyc ? 'Submitting...' : '📤 Submit KYC'}
                </button>
              </form>
            )}
          </div>
        </div>

      </div>
    </div>
  )
}
