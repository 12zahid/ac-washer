import { NavLink, useNavigate } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import api from "../api/axios";

export default function Navbar() {
    const { user, logout } = useAuth();
    const navigate = useNavigate();

    const handleLogout = async () => {
        try {
            await api.post("/auth/logout");
        } catch {
            // ignore
        }

        logout();
        navigate("/login");
    };

    return (
        <nav className="nav-shell">
            <div className="mx-auto w-full max-w-5xl px-4 py-3 flex items-center justify-between">
                <NavLink
                    to="/"
                    className="flex items-center gap-2 font-bold text-slate-900"
                >
                    <span className="text-xl">🔧</span>
                    <span className="tracking-tight">Provider</span>
                </NavLink>
                <div className="flex items-center gap-1">
                    <NavLink
                        to="/"
                        end
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        Jobs
                    </NavLink>
                    <NavLink
                        to="/requests"
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        Requests
                    </NavLink>
                    <NavLink
                        to="/setup"
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        Setup
                    </NavLink>
                    <NavLink
                        to="/wallet"
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        Wallet
                    </NavLink>

                    <div className="w-px h-7 bg-slate-200 mx-2" />

                    <button
                        onClick={handleLogout}
                        className="btn-ghost px-3 py-2 text-red-600 hover:text-red-700 hover:bg-red-50"
                    >
                        Logout
                    </button>
                </div>
            </div>
        </nav>
    );
}
