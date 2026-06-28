import { useEffect, useState } from "react";
import api from "../api/axios";

export default function Withdrawals() {
    const [withdrawals, setWithdrawals] = useState([]);
    const [loading, setLoading] = useState(true);

    const load = () => {
        setLoading(true);
        api.get("/admin/withdrawals?status=pending")
            .then((r) => setWithdrawals(r.data.data))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const process = async (w, action) => {
        const note =
            action === "reject"
                ? prompt("Rejection note (optional):")
                : undefined;
        await api.patch(`/admin/withdrawals/${w.id}`, { action, note });
        load();
    };

    return (
        <div>
            <div className="card card-pad mb-6">
                <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                    Pending Withdrawals
                </h2>
                <p className="text-sm text-slate-500 mt-1">
                    Approve or reject provider withdrawal requests.
                </p>
            </div>

            <div className="card overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-slate-50 text-slate-500 uppercase text-xs">
                            <tr>
                                {[
                                    "ID",
                                    "Provider",
                                    "Amount",
                                    "Bank Details",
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
                                        colSpan={6}
                                        className="px-6 py-8 text-center text-slate-400"
                                    >
                                        Loading...
                                    </td>
                                </tr>
                            ) : withdrawals.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-6 py-8 text-center text-slate-400"
                                    >
                                        No pending withdrawals
                                    </td>
                                </tr>
                            ) : (
                                withdrawals.map((w) => (
                                    <tr key={w.id} className="hover:bg-slate-50">
                                        <td className="px-6 py-4 text-slate-500">
                                            #{w.id}
                                        </td>
                                        <td className="px-6 py-4 font-medium">
                                            Provider #{w.provider_id}
                                        </td>
                                        <td className="px-6 py-4 font-bold text-emerald-700">
                                            ₹{w.amount}
                                        </td>
                                        <td className="px-6 py-4 text-xs">
                                            <div>{w.bank_account_name}</div>
                                            <div className="text-slate-500">
                                                {w.bank_account_number} •{" "}
                                                {w.bank_ifsc}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 text-slate-500">
                                            {new Date(
                                                w.created_at,
                                            ).toLocaleDateString()}
                                        </td>
                                        <td className="px-6 py-4 flex gap-2">
                                            <button
                                                onClick={() =>
                                                    process(w, "approve")
                                                }
                                                className="text-xs font-semibold bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-2xl hover:bg-emerald-100 ring-1 ring-emerald-200"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                onClick={() =>
                                                    process(w, "reject")
                                                }
                                                className="text-xs font-semibold bg-rose-50 text-rose-700 px-3 py-1.5 rounded-2xl hover:bg-rose-100 ring-1 ring-rose-200"
                                            >
                                                Reject
                                            </button>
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
