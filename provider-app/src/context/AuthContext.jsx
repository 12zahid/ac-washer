import { createContext, useContext, useState } from "react";
const AuthContext = createContext(null);
export function AuthProvider({ children }) {
    const [token, setToken] = useState(localStorage.getItem("provider_token"));
    const [user, setUser] = useState(
        JSON.parse(localStorage.getItem("provider_user") || "null"),
    );
    const login = (t, u) => {
        localStorage.setItem("provider_token", t);
        localStorage.setItem("provider_user", JSON.stringify(u));
        setToken(t);
        setUser(u);
    };
    const logout = () => {
        localStorage.removeItem("provider_token");
        localStorage.removeItem("provider_user");
        setToken(null);
        setUser(null);
    };
    return (
        <AuthContext.Provider
            value={{ token, user, login, logout, isAuth: !!token }}
        >
            {children}
        </AuthContext.Provider>
    );
}
export const useAuth = () => useContext(AuthContext);
