<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Blood Inventory - Dashboard Analytics</title>
    <!-- Modern Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --accent-blue: #38bdf8;
            --accent-green: #34d399;
            --accent-amber: #fbbf24;
            --accent-red: #f87171;
            --glow-blue: rgba(56, 189, 248, 0.15);
            --glow-green: rgba(52, 211, 153, 0.15);
            --glow-red: rgba(248, 113, 113, 0.25);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            background-image: 
                radial-gradient(at 0% 0%, rgba(56, 189, 248, 0.05) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(248, 113, 113, 0.03) 0px, transparent 50%);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 2rem;
            overflow-x: hidden;
        }

        /* Glassmorphic Container */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header section */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .header-title h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(to right, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.25rem;
        }

        .header-title p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .header-badge {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--accent-green);
            box-shadow: 0 0 8px var(--accent-green);
            display: inline-block;
        }

        /* Stat Grid Layout */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        /* Premium Stat Card */
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            position: relative;
            backdrop-filter: blur(16px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.5);
            border-color: rgba(56, 189, 248, 0.2);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 16px 16px 0 0;
        }

        .stat-blue::before { background: var(--accent-blue); }
        .stat-green::before { background: var(--accent-green); }
        .stat-amber::before { background: var(--accent-amber); }
        .stat-red::before { background: var(--accent-red); }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2.25rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .stat-glow-blue { text-shadow: 0 0 15px var(--glow-blue); color: var(--accent-blue); }
        .stat-glow-green { text-shadow: 0 0 15px var(--glow-green); color: var(--accent-green); }
        .stat-glow-red { text-shadow: 0 0 20px var(--glow-red); color: var(--accent-red); }

        /* Secondary Panels Layout */
        .panel-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 1.5rem;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .panel-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Panel Common Styles */
        .panel {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.75rem;
            backdrop-filter: blur(16px);
        }

        .panel-header {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-title {
            font-size: 1.15rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        /* Stock Table Styling */
        .stock-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .stock-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            transition: background 0.2s ease;
        }

        .stock-item:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        .stock-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .blood-badge {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: rgba(248, 113, 113, 0.1);
            border: 1px solid rgba(248, 113, 113, 0.2);
            color: var(--accent-red);
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .stock-info {
            display: flex;
            flex-direction: column;
        }

        .stock-info .ml-value {
            font-size: 1rem;
            font-weight: 600;
        }

        .stock-info .bag-count {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        /* Alerts List */
        .alerts-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .alert-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            border-radius: 12px;
            background: rgba(248, 113, 113, 0.05);
            border: 1px solid rgba(248, 113, 113, 0.15);
            animation: pulse-red 3s infinite;
        }

        @keyframes pulse-red {
            0%, 100% { border-color: rgba(248, 113, 113, 0.15); }
            50% { border-color: rgba(248, 113, 113, 0.35); }
        }

        .alert-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: rgba(248, 113, 113, 0.2);
            color: var(--accent-red);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
            flex-shrink: 0;
            animation: flash 1.5s infinite;
        }

        @keyframes flash {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        .alert-details {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .alert-msg {
            font-size: 0.9rem;
            font-weight: 600;
        }

        .alert-time {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .no-alerts {
            text-align: center;
            padding: 2rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
            background: rgba(255, 255, 255, 0.01);
            border: 1px dashed var(--border-color);
            border-radius: 12px;
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        
        <!-- Header -->
        <header>
            <div class="header-title">
                <h1>Smart Blood Inventory</h1>
                <p>Real-Time Cold Chain Monitoring & Analytics Dashboard</p>
            </div>
            <div class="header-badge">
                <span class="status-dot"></span>
                <span>System Online</span>
            </div>
        </header>

        <!-- Metric Grid -->
        <section class="stat-grid">
            
            <!-- Total Bags -->
            <div class="stat-card stat-blue" id="card-total-bags">
                <div class="stat-label">Total Blood Bags</div>
                <div class="stat-value stat-glow-blue">{{ $total_blood_bags }}</div>
            </div>

            <!-- Expired Bags -->
            <div class="stat-card stat-red" id="card-expired-bags">
                <div class="stat-label">Total Expired Bags</div>
                <div class="stat-value stat-glow-red">{{ $total_expired_bags }}</div>
            </div>

            <!-- Active Fridges -->
            <div class="stat-card stat-green" id="card-active-fridges">
                <div class="stat-label">Active Refrigerators</div>
                <div class="stat-value">{{ $active_refrigerators }}</div>
            </div>

            <!-- Avg Temp Today -->
            <div class="stat-card stat-amber" id="card-avg-temp">
                <div class="stat-label">Avg Temp (Today)</div>
                <div class="stat-value">
                    @if(is_null($average_temperature_for_today))
                        --
                    @else
                        {{ $average_temperature_for_today }}°C
                    @endif
                </div>
            </div>

            <!-- Health Score -->
            <div class="stat-card stat-green" id="card-health-score">
                <div class="stat-label">Refrigerator Health Score</div>
                <div class="stat-value stat-glow-green">{{ $refrigerator_health_score }}%</div>
            </div>

        </section>

        <!-- Secondary Panels -->
        <div class="panel-grid">
            
            <!-- Stock by Blood Group -->
            <div class="panel" id="panel-stock">
                <div class="panel-header">
                    <h2 class="panel-title">Stock by Blood Group</h2>
                </div>
                <div class="stock-list">
                    @foreach($available_stock_by_blood_group as $group => $details)
                        <div class="stock-item" id="stock-group-{{ strtolower(str_replace(['+', '-'], ['-pos', '-neg'], $group)) }}">
                            <div class="stock-group">
                                <div class="blood-badge">{{ $group }}</div>
                                <div class="stock-info">
                                    <div class="ml-value">{{ number_format($details['quantity_ml']) }} mL</div>
                                    <div class="bag-count">{{ $details['count'] }} bag(s)</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Active Critical Alerts -->
            <div class="panel" id="panel-alerts">
                <div class="panel-header">
                    <h2 class="panel-title">Critical Temperature Alerts (Today)</h2>
                </div>
                <div class="alerts-container">
                    @if(count($critical_temperature_alerts) === 0)
                        <div class="no-alerts" id="no-alerts-placeholder">
                            No critical alerts recorded today. All units operating within limits.
                        </div>
                    @else
                        @foreach($critical_temperature_alerts as $alert)
                            <div class="alert-item" id="alert-item-{{ $alert['refrigerator_id'] }}">
                                <div class="alert-icon">!</div>
                                <div class="alert-details">
                                    <div class="alert-msg">
                                        {{ $alert['refrigerator_name'] }} ({{ $alert['blood_bank_name'] }}) recorded critical temperature of {{ $alert['temperature'] }}°C
                                    </div>
                                    <div class="alert-time">
                                        Logged at: {{ $alert['recorded_at'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

        </div>

    </div>

</body>
</html>
