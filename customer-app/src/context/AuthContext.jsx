import { createContext, useContext, useState } from "react";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [token, setToken] = useState(localStorage.getItem("customer_token"));
    const [user, setUser] = useState(
        JSON.parse(localStorage.getItem("customer_user") || "null"),
    );

    const login = (t, u) => {
        localStorage.setItem("customer_token", t);
        localStorage.setItem("customer_user", JSON.stringify(u));
        setToken(t);
        setUser(u);
    };

    const logout = () => {
        localStorage.removeItem("customer_token");
        localStorage.removeItem("customer_user");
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
