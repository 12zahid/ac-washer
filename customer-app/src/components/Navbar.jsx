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
            <div className="app-container py-3 flex items-center justify-between">
                <NavLink
                    to="/"
                    className="flex items-center gap-2 font-bold text-slate-900 text-lg"
                >
                    <span className="text-2xl">❄️</span>
                    <span className="tracking-tight">AC Washer</span>
                </NavLink>
                <div className="flex items-center gap-1">
                    <NavLink
                        to="/"
                        end
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        Home
                    </NavLink>
                    <NavLink
                        to="/orders"
                        className={({ isActive }) =>
                            `${isActive ? "nav-link nav-link-active" : "nav-link"} px-3 py-2 rounded-lg`
                        }
                    >
                        My Orders
                    </NavLink>

                    <div className="w-px h-7 bg-slate-200 mx-2" />

                    <div className="flex items-center gap-2">
                        <span className="text-sm text-slate-600 max-w-48 truncate">
                            {user?.name}
                        </span>
                        <button
                            onClick={handleLogout}
                            className="btn-ghost px-3 py-2 text-red-600 hover:text-red-700 hover:bg-red-50"
                        >
                            Logout
                        </button>
                    </div>
                </div>
            </div>
        </nav>
    );
}
