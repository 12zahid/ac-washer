export default function StatCard({ icon, label, value, color = "blue" }) {
    const colors = {
        blue: "bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100",
        green: "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100",
        yellow: "bg-amber-50 text-amber-700 ring-1 ring-amber-100",
        red: "bg-rose-50 text-rose-700 ring-1 ring-rose-100",
        purple: "bg-violet-50 text-violet-700 ring-1 ring-violet-100",
    };
    return (
        <div className="card p-6 flex items-center gap-4">
            <div
                className={`w-12 h-12 rounded-2xl flex items-center justify-center text-2xl ${colors[color]}`}
            >
                {icon}
            </div>
            <div>
                <p className="text-sm text-slate-500">{label}</p>
                <p className="text-2xl font-bold text-slate-900 tracking-tight">
                    {value ?? "—"}
                </p>
            </div>
        </div>
    );
}
