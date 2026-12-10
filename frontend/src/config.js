// Base URL of the Laravel backend. Override it in frontend/.env.local
// (see .env.example), e.g. VITE_BACKEND_URL=http://127.0.0.1:8000
export const backendUrl = (import.meta.env.VITE_BACKEND_URL ?? 'http://127.0.0.1:8000').replace(/\/+$/, '')

export const apiUrl = `${backendUrl}/api/`
