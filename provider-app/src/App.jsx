import { Routes, Route, Navigate } from "react-router-dom";
import { AuthProvider, useAuth } from "./context/AuthContext";
import Navbar from "./components/Navbar";
import Login from "./pages/Login";
import Dashboard from "./pages/Dashboard";
import OtpVerify from "./pages/OtpVerify";
import Wallet from "./pages/Wallet";
import Requests from "./pages/Requests";
import Setup from "./pages/Setup";

function ProtectedRoute({ children }) {
    const { isAuth } = useAuth();
    return isAuth ? (
        <>
            <Navbar />
            {children}
        </>
    ) : (
        <Navigate to="/login" replace />
    );
}

export default function App() {
    return (
        <AuthProvider>
            <Routes>
                <Route path="/login" element={<Login />} />
                <Route
                    path="/"
                    element={
                        <ProtectedRoute>
                            <Dashboard />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="/requests"
                    element={
                        <ProtectedRoute>
                            <Requests />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="/setup"
                    element={
                        <ProtectedRoute>
                            <Setup />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="/otp/:id"
                    element={
                        <ProtectedRoute>
                            <OtpVerify />
                        </ProtectedRoute>
                    }
                />
                <Route
                    path="/wallet"
                    element={
                        <ProtectedRoute>
                            <Wallet />
                        </ProtectedRoute>
                    }
                />
            </Routes>
        </AuthProvider>
    );
}
