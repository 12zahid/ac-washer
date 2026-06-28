import { useEffect, useState } from "react";
import api from "../api/axios";

export default function Customers() {
    const [customers, setCustomers] = useState([]);
    const [search, setSearch] = useState("");
    const [loading, setLoading] = useState(true);

    const load = (s = "") => {
        setLoading(true);
        api.get(`/admin/customers?search=${s}`)
            .then((r) => setCustomers(r.data.data))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const toggleBlock = async (user) => {
        await api.patch(`/admin/customers/${user.id}/block`, {
            is_blocked: !user.is_blocked,
        });
        load(search);
    };

    return (
        <div>
            <div className="card card-pad mb-6 flex items-start justify-between gap-4">
                <div>
                    <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                        Customers
                    </h2>
                    <p className="text-sm text-slate-500 mt-1">
                        Search and manage customer accounts.
                    </p>
                </div>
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
                                    "Status",
                                    "Joined",
                                    "Action",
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
                            ) : customers.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-6 py-8 text-center text-slate-400"
                                    >
                                        No customers found
                                    </td>
                                </tr>
                            ) : (
                                customers.map((c) => (
                                    <tr key={c.id} className="hover:bg-slate-50">
                                        <td className="px-6 py-4 text-slate-500">
                                            #{c.id}
                                        </td>
                                        <td className="px-6 py-4 font-medium">
                                            {c.name}
                                        </td>
                                        <td className="px-6 py-4">{c.phone}</td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={`px-2 py-1 rounded-full text-xs font-medium ${c.is_blocked ? "bg-rose-50 text-rose-700 ring-1 ring-rose-200" : "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200"}`}
                                            >
                                                {c.is_blocked
                                                    ? "Blocked"
                                                    : "Active"}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-slate-500">
                                            {new Date(
                                                c.created_at,
                                            ).toLocaleDateString()}
                                        </td>
                                        <td className="px-6 py-4">
                                            <button
                                                onClick={() => toggleBlock(c)}
                                                className={`text-xs font-semibold px-3 py-1.5 rounded-2xl transition ${c.is_blocked ? "bg-emerald-50 text-emerald-700 hover:bg-emerald-100 ring-1 ring-emerald-200" : "bg-rose-50 text-rose-700 hover:bg-rose-100 ring-1 ring-rose-200"}`}
                                            >
                                                {c.is_blocked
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
