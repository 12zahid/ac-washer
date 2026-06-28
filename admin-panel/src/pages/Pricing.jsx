import { useEffect, useState } from "react";
import api from "../api/axios";

export default function Pricing() {
    const [rules, setRules] = useState([]);
    const [states, setStates] = useState([]);
    const [districts, setDistricts] = useState([]);
    const [form, setForm] = useState({
        state_id: "",
        district_id: "",
        ac_type: "split",
        tonnage: "1.5",
        unit_price: "",
    });
    const [loading, setLoading] = useState(true);

    const load = () => {
        setLoading(true);
        Promise.all([
            api.get("/admin/pricing-rules"),
            api.get("/common/states"),
        ])
            .then(([r, s]) => {
                setRules(r.data);
                setStates(s.data);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const loadDistricts = (sid) => {
        if (!sid) return;
        api.get(`/common/districts?state_id=${sid}`).then((r) =>
            setDistricts(r.data),
        );
    };

    const add = async (e) => {
        e.preventDefault();
        await api.post("/admin/pricing-rules", form);
        setForm({
            state_id: "",
            district_id: "",
            ac_type: "split",
            tonnage: "1.5",
            unit_price: "",
        });
        load();
    };

    const del = async (id) => {
        if (!confirm("Delete this pricing rule?")) return;
        await api.delete(`/admin/pricing-rules/${id}`);
        load();
    };

    return (
        <div>
            <div className="card card-pad mb-6">
                <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                    Pricing Rules
                </h2>
                <p className="text-sm text-slate-500 mt-1">
                    Create and manage district-level unit prices.
                </p>
            </div>
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div className="lg:col-span-2 card p-6">
                    <h3 className="font-semibold text-slate-800 mb-4">
                        Existing Rules
                    </h3>
                    {loading ? (
                        <p className="text-slate-400">Loading...</p>
                    ) : rules.length === 0 ? (
                        <p className="text-slate-400">No pricing rules yet</p>
                    ) : (
                        <div className="space-y-2">
                            {rules.map((r) => (
                                <div
                                    key={r.id}
                                    className="flex items-center justify-between p-3 rounded-2xl border border-slate-200 bg-slate-50"
                                >
                                    <div className="text-sm">
                                        <span className="font-medium">
                                            District #{r.district_id}
                                        </span>{" "}
                                        • {r.ac_type} • {r.tonnage} ton
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-bold text-emerald-700">
                                            ₹{r.unit_price}
                                        </span>
                                        <button
                                            onClick={() => del(r.id)}
                                            className="text-rose-700 hover:text-rose-800 text-xs font-semibold"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="card p-6">
                    <h3 className="font-semibold text-slate-800 mb-4">
                        Add New Rule
                    </h3>
                    <form onSubmit={add} className="space-y-4">
                        <div>
                            <label className="block text-xs font-medium text-slate-600 mb-1">
                                State
                            </label>
                            <select
                                value={form.state_id}
                                onChange={(e) => {
                                    setForm({
                                        ...form,
                                        state_id: e.target.value,
                                        district_id: "",
                                    });
                                    loadDistricts(e.target.value);
                                }}
                                required
                                className="input py-2 px-3"
                            >
                                <option value="">Select state</option>
                                {states.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-600 mb-1">
                                District
                            </label>
                            <select
                                value={form.district_id}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        district_id: e.target.value,
                                    })
                                }
                                required
                                className="input py-2 px-3"
                            >
                                <option value="">Select district</option>
                                {districts.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-600 mb-1">
                                AC Type
                            </label>
                            <select
                                value={form.ac_type}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        ac_type: e.target.value,
                                    })
                                }
                                required
                                className="input py-2 px-3"
                            >
                                {["window", "split", "cassette"].map((t) => (
                                    <option key={t} value={t}>
                                        {t}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-600 mb-1">
                                Tonnage
                            </label>
                            <select
                                value={form.tonnage}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        tonnage: e.target.value,
                                    })
                                }
                                required
                                className="input py-2 px-3"
                            >
                                {["1.0", "1.5", "2.0"].map((t) => (
                                    <option key={t} value={t}>
                                        {t} ton
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-600 mb-1">
                                Price (₹)
                            </label>
                            <input
                                type="number"
                                value={form.unit_price}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        unit_price: e.target.value,
                                    })
                                }
                                required
                                placeholder="500"
                                className="input"
                            />
                        </div>
                        <button className="w-full btn-primary">Add Rule</button>
                    </form>
                </div>
            </div>
        </div>
    );
}
