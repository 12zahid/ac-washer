import { useEffect, useState } from "react";
import api from "../api/axios";

export default function Settings() {
    const [settings, setSettings] = useState({
        commission_rate: "",
        min_withdrawal_amount: "",
    });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [msg, setMsg] = useState("");

    useEffect(() => {
        api.get("/admin/settings")
            .then((r) => setSettings(r.data))
            .finally(() => setLoading(false));
    }, []);

    const save = async (e) => {
        e.preventDefault();
        setSaving(true);
        setMsg("");
        try {
            await api.patch("/admin/settings", settings);
            setMsg("Settings saved successfully!");
            setTimeout(() => setMsg(""), 3000);
        } catch {
            setMsg("Failed to save settings.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="text-slate-400">Loading...</div>;

    return (
        <div>
            <div className="card card-pad mb-6">
                <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                    Settings
                </h2>
                <p className="text-sm text-slate-500 mt-1">
                    Platform-level settings used across pricing and withdrawals.
                </p>
            </div>

            <div className="card p-6 max-w-2xl">
                {msg && (
                    <div
                        className={`mb-4 p-3 rounded-xl border text-sm ${msg.includes("success") ? "bg-emerald-50 text-emerald-700 border-emerald-100" : "bg-red-50 text-red-700 border-red-100"}`}
                    >
                        {msg}
                    </div>
                )}
                <form onSubmit={save} className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-slate-700 mb-2">
                            Commission Rate (%)
                        </label>
                        <input
                            type="number"
                            value={settings.commission_rate}
                            onChange={(e) =>
                                setSettings({
                                    ...settings,
                                    commission_rate: e.target.value,
                                })
                            }
                            required
                            min="0"
                            max="100"
                            step="0.01"
                            className="input"
                        />
                        <p className="text-xs text-slate-500 mt-1">
                            Platform's share of each order
                        </p>
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-slate-700 mb-2">
                            Minimum Withdrawal Amount (₹)
                        </label>
                        <input
                            type="number"
                            value={settings.min_withdrawal_amount}
                            onChange={(e) =>
                                setSettings({
                                    ...settings,
                                    min_withdrawal_amount: e.target.value,
                                })
                            }
                            required
                            min="0"
                            step="0.01"
                            className="input"
                        />
                        <p className="text-xs text-slate-500 mt-1">
                            Providers can withdraw above this amount
                        </p>
                    </div>
                    <button
                        disabled={saving}
                        className="btn-primary px-6 py-2.5 disabled:opacity-50"
                    >
                        {saving ? "Saving..." : "Save Settings"}
                    </button>
                </form>
            </div>
        </div>
    );
}
