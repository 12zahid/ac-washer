import { useEffect, useState } from "react";
import api from "../api/axios";

const kycColors = {
    verified: "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200",
    pending: "bg-amber-50 text-amber-700 ring-1 ring-amber-200",
    rejected: "bg-rose-50 text-rose-700 ring-1 ring-rose-200",
    unverified: "bg-slate-100 text-slate-700 ring-1 ring-slate-200",
};

export default function Providers() {
    const [providers, setProviders] = useState([]);
    const [search, setSearch] = useState("");
    const [loading, setLoading] = useState(true);

    const load = (s = "") => {
        setLoading(true);
        api.get(`/admin/providers?search=${s}`)
            .then((r) => setProviders(r.data.data))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const toggleBlock = async (p) => {
        await api.patch(`/admin/providers/${p.id}/block`, {
            is_blocked: !p.is_blocked,
        });
        load(search);
    };

    const updateKyc = async (p, status) => {
        const reason =
            status === "rejected" ? prompt("Rejection reason:") : undefined;
        await api.patch(`/admin/providers/${p.id}/kyc`, { status, reason });
        load(search);
    };

    return (
        <div>
            <div className="card card-pad mb-6">
                <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                    Providers
                </h2>
                <p className="text-sm text-slate-500 mt-1">
                    Manage provider accounts and KYC approvals.
                </p>
            </div>

            <div className="card overflow-hidden">
                <div className="p-4 border-b border-slate-200 bg-slate-50">
                    <input
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            load(e.target.value);
                        }}
                        placeholder="Search by name or phone..."
                        className="input max-w-sm"
                    />
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-slate-50 text-slate-500 uppercase text-xs">
                            <tr>
                                {[
                                    "ID",
                                    "Name",
                                    "Phone",
                                    "KYC",
                                    "Status",
                                    "Rating",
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
                                        colSpan={7}
                                        className="px-6 py-8 text-center text-slate-400"
                                    >
                                        Loading...
                                    </td>
                                </tr>
                            ) : (
                                providers.map((p) => (
                                    <tr key={p.id} className="hover:bg-slate-50">
                                        <td className="px-6 py-4 text-slate-500">
                                            #{p.id}
                                        </td>
                                        <td className="px-6 py-4 font-medium">
                                            {p.name}
                                        </td>
                                        <td className="px-6 py-4">{p.phone}</td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={`px-2 py-1 rounded-full text-xs font-medium ${kycColors[p.provider_profile?.kyc_status] || "bg-gray-100 text-gray-600"}`}
                                            >
                                                {p.provider_profile
                                                    ?.kyc_status || "N/A"}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={`px-2 py-1 rounded-full text-xs font-medium ${p.is_blocked ? "bg-rose-50 text-rose-700 ring-1 ring-rose-200" : "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200"}`}
                                            >
                                                {p.is_blocked
                                                    ? "Blocked"
                                                    : "Active"}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            ⭐{" "}
                                            {p.provider_profile
                                                ?.average_rating || "0.00"}
                                        </td>
                                        <td className="px-6 py-4 flex gap-2 flex-wrap">
                                            {p.provider_profile?.kyc_status ===
                                                "pending" && (
                                                <>
                                                    <button
                                                        onClick={() =>
                                                            updateKyc(
                                                                p,
                                                                "verified",
                                                            )
                                                        }
                                                        className="text-xs font-semibold bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-2xl hover:bg-emerald-100 ring-1 ring-emerald-200"
                                                    >
                                                        Approve KYC
                                                    </button>
                                                    <button
                                                        onClick={() =>
                                                            updateKyc(
                                                                p,
                                                                "rejected",
                                                            )
                                                        }
                                                        className="text-xs font-semibold bg-rose-50 text-rose-700 px-3 py-1.5 rounded-2xl hover:bg-rose-100 ring-1 ring-rose-200"
                                                    >
                                                        Reject KYC
                                                    </button>
                                                </>
                                            )}
                                            <button
                                                onClick={() => toggleBlock(p)}
                                                className={`text-xs font-semibold px-3 py-1.5 rounded-2xl ${p.is_blocked ? "bg-emerald-50 text-emerald-700 hover:bg-emerald-100 ring-1 ring-emerald-200" : "bg-rose-50 text-rose-700 hover:bg-rose-100 ring-1 ring-rose-200"}`}
                                            >
                                                {p.is_blocked
                                                    ? "Unblock"
                                                    : "Block"}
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
