import { useEffect, useState } from "react";

const API_BASE_URL = "/api";

function App() {
  const [analytics, setAnalytics] = useState(null);
  const [logs, setLogs] = useState([]);
  const [status, setStatus] = useState("Chargement...");
  const [user, setUser] = useState(null);
  const [form, setForm] = useState({ email: "", password: "" });
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const [csrfToken, setCsrfToken] = useState("");

  const fetchJson = async (url, options = {}) => {
    const headers = {
      "Content-Type": "application/json",
      ...(csrfToken ? { "X-CSRF-Token": csrfToken } : {}),
      ...(options.headers || {}),
    };

    const response = await fetch(url, {
      credentials: "include",
      headers,
      ...options,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(data.error || "Requête échouée");
    }

    return data;
  };

  const refreshDashboard = async () => {
    try {
      const [analyticsData, logsData] = await Promise.all([
        fetchJson(`${API_BASE_URL}/analytics`),
        fetchJson(`${API_BASE_URL}/logs`),
      ]);
      setAnalytics(analyticsData);
      setLogs(logsData);
    } catch (error) {
      setStatus(error.message || "Erreur de connexion");
    }
  };

  useEffect(() => {
    const loadSession = async () => {
      try {
        const csrfData = await fetchJson(`${API_BASE_URL}/csrf-token`);
        setCsrfToken(csrfData.csrfToken);
        const me = await fetchJson(`${API_BASE_URL}/me`);
        setUser(me.user);
        setStatus("Session active");
        await refreshDashboard();
      } catch {
        setUser(null);
        setStatus("Connexion requise");
      }
    };

    loadSession();
  }, []);

  const handleLogin = async (event) => {
    event.preventDefault();
    setLoading(true);
    setError("");

    try {
      const data = await fetchJson(`${API_BASE_URL}/login`, {
        method: "POST",
        body: JSON.stringify({ ...form, csrfToken }),
      });
      setUser(data.user);
      setStatus("Connexion OK");
      setForm({ email: "", password: "" });
      await refreshDashboard();
    } catch (err) {
      setError(err.message || "Erreur de connexion");
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async () => {
    try {
      await fetchJson(`${API_BASE_URL}/logout`, { method: "POST", body: JSON.stringify({ csrfToken }) });
      setUser(null);
      setStatus("Déconnecté");
    } catch {
      setStatus("Échec de déconnexion");
    }
  };

  return (
    <div className="app-shell">
      <header className="hero">
        <div>
          <p className="eyebrow">Système Domotique Analytique</p>
          <h1>Tableau de bord Domo Aldi</h1>
          <p className="subtitle">
            Surveillance des dispositifs, température et journaux d’activité.
          </p>
        </div>
        <div className="status-badge">{status}</div>
      </header>

      <main className="grid">
        <section className="card auth-card">
          <h2>{user ? `Connecté : ${user.email}` : "Connexion sécurisée"}</h2>
          {!user ? (
            <form onSubmit={handleLogin} className="auth-form">
              <input
                type="email"
                placeholder="Email"
                value={form.email}
                onChange={(event) => setForm({ ...form, email: event.target.value })}
                required
              />
              <input
                type="password"
                placeholder="Mot de passe"
                value={form.password}
                onChange={(event) => setForm({ ...form, password: event.target.value })}
                required
              />
              <button type="submit" disabled={loading}>
                {loading ? "Connexion..." : "Se connecter"}
              </button>
              {error ? <p className="error-text">{error}</p> : null}
            </form>
          ) : (
            <button type="button" onClick={handleLogout} className="secondary-btn">
              Se déconnecter
            </button>
          )}
        </section>

        <section className="card">
          <h2>Résumé</h2>
          <div className="stats">
            <div>
              <span className="metric-label">Logs total</span>
              <strong>{analytics?.totalLogs ?? 0}</strong>
            </div>
            <div>
              <span className="metric-label">Température moyenne</span>
              <strong>{analytics?.averageTemperature ?? 0} °C</strong>
            </div>
            <div>
              <span className="metric-label">Dernier dispositif</span>
              <strong>{analytics?.latestLog?.deviceId ?? "Aucun"}</strong>
            </div>
          </div>
        </section>
      </main>

      <section className="card log-section">
        <h2>Historique des logs</h2>
        <div className="log-list">
          {logs.length > 0 ? (
            logs.map((log) => (
              <article key={log.id} className="log-item">
                <div>
                  <strong>{log.deviceId}</strong>
                  <p>{log.status}</p>
                </div>
                <div className="log-meta">
                  <span>{log.temperature} °C</span>
                  <small>{log.timestamp}</small>
                </div>
              </article>
            ))
          ) : (
            <p>Aucune donnée enregistrée.</p>
          )}
        </div>
      </section>
    </div>
  );
}

export default App;
