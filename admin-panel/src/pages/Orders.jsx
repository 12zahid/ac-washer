import { useEffect, useState } from "react";
import api from "../api/axios";

const statusColors = {
    pending: "bg-amber-50 text-amber-700 ring-1 ring-amber-200",
    accepted: "bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200",
    on_the_way: "bg-cyan-50 text-cyan-700 ring-1 ring-cyan-200",
    arrived: "bg-fuchsia-50 text-fuchsia-700 ring-1 ring-fuchsia-200",
    in_progress: "bg-orange-50 text-orange-700 ring-1 ring-orange-200",
    completed: "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200",
    cancelled: "bg-rose-50 text-rose-700 ring-1 ring-rose-200",
};

const payColors = {
    paid: "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200",
    pending: "bg-amber-50 text-amber-700 ring-1 ring-amber-200",
    pending_collection: "bg-amber-50 text-amber-700 ring-1 ring-amber-200",
    failed: "bg-rose-50 text-rose-700 ring-1 ring-rose-200",
};

export default function Orders() {
    const [orders, setOrders] = useState([]);
    const [meta, setMeta] = useState({});
    const [filters, setFilters] = useState({ status: "", from: "", to: "" });
    const [loading, setLoading] = useState(true);
    const [actingId, setActingId] = useState(null);

    const load = (f = filters) => {
        setLoading(true);
        const query = new URLSearchParams(
            Object.fromEntries(Object.entries(f).filter(([, v]) => v)),
        ).toString();

        api.get(`/admin/orders?${query}`)
            .then((r) => {
                setOrders(r.data.data);
                setMeta(r.data.meta);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const set = (k, v) => {
        const f = { ...filters, [k]: v };
        setFilters(f);
        load(f);
    };

    const collectCod = async (o) => {
        if (
            !confirm(
                `Mark COD collected for Order #${o.id}? This will credit provider wallet.`,
            )
        )
            return;
        setActingId(o.id);
        try {
            await api.patch(`/admin/orders/${o.id}/cod/collect`);
            load();
        } catch (e) {
            alert(e.response?.data?.message || "Failed");
        } finally {
            setActingId(null);
        }
    };

    return (
        <div>
            <div className="card card-pad mb-6">
                <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                    Orders
                </h2>
                <p className="text-sm text-slate-500 mt-1">
                    Filter by status and date.
                </p>
            </div>

            <div className="card overflow-hidden">
                <div className="p-4 border-b border-slate-200 bg-slate-50 flex gap-3 flex-wrap">
                    <select
                        value={filters.status}
                        onChange={(e) => set("status", e.target.value)}
                        className="input w-48 py-2 px-3"
                    >
                        <option value="">All Statuses</option>
                        {[
                            "pending",
                            "accepted",
                            "on_the_way",
                            "arrived",
                            "in_progress",
                            "completed",
                            "cancelled",
                        ].map((s) => (
                            <option key={s} value={s}>
                                {s.replace("_", " ")}
                            </option>
                        ))}
                    </select>
                    <input
                        type="date"
                        value={filters.from}
                        onChange={(e) => set("from", e.target.value)}
                        className="input w-44 py-2 px-3"
                    />
                    <input
                        type="date"
                        value={filters.to}
                        onChange={(e) => set("to", e.target.value)}
                        className="input w-44 py-2 px-3"
                    />
                    <span className="text-sm text-slate-500 self-center">
                        Total: {meta.total || 0}
                    </span>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-slate-50 text-slate-500 uppercase text-xs">
                            <tr>
                                {[
                                    "ID",
                                    "Customer",
                                    "Provider",
                                    "Status",
                                    "Payment",
                                    "Pay Status",
                                    "Total",
                                    "Date",
                                    "Actions",
                                ].map((h) => (
                                    <th
                                        key={h}
                                        className="px-6 py-3 text-left font-medium"
                                    >
                                        {h}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr>
                                    <td
                                        colSpan={9}
                                        className="px-6 py-8 text-center text-slate-400"
                                    >
                                        Loading...
                                    </td>
                                </tr>
                            ) : (
                                orders.map((o) => (
                                    <tr key={o.id} className="hover:bg-slate-50">
                                        <td className="px-6 py-4 text-slate-500">
                                            #{o.id}
                                        </td>
                                        <td className="px-6 py-4 font-medium">
                                            {o.customer?.name || "—"}
                                        </td>
                                        <td className="px-6 py-4">
                                            {o.provider?.name || "—"}
                                        </td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={`px-2 py-1 rounded-full text-xs font-medium ${statusColors[o.status]}`}
                                            >
                                                {o.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 capitalize">
                                            {o.payment_method}
                                        </td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={`px-2 py-1 rounded-full text-xs font-medium ${payColors[o.payment_status] || "bg-gray-100 text-gray-600"}`}
                                            >
                                                {o.payment_status || "—"}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 font-semibold">
                                            ₹{o.total_amount}
                                        </td>
                                        <td className="px-6 py-4 text-slate-500">
                                            {new Date(
                                                o.created_at,
                                            ).toLocaleDateString()}
                                        </td>
                                        <td className="px-6 py-4">
                                            {o.payment_method === "cod" &&
                                            o.payment_status ===
                                                "pending_collection" ? (
                                                <button
                                                    disabled={actingId === o.id}
                                                    onClick={() =>
                                                        collectCod(o)
                                                    }
                                                    className="text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 px-3 py-2 rounded-2xl disabled:opacity-50"
                                                >
                                                    {actingId === o.id
                                                        ? "Processing…"
                                                        : "Mark COD Collected"}
                                                </button>
                                            ) : (
                                                <span className="text-xs text-slate-400">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
}
