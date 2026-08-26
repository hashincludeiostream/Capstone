<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NexaFlow — Customer Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0b0d11;
    --surface: #13161d;
    --surface2: #1a1e27;
    --border: rgba(255,255,255,0.07);
    --accent: #00e5a0;
    --accent2: #6c63ff;
    --accent3: #ff5e7e;
    --text: #e8eaf0;
    --muted: #6b7280;
    --card-glow: rgba(0,229,160,0.06);
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    display: flex;
    overflow-x: hidden;
  }

  /* Sidebar */
  .sidebar {
    width: 240px;
    min-height: 100vh;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    padding: 28px 0;
    flex-shrink: 0;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 100;
  }

  .logo {
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 1.4rem;
    color: var(--accent);
    padding: 0 24px 32px;
    letter-spacing: -0.5px;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .logo-dot {
    width: 10px; height: 10px;
    background: var(--accent);
    border-radius: 50%;
    box-shadow: 0 0 12px var(--accent);
    animation: pulse 2s infinite;
  }
  @keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50% { opacity:0.5; transform:scale(0.8); }
  }

  .nav-section {
    padding: 0 12px;
    flex: 1;
  }
  .nav-label {
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--muted);
    padding: 16px 12px 8px;
  }
  .nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    cursor: pointer;
    color: var(--muted);
    font-size: 0.88rem;
    font-weight: 500;
    transition: all 0.2s;
    position: relative;
  }
  .nav-item:hover { background: var(--surface2); color: var(--text); }
  .nav-item.active {
    background: rgba(0,229,160,0.1);
    color: var(--accent);
  }
  .nav-item.active .nav-icon { color: var(--accent); }
  .nav-icon { font-size: 1rem; width: 20px; text-align: center; }
  .nav-badge {
    margin-left: auto;
    background: var(--accent3);
    color: white;
    font-size: 0.65rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
  }

  .sidebar-user {
    padding: 20px 16px 0;
    border-top: 1px solid var(--border);
    margin-top: auto;
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .user-avatar {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent2), var(--accent));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 0.85rem;
    color: white;
    flex-shrink: 0;
  }
  .user-info { overflow: hidden; }
  .user-name { font-size: 0.85rem; font-weight: 600; color: var(--text); white-space: nowrap; }
  .user-role { font-size: 0.72rem; color: var(--muted); }

  /* Main */
  .main {
    margin-left: 240px;
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
  }

  .topbar {
    padding: 20px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--border);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 50;
    backdrop-filter: blur(10px);
  }
  .page-title {
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 1.3rem;
    letter-spacing: -0.3px;
  }
  .breadcrumb {
    font-size: 0.78rem;
    color: var(--muted);
    margin-top: 2px;
  }
  .breadcrumb span { color: var(--accent); }

  .topbar-actions {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .search-bar {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 8px 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    color: var(--muted);
    cursor: pointer;
    transition: border-color 0.2s;
    width: 200px;
  }
  .search-bar:hover { border-color: rgba(0,229,160,0.3); }
  .icon-btn {
    width: 38px; height: 38px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    font-size: 1rem;
    color: var(--muted);
    transition: all 0.2s;
    position: relative;
  }
  .icon-btn:hover { border-color: var(--accent); color: var(--accent); }
  .notif-dot {
    position: absolute;
    top: 7px; right: 7px;
    width: 7px; height: 7px;
    background: var(--accent3);
    border-radius: 50%;
    border: 2px solid var(--bg);
  }

  /* Content */
  .content { padding: 32px; flex: 1; }

  /* Welcome Banner */
  .welcome-banner {
    background: linear-gradient(135deg, #13161d 0%, #1a1e27 50%, rgba(0,229,160,0.05) 100%);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 28px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
    overflow: hidden;
    position: relative;
  }
  .welcome-banner::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 200px; height: 200px;
    background: radial-gradient(circle, rgba(0,229,160,0.12) 0%, transparent 70%);
    pointer-events: none;
  }
  .welcome-text h2 {
    font-family: 'Syne', sans-serif;
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 6px;
  }
  .welcome-text h2 em { font-style: normal; color: var(--accent); }
  .welcome-text p { color: var(--muted); font-size: 0.88rem; }
  .welcome-cta {
    display: flex;
    gap: 10px;
  }
  .btn-primary {
    background: var(--accent);
    color: #0b0d11;
    border: none;
    border-radius: 10px;
    padding: 10px 20px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
  }
  .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,229,160,0.3); }
  .btn-ghost {
    background: transparent;
    color: var(--text);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 10px 20px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
  }
  .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }

  /* Stats Grid */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
  }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px 22px;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s, border-color 0.2s;
    cursor: default;
  }
  .stat-card:hover { transform: translateY(-2px); border-color: rgba(0,229,160,0.2); }
  .stat-card::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 2px;
    border-radius: 0 0 14px 14px;
  }
  .stat-card.green::after { background: var(--accent); }
  .stat-card.purple::after { background: var(--accent2); }
  .stat-card.red::after { background: var(--accent3); }
  .stat-card.orange::after { background: #ff9500; }
  .stat-label { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 10px; }
  .stat-value {
    font-family: 'Syne', sans-serif;
    font-size: 1.9rem;
    font-weight: 800;
    letter-spacing: -1px;
    line-height: 1;
    margin-bottom: 8px;
  }
  .stat-change {
    font-size: 0.76rem;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .stat-change.up { color: var(--accent); }
  .stat-change.down { color: var(--accent3); }
  .stat-icon {
    position: absolute;
    top: 16px; right: 16px;
    font-size: 1.4rem;
    opacity: 0.3;
  }

  /* Bottom grid */
  .bottom-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 360px;
    gap: 20px;
  }

  /* Chart Card */
  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px;
    overflow: hidden;
  }
  .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
  }
  .card-title {
    font-family: 'Syne', sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
  }
  .card-subtitle { font-size: 0.75rem; color: var(--muted); margin-top: 2px; }
  .card-menu {
    font-size: 0.75rem;
    color: var(--muted);
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 4px 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 4px;
  }

  /* Bar Chart */
  .bar-chart {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    height: 120px;
    padding-bottom: 8px;
  }
  .bar-group { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 4px; }
  .bar-wrap { flex: 1; display: flex; align-items: flex-end; gap: 3px; width: 100%; }
  .bar {
    flex: 1;
    border-radius: 4px 4px 0 0;
    transition: opacity 0.2s;
    min-height: 4px;
  }
  .bar:hover { opacity: 0.8; }
  .bar.a { background: var(--accent); }
  .bar.b { background: var(--accent2); opacity: 0.5; }
  .bar-label { font-size: 0.65rem; color: var(--muted); }
  .chart-legend {
    display: flex;
    gap: 16px;
    margin-top: 12px;
  }
  .legend-item { display: flex; align-items: center; gap: 6px; font-size: 0.75rem; color: var(--muted); }
  .legend-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

  /* Orders Table */
  .orders-table { width: 100%; border-collapse: collapse; }
  .orders-table th {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--muted);
    text-align: left;
    padding: 0 0 12px;
    border-bottom: 1px solid var(--border);
  }
  .orders-table td {
    padding: 12px 0;
    font-size: 0.82rem;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
  }
  .orders-table tr:last-child td { border-bottom: none; }
  .status-badge {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
  }
  .status-badge.paid { background: rgba(0,229,160,0.12); color: var(--accent); }
  .status-badge.pending { background: rgba(255,149,0,0.12); color: #ff9500; }
  .status-badge.failed { background: rgba(255,94,126,0.12); color: var(--accent3); }
  .order-id { color: var(--muted); font-size: 0.75rem; }
  .customer-row { display: flex; align-items: center; gap: 8px; }
  .mini-avatar {
    width: 26px; height: 26px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.65rem;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
  }

  /* Activity Feed */
  .activity-list { display: flex; flex-direction: column; gap: 0; }
  .activity-item {
    display: flex;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
    position: relative;
  }
  .activity-item:last-child { border-bottom: none; }
  .activity-dot {
    width: 32px; height: 32px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.85rem;
    flex-shrink: 0;
    margin-top: 2px;
  }
  .activity-dot.green { background: rgba(0,229,160,0.12); }
  .activity-dot.purple { background: rgba(108,99,255,0.12); }
  .activity-dot.red { background: rgba(255,94,126,0.12); }
  .activity-dot.orange { background: rgba(255,149,0,0.12); }
  .activity-body { flex: 1; }
  .activity-text { font-size: 0.82rem; color: var(--text); line-height: 1.4; }
  .activity-text strong { font-weight: 600; }
  .activity-time { font-size: 0.7rem; color: var(--muted); margin-top: 3px; }

  /* Sparkline (SVG) */
  .sparkline { margin-top: 6px; }

  /* Responsive tweaks */
  @media (max-width: 1200px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .bottom-grid { grid-template-columns: 1fr 1fr; }
    .bottom-grid .card:last-child { grid-column: 1 / -1; }
  }

  /* Scroll animation */
  .animate-in {
    opacity: 0;
    transform: translateY(16px);
    animation: fadeUp 0.5s forwards;
  }
  @keyframes fadeUp {
    to { opacity: 1; transform: translateY(0); }
  }
  .delay-1 { animation-delay: 0.05s; }
  .delay-2 { animation-delay: 0.1s; }
  .delay-3 { animation-delay: 0.15s; }
  .delay-4 { animation-delay: 0.2s; }
  .delay-5 { animation-delay: 0.25s; }
  .delay-6 { animation-delay: 0.3s; }
</style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="logo"><div class="logo-dot"></div> NexaFlow</div>
  <nav class="nav-section">
    <div class="nav-label">Main</div>
    <div class="nav-item active"><span class="nav-icon">⬡</span> Overview</div>
    <div class="nav-item"><span class="nav-icon">📦</span> Orders <span class="nav-badge">12</span></div>
    <div class="nav-item"><span class="nav-icon">👥</span> Customers</div>
    <div class="nav-item"><span class="nav-icon">💳</span> Payments</div>
    <div class="nav-label">Insights</div>
    <div class="nav-item"><span class="nav-icon">📊</span> Analytics</div>
    <div class="nav-item"><span class="nav-icon">📈</span> Reports</div>
    <div class="nav-item"><span class="nav-icon">🔔</span> Alerts <span class="nav-badge">3</span></div>
    <div class="nav-label">System</div>
    <div class="nav-item"><span class="nav-icon">⚙️</span> Settings</div>
    <div class="nav-item"><span class="nav-icon">🛟</span> Support</div>
  </nav>
  <div class="sidebar-user">
    <div class="user-avatar">JR</div>
    <div class="user-info">
      <div class="user-name">Jake Rivera</div>
      <div class="user-role">Admin · Pro Plan</div>
    </div>
  </div>
</aside>

<!-- Main Content -->
<main class="main">
  <header class="topbar">
    <div>
      <div class="page-title">Dashboard</div>
      <div class="breadcrumb">Home / <span>Overview</span></div>
    </div>
    <div class="topbar-actions">
      <div class="search-bar">🔍 Search anything...</div>
      <div class="icon-btn">🌙</div>
      <div class="icon-btn">🔔<div class="notif-dot"></div></div>
      <div class="icon-btn">⚙️</div>
    </div>
  </header>

  <div class="content">

    <!-- Welcome Banner -->
    <div class="welcome-banner animate-in">
      <div class="welcome-text">
        <h2>Good morning, <em>Jake</em> 👋</h2>
        <p>Here's what's happening with your store today — Sunday, March 22, 2026</p>
      </div>
      <div class="welcome-cta">
        <button class="btn-ghost">View Reports</button>
        <button class="btn-primary">+ New Order</button>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card green animate-in delay-1">
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">$84,291</div>
        <div class="stat-change up">▲ 12.4% vs last month</div>
        <div class="stat-icon">💰</div>
      </div>
      <div class="stat-card purple animate-in delay-2">
        <div class="stat-label">Active Customers</div>
        <div class="stat-value">3,874</div>
        <div class="stat-change up">▲ 8.1% vs last month</div>
        <div class="stat-icon">👥</div>
      </div>
      <div class="stat-card orange animate-in delay-3">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value">1,492</div>
        <div class="stat-change up">▲ 5.3% vs last month</div>
        <div class="stat-icon">📦</div>
      </div>
      <div class="stat-card red animate-in delay-4">
        <div class="stat-label">Churn Rate</div>
        <div class="stat-value">2.1%</div>
        <div class="stat-change down">▼ 0.4% vs last month</div>
        <div class="stat-icon">📉</div>
      </div>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">

      <!-- Revenue Chart -->
      <div class="card animate-in delay-2">
        <div class="card-header">
          <div>
            <div class="card-title">Revenue Overview</div>
            <div class="card-subtitle">Monthly comparison · 2026</div>
          </div>
          <div class="card-menu">This Year ▾</div>
        </div>
        <div class="bar-chart" id="barChart"></div>
        <div class="chart-legend">
          <div class="legend-item"><div class="legend-dot" style="background:var(--accent)"></div> 2026</div>
          <div class="legend-item"><div class="legend-dot" style="background:var(--accent2);opacity:0.5"></div> 2025</div>
        </div>
      </div>

      <!-- Recent Orders -->
      <div class="card animate-in delay-3">
        <div class="card-header">
          <div>
            <div class="card-title">Recent Orders</div>
            <div class="card-subtitle">Last 24 hours</div>
          </div>
          <div class="card-menu">See All →</div>
        </div>
        <table class="orders-table">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="ordersBody"></tbody>
        </table>
      </div>

      <!-- Activity Feed -->
      <div class="card animate-in delay-4">
        <div class="card-header">
          <div>
            <div class="card-title">Activity Feed</div>
            <div class="card-subtitle">Real-time updates</div>
          </div>
          <div class="card-menu">Filter ▾</div>
        </div>
        <div class="activity-list" id="activityList"></div>
      </div>

    </div>
  </div>
</main>

<script>
  // Bar Chart
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const data2026 = [62,71,58,84,79,92,68,76,83,91,75,84];
  const data2025 = [50,55,62,70,65,75,60,70,72,80,68,74];
  const max = Math.max(...data2026, ...data2025);
  const chart = document.getElementById('barChart');
  months.forEach((m, i) => {
    const g = document.createElement('div');
    g.className = 'bar-group';
    const wrap = document.createElement('div');
    wrap.className = 'bar-wrap';
    const b1 = document.createElement('div');
    b1.className = 'bar a';
    b1.style.height = (data2026[i]/max*100) + '%';
    b1.title = `2026: $${data2026[i]}k`;
    const b2 = document.createElement('div');
    b2.className = 'bar b';
    b2.style.height = (data2025[i]/max*100) + '%';
    b2.title = `2025: $${data2025[i]}k`;
    wrap.append(b1, b2);
    const lbl = document.createElement('div');
    lbl.className = 'bar-label';
    lbl.textContent = m;
    g.append(wrap, lbl);
    chart.append(g);
  });

  // Orders
  const colors = ['#00e5a0','#6c63ff','#ff5e7e','#ff9500','#00b8d4'];
  const orders = [
    { name: 'Ana Cruz', id: '#8821', amount: '$249.00', status: 'paid' },
    { name: 'Mark Li', id: '#8820', amount: '$89.50', status: 'pending' },
    { name: 'Sara Kim', id: '#8819', amount: '$410.00', status: 'paid' },
    { name: 'John Doe', id: '#8818', amount: '$55.00', status: 'failed' },
    { name: 'Priya M.', id: '#8817', amount: '$320.00', status: 'paid' },
  ];
  const tbody = document.getElementById('ordersBody');
  orders.forEach((o, i) => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <div class="customer-row">
          <div class="mini-avatar" style="background:${colors[i % colors.length]}">${o.name.charAt(0)}</div>
          <div>
            <div>${o.name}</div>
            <div class="order-id">${o.id}</div>
          </div>
        </div>
      </td>
      <td style="font-weight:600">${o.amount}</td>
      <td><span class="status-badge ${o.status}">${o.status.charAt(0).toUpperCase()+o.status.slice(1)}</span></td>
    `;
    tbody.append(tr);
  });

  // Activity
  const activities = [
    { icon: '💰', color: 'green', text: '<strong>New payment</strong> received from Ana Cruz — $249.00', time: '2 min ago' },
    { icon: '👤', color: 'purple', text: '<strong>New customer</strong> signed up — Diego Mendes', time: '14 min ago' },
    { icon: '⚠️', color: 'red', text: '<strong>Order #8818</strong> payment failed. Follow-up required.', time: '31 min ago' },
    { icon: '📦', color: 'orange', text: '<strong>Shipment dispatched</strong> for Order #8815', time: '1 hr ago' },
    { icon: '💬', color: 'purple', text: '<strong>New support ticket</strong> opened by Sara Kim', time: '2 hrs ago' },
    { icon: '✅', color: 'green', text: '<strong>Monthly report</strong> ready to download', time: '3 hrs ago' },
  ];
  const feed = document.getElementById('activityList');
  activities.forEach(a => {
    const item = document.createElement('div');
    item.className = 'activity-item';
    item.innerHTML = `
      <div class="activity-dot ${a.color}">${a.icon}</div>
      <div class="activity-body">
        <div class="activity-text">${a.text}</div>
        <div class="activity-time">${a.time}</div>
      </div>
    `;
    feed.append(item);
  });

  // Nav interaction
  document.querySelectorAll('.nav-item').forEach(item => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
      item.classList.add('active');
    });
  });
</script>
</body>
</html>