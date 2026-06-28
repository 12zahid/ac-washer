import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import api from "../api/axios";
import {
    COUNTRIES,
    detectCountryFromE164Like,
    getDefaultCountry,
    getMaxNationalLength,
    isNationalNumberValid,
    normalizePhoneInput,
    toE164,
} from "../utils/phoneCountry";

export default function Login() {
    const [step, setStep] = useState("phone"); // phone | otp
    const [country, setCountry] = useState(getDefaultCountry());
    const [nationalNumber, setNationalNumber] = useState("");
    const [code, setCode] = useState("");
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState("");
    const { login } = useAuth();
    const navigate = useNavigate();

    const sendOtp = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError("");
        try {
            if (!isNationalNumberValid(country, nationalNumber)) {
                setError(
                    `Please enter a valid ${country.name} number (${country.nationalNumberLengths?.join(
                        " or "
                    )} digits).`
                );
                return;
            }

            const phone = toE164(country, nationalNumber);
            await api.post("/auth/otp/send", { phone });
            setStep("otp");
        } catch {
            setError("Failed to send OTP. Check the phone number.");
        } finally {
            setLoading(false);
        }
    };

    const verifyOtp = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError("");
        try {
            const phone = toE164(country, nationalNumber);
            const { data } = await api.post("/auth/otp/verify", {
                phone,
                code,
                role: "admin",
            });
            if (data.user.role !== "admin") {
                setError("Access denied. Admin only.");
                setLoading(false);
                setStep("phone");
                return;
            }
            login(data.token);
            navigate("/");
        } catch {
            setError("Invalid or expired OTP.");
        } finally {
            setLoading(false);
        }
    };

    const handleCountryChange = (iso2) => {
        const next = COUNTRIES.find((c) => c.iso2 === iso2) || getDefaultCountry();
        setCountry(next);
        setNationalNumber((prev) => prev.slice(0, getMaxNationalLength(next)));
    };

    const handlePhoneInputChange = (raw) => {
        const normalized = normalizePhoneInput(raw);
        if (normalized.startsWith("+")) {
            const detected = detectCountryFromE164Like(normalized);
            if (detected) {
                setCountry(detected.country);
                setNationalNumber(
                    detected.nationalNumber.slice(0, getMaxNationalLength(detected.country))
                );
                return;
            }
        }
        setNationalNumber(normalized.slice(0, getMaxNationalLength(country)));
    };

    return (
        <div className="min-h-screen">
            <div className="grid min-h-screen lg:grid-cols-2">
                {/* Left admin brand panel */}
                <div className="hidden lg:flex flex-col justify-between p-10">
                    <div className="flex items-center gap-3">
                        <div className="h-12 w-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-fuchsia-600 text-white flex items-center justify-center text-2xl shadow-sm">
                            ❄️
                        </div>
                        <div>
                            <div className="font-extrabold tracking-tight text-slate-900 text-xl">
                                AC Washer
                            </div>
                            <div className="text-sm text-slate-600">
                                Admin Panel
                            </div>
                        </div>
                    </div>

                    <div className="max-w-lg">
                        <h1 className="text-4xl font-extrabold tracking-tight text-slate-900">
                            Control operations, pricing, and payments.
                        </h1>
                        <p className="mt-3 text-slate-600">
                            A redesigned layout for faster daily admin
                            workflows.
                        </p>

                        <div className="mt-8 grid grid-cols-2 gap-4">
                            {[
                                { t: "Orders", d: "Filter and collect COD" },
                                { t: "Providers", d: "KYC & block controls" },
                                { t: "Pricing", d: "District-level rules" },
                                { t: "Withdrawals", d: "Approve payouts" },
                            ].map((x) => (
                                <div key={x.t} className="card p-4">
                                    <div className="font-bold text-slate-900">
                                        {x.t}
                                    </div>
                                    <div className="text-xs text-slate-600 mt-1">
                                        {x.d}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="text-xs text-slate-500">
                        © {new Date().getFullYear()} AC Washer
                    </div>
                </div>

                {/* Right auth panel */}
                <div className="flex items-center justify-center p-6">
                    <div className="w-full max-w-md">
                        <div className="card p-7">
                            <div className="flex items-center justify-between gap-4 mb-6">
                                <div>
                                    <div className="text-sm font-semibold text-slate-900">
                                        Admin sign in
                                    </div>
                                    <div className="text-xs text-slate-500">
                                        OTP required
                                    </div>
                                </div>
                                <div className="h-10 w-10 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-xl">
                                    🔐
                                </div>
                            </div>

                            {error && (
                                <div className="bg-rose-50 text-rose-700 text-sm p-3 rounded-2xl border border-rose-100 mb-4">
                                    {error}
                                </div>
                            )}

                            {step === "phone" ? (
                                <form onSubmit={sendOtp} className="space-y-4">
                                    <div>
                                        <label className="block text-xs font-semibold text-slate-600 mb-1">
                                            Phone
                                        </label>
                                        <div className="flex gap-2">
                                            <select
                                                value={country.iso2}
                                                onChange={(e) =>
                                                    handleCountryChange(e.target.value)
                                                }
                                                className="input w-40 py-3"
                                            >
                                                {COUNTRIES.map((c) => (
                                                    <option key={c.iso2} value={c.iso2}>
                                                        {c.iso2} +{c.dialCode}
                                                    </option>
                                                ))}
                                            </select>
                                            <input
                                                type="tel"
                                                inputMode="numeric"
                                                value={nationalNumber}
                                                onChange={(e) =>
                                                    handlePhoneInputChange(e.target.value)
                                                }
                                                placeholder={`e.g. ${country.nationalNumberLengths?.[0] || ""} digits`}
                                                required
                                                className="input flex-1"
                                            />
                                        </div>
                                        <div className="mt-2 text-xs text-slate-500">
                                            Sending OTP to{" "}
                                            <span className="font-semibold">
                                                {toE164(country, nationalNumber) || `+${country.dialCode}`}
                                            </span>
                                        </div>
                                    </div>
                                    <button
                                        disabled={loading}
                                        className="w-full btn-primary py-3"
                                    >
                                        {loading ? "Sending..." : "Send OTP"}
                                    </button>
                                </form>
                            ) : (
                                <form
                                    onSubmit={verifyOtp}
                                    className="space-y-4"
                                >
                                    <p className="text-sm text-slate-600">
                                        OTP sent to{" "}
                                        <strong>{toE164(country, nationalNumber)}</strong>
                                    </p>
                                    <div>
                                        <label className="block text-xs font-semibold text-slate-600 mb-1">
                                            OTP
                                        </label>
                                        <input
                                            type="text"
                                            value={code}
                                            onChange={(e) =>
                                                setCode(e.target.value)
                                            }
                                            placeholder="6-digit code"
                                            maxLength={6}
                                            required
                                            className="input text-center text-2xl tracking-widest"
                                        />
                                    </div>
                                    <button
                                        disabled={loading}
                                        className="w-full btn-primary py-3"
                                    >
                                        {loading
                                            ? "Verifying..."
                                            : "Verify & Login"}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setStep("phone")}
                                        className="w-full btn-ghost py-3 text-sm"
                                    >
                                        ← Change number
                                    </button>
                                </form>
                            )}
                        </div>

                        <div className="mt-4 text-xs text-slate-500 text-center">
                            Admin access only.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
