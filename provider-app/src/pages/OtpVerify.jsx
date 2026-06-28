import { useState } from "react";
import { useParams, useNavigate } from "react-router-dom";
import api from "../api/axios";

export default function OtpVerify() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [code, setCode] = useState("");
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState("");

    const verify = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError("");
        try {
            await api.post(`/provider/orders/${id}/arrival-otp/verify`, {
                code,
            });
            navigate("/");
        } catch (err) {
            const status = err.response?.status;
            if (status === 401) {
                setError("Invalid OTP code. Please try again.");
            } else if (status === 410) {
                setError("OTP expired. Go back and re-trigger arrived status.");
            } else {
                setError("Something went wrong.");
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen flex items-center justify-center p-4 bg-[radial-gradient(1200px_circle_at_20%_10%,rgba(249,115,22,0.18),transparent_55%),radial-gradient(900px_circle_at_90%_30%,rgba(147,51,234,0.14),transparent_50%)]">
            <div className="card w-full max-w-sm overflow-hidden">
                <div className="p-8">
                    <div className="text-center mb-6">
                        <div className="text-5xl mb-3">🔐</div>
                        <h2 className="text-2xl font-bold text-slate-900 tracking-tight">
                            Enter OTP
                        </h2>
                        <p className="text-slate-500 text-sm mt-1">
                            Ask the customer for the 6-digit OTP
                        </p>
                        <p className="text-slate-400 text-xs mt-1">
                            Order #{id}
                        </p>
                    </div>
                    {error && (
                        <div className="bg-red-50 text-red-700 text-sm p-3 rounded-xl border border-red-100 mb-4">
                            {error}
                        </div>
                    )}
                    <form onSubmit={verify} className="space-y-4">
                        <input
                            type="text"
                            value={code}
                            onChange={(e) => setCode(e.target.value)}
                            placeholder="6-digit OTP"
                            maxLength={6}
                            required
                            className="input py-4 text-center text-3xl tracking-widest"
                        />
                        <button
                            disabled={loading}
                            className="w-full btn-primary py-3"
                        >
                            {loading ? "Verifying..." : "Start Work"}
                        </button>
                        <button
                            type="button"
                            onClick={() => navigate("/")}
                            className="w-full btn-ghost py-3 text-sm"
                        >
                            ← Back
                        </button>
                    </form>
                </div>
            </div>
        </div>
    );
}
