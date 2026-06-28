import { useEffect, useState } from "react";
import api from "../api/axios";

const statusColors = {
    pending: "bg-yellow-100 text-yellow-700",
    accepted: "bg-blue-100 text-blue-700",
    on_the_way: "bg-indigo-100 text-indigo-700",
    arrived: "bg-purple-100 text-purple-700",
    in_progress: "bg-orange-100 text-orange-700",
    completed: "bg-green-100 text-green-700",
    cancelled: "bg-red-100 text-red-700",
};

export default function Requests() {
    const [requests, setRequests] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const load = () => {
        setLoading(true);
        setError("");
        api.get("/provider/order-requests")
            .then((r) => setRequests(r.data.data || []))
            .catch((err) =>
                setError(
                    err.response?.data?.message || "Failed to load requests.",
                ),
            )
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const accept = async (orderId) => {
        try {
            await api.patch(`/provider/orders/${orderId}/status`, {
                status: "accepted",
            });
            load();
        } catch (err) {
            alert(err.response?.data?.message || "Failed to accept order.");
        }
    };

    if (loading)
        return (
            <div className="app-page text-center text-slate-400">
                Loading...
            </div>
        );

    return (
        <div className="app-page">
            <div className="card card-pad mb-6">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                            Job Requests
                        </h2>
                        <p className="text-sm text-slate-500 mt-1">
                            Orders sent to you that you can accept.
                        </p>
                    </div>
                    <button onClick={load} className="btn-ghost">
                        Refresh
                    </button>
                </div>
            </div>

            {error && (
                <div className="bg-red-50 text-red-700 text-sm p-3 rounded-xl border border-red-100 mb-4">
                    {error}
                </div>
            )}

            {requests.length === 0 ? (
                <div className="card card-pad text-center text-slate-500">
                    <div className="text-4xl mb-2">📭</div>
                    <p className="font-medium text-slate-700">
                        No requests right now
                    </p>
                    <p className="text-sm text-slate-500 mt-1">
                        We’ll show new requests here as soon as they arrive.
                    </p>
                    <div className="mt-4">
                        <button onClick={load} className="btn-primary">
                            Refresh
                        </button>
                    </div>
                </div>
            ) : (
                <div className="grid gap-4">
                    {requests.map((req) => {
                        const o = req.order;
                        if (!o) return null;
                        return (
                            <div key={req.id} className="card p-5">
                                <div className="flex items-start justify-between mb-3">
                                    <div>
                                        <p className="font-bold text-slate-900 tracking-tight">
                                            Order #{o.id}
                                        </p>
                                        <p className="text-sm text-slate-600">
                                            {o.customer?.name || "Customer"}
                                        </p>
                                        <p className="text-xs text-slate-400 mt-1">
                                            Sent:{" "}
                                            {req.sent_at
                                                ? new Date(
                                                      req.sent_at,
                                                  ).toLocaleString()
                                                : "—"}
                                        </p>
                                    </div>
                                    <span
                                        className={`px-2 py-1 rounded-full text-xs font-semibold ${statusColors[o.status] || "bg-slate-100 text-slate-700"}`}
                                    >
                                        {o.status?.replace("_", " ")}
                                    </span>
                                </div>

                                <div className="text-sm text-slate-600 mb-4">
                                    {o.items?.map((item, i) => (
                                        <span key={i}>
                                            {item.ac_type} {item.tonnage}t ×{" "}
                                            {item.quantity}{" "}
                                        </span>
                                    ))}
                                    <span className="font-semibold text-slate-900 ml-2">
                                        ₹{o.total_amount}
                                    </span>
                                </div>

                                <div className="flex gap-2">
                                    <button
                                        onClick={() => accept(o.id)}
                                        className="flex-1 btn-primary"
                                    >
                                        Accept
                                    </button>
                                    <button
                                        onClick={load}
                                        className="btn-ghost px-4"
                                    >
                                        Refresh
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
