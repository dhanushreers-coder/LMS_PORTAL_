// assets/js/sessions.js — simplified display (login & logout only)
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('viewSessionsBtn');
  const modal = document.getElementById('sessionsModal');
  const closeBtn = document.getElementById('sessionsClose');
  const container = document.getElementById('sessionsContainer');

  if (!btn || !modal || !container) return;

  btn.addEventListener('click', async () => {
    modal.style.display = 'flex';
    container.innerHTML = '<div style="padding:18px;">Loading…</div>';

    try {
      const res = await fetch('../sessions.php');
      if (!res.ok) throw new Error('Fetch failed');
      const json = await res.json();
      const rows = json.data || [];

      if (rows.length === 0) {
        container.innerHTML = '<div style="padding:18px;">No sign-in records found.</div>';
        return;
      }

      container.innerHTML = '';
      rows.forEach(r => {
        const login = new Date(r.login_time);
        const logout = r.logout_time ? new Date(r.logout_time) : null;

        const loginStr = login.toLocaleString();
        const logoutStr = logout
          ? logout.toLocaleString()
          : '<span style="color:#fff;background:#16a34a;padding:3px 8px;border-radius:8px;font-size:12px;">Active</span>';

        const div = document.createElement('div');
        div.style.padding = '10px 0';
        div.style.borderBottom = '1px solid #e5e7eb';
        div.innerHTML = `<strong>Login:</strong> ${loginStr} &nbsp;&nbsp; <strong>Logout:</strong> ${logoutStr}`;
        container.appendChild(div);
      });
    } catch (err) {
      console.error(err);
      container.innerHTML = '<div style="padding:18px;color:red;">Error loading sessions.</div>';
    }
  });

  closeBtn.addEventListener('click', () => modal.style.display = 'none');
  modal.addEventListener('click', (e) => {
    if (e.target === modal) modal.style.display = 'none';
  });
});
