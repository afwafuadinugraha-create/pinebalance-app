<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PineBalance - Daily Water Balance Monitoring System</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">

    <style>
        body {
            background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 50%, #e2e8f0 100%) !important;
            background-attachment: fixed !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
        }

        .sidebar {
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 100;
            overflow-y: auto;
            padding: 20px 16px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;

            background: #0f172a !important;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease;
        }

        .sidebar-toggle {
            position: fixed;
            top: 22px;
            left: 264px;
            z-index: 110;
            width: 32px;
            height: 32px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 50%;
            background: #0284c7;
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
            transition: left 0.3s ease, transform 0.2s ease, background 0.2s ease;
        }

        .sidebar-toggle:hover {
            background: #0369a1;
            transform: scale(1.06);
        }

        body.sidebar-collapsed .sidebar {
            transform: translateX(-100%);
        }

        body.sidebar-collapsed .sidebar-toggle {
            left: 16px;
        }

        body.sidebar-collapsed .main-wrapper {
            margin-left: 16px !important;
            width: calc(100% - 32px) !important;
        }

        .sidebar .brand-text h2 { color: #ffffff !important; }
        .sidebar .brand-text p { color: #38bdf8 !important; }

        .sidebar .nav-item {
            color: #e2e8f0 !important;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(4px);
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }

        .sidebar .nav-item:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            color: #ffffff !important;
        }

        .sidebar .nav-item.active {
            background: #0284c7 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.4);
            border: none;
        }

        .sidebar .filter-card {
            background: rgba(15, 23, 42, 0.72) !important;
            backdrop-filter: blur(8px);
            border-radius: 16px;
            padding: 16px;
            margin-top: auto !important;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .sidebar .filter-header { color: #ffffff !important; font-weight: 800; }
        .sidebar .filter-group label { color: #cbd5e1 !important; font-weight: 700; }

        .main-wrapper {
            margin-left: 280px !important;
            width: calc(100% - 300px) !important;
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            padding: 24px;
            margin-top: 16px;
            margin-bottom: 16px;
            box-sizing: border-box;
        }

        .dashboard-vertical-grid {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin-top: 20px;
        }

        .full-width-card { width: 100%; }

        .monthly-zone-table { min-width: 1320px; }
        .monthly-zone-table tbody tr:hover { background: #f8fafc; }
        .monthly-zone-table tr.all-pg-row { background: #f0fdf4; }
        .monthly-zone-table tr.all-pg-row:hover { background: #dcfce7; }
        .monthly-zone-table .zone-cell { min-width: 145px; }
        .monthly-zone-table .zone-value { font-size: 15px; font-weight: 800; }
        .monthly-zone-table .zone-count { margin-top: 2px; color: #64748b; font-size: 11px; }
        .monthly-zone-table .zone-track { height: 5px; margin-top: 7px; overflow: hidden; background: #e2e8f0; border-radius: 4px; }
        .monthly-zone-table .zone-fill { height: 100%; border-radius: inherit; }
        .monthly-zone-table .zone-critical .zone-value { color: #b91c1c; }
        .monthly-zone-table .zone-critical .zone-fill { background: #ef4444; }
        .monthly-zone-table .zone-drying .zone-value { color: #a16207; }
        .monthly-zone-table .zone-drying .zone-fill { background: #eab308; }
        .monthly-zone-table .zone-safe .zone-value { color: #1d4ed8; }
        .monthly-zone-table .zone-safe .zone-fill { background: #3b82f6; }
        .monthly-zone-table .zone-full .zone-value { color: #15803d; }
        .monthly-zone-table .zone-full .zone-fill { background: #22c55e; }
        .monthly-zone-table .zone-drilldown-button { display: block; width: 100%; padding: 8px 6px; border: 0; border-radius: 8px; background: transparent; color: inherit; cursor: pointer; font: inherit; }
        .monthly-zone-table .zone-drilldown-button:hover, .monthly-zone-table .zone-drilldown-button:focus-visible { background: #f1f5f9; outline: 2px solid #94a3b8; outline-offset: 1px; }
        .monthly-zone-table .zone-drilldown-button[aria-pressed="true"] { background: #eff6ff; }
        .monthly-zone-details-table { min-width: 760px; }
        .monthly-zone-details-table tbody tr:hover { background: #f8fafc; }
        #tab-summary .table-container table th,
        #tab-summary .table-container table td { text-align: center !important; }
        .summary-list-scroll { max-height: 360px; overflow: auto; }
        .summary-list-scroll thead th { position: sticky; top: 0; z-index: 1; }
        .monthly-zone-meta-badge { color: #0284c7; font-size: 12px; font-weight: 700; }

        .monthly-zone-controls { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .monthly-zone-controls label { color: #475569; font-size: 12px; font-weight: 700; }
        .monthly-zone-controls select { min-width: 180px; max-width: 100%; margin-left: 8px; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font: inherit; }
        .monthly-zone-chart-meta { color: #64748b; font-size: 12px; }

        .pie-container-flex {
            display: flex;
            align-items: center;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
            padding: 10px 0;
        }

        .pie-chart-box { width: 280px; height: 280px; position: relative; }

        .pie-details-legend {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            flex: 1;
            min-width: 300px;
        }

        .legend-stat-item {
            background: #ffffff;
            padding: 16px 20px;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            border-left: 5px solid #cbd5e1;
        }

        .legend-stat-item.fc { border-left-color: #22c55e; }
        .legend-stat-item.fc-mad { border-left-color: #3b82f6; }
        .legend-stat-item.mad-wp { border-left-color: #eab308; }
        .legend-stat-item.wp { border-left-color: #ef4444; }

        .legend-stat-item .title {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .legend-stat-item .value {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 6px;
        }

        .legend-stat-item .percentage {
            font-size: 12px;
            font-weight: 600;
            color: #0284c7;
            margin-top: 2px;
        }

        .upload-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .upload-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 10px 16px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            box-shadow: 0 10px 18px rgba(2, 132, 199, 0.22);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .upload-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 20px rgba(2, 132, 199, 0.26);
        }

        .upload-status-text {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            background: rgba(148, 163, 184, 0.12);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 999px;
            padding: 8px 12px;
        }

        .toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
        }

        .toast {
            min-width: 280px;
            max-width: 360px;
            pointer-events: auto;
            background: rgba(15, 23, 42, 0.92);
            color: #ffffff;
            border-radius: 14px;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.22);
            padding: 14px 16px;
            border-left: 5px solid #0284c7;
            opacity: 0;
            transform: translateY(-10px);
            animation: toastIn 0.25s ease forwards;
        }

        .toast.success {
            border-left-color: #22c55e;
        }

        .toast.error {
            border-left-color: #ef4444;
        }

        .toast-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.82);
            line-height: 1.5;
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1024px) {
            body {
                display: block !important;
                overflow-x: hidden;
            }

            .sidebar {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
                border-right: none !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
                padding: 18px 16px !important;
                transform: none !important;
            }

            .sidebar-toggle {
                display: block;
                top: 12px;
                left: auto;
                right: 16px;
            }

            body.sidebar-collapsed .sidebar {
                display: none !important;
            }

            body.sidebar-collapsed .main-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .main-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 16px !important;
                border-radius: 18px !important;
            }

            .dashboard-charts-grid {
                grid-template-columns: 1fr !important;
            }

            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }

            .pie-container-flex {
                flex-direction: column !important;
            }
        }

        @media (max-width: 640px) {
            .main-wrapper {
                padding: 12px !important;
            }

            .top-bar {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 12px !important;
                padding: 16px !important;
            }

            .top-bar h1 {
                font-size: 18px !important;
                line-height: 1.3 !important;
            }

            .card {
                padding: 16px !important;
                border-radius: 16px !important;
            }

            .card-header {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 12px !important;
            }

            .kpi-grid {
                grid-template-columns: 1fr !important;
            }

            .kpi-card {
                padding: 14px 12px !important;
            }

            .kpi-value {
                font-size: 18px !important;
            }

            .pie-container-flex {
                gap: 12px !important;
            }

            .pie-chart-box {
                width: min(220px, 100%) !important;
                height: 220px !important;
            }

            .pie-details-legend {
                grid-template-columns: 1fr !important;
                width: 100% !important;
                min-width: 0 !important;
            }

            .nav-menu {
                display: grid !important;
                grid-template-columns: 1fr !important;
            }

            .filter-card {
                margin-top: 16px !important;
            }

            .brand-header {
                align-items: flex-start !important;
            }
        }

        :root {
            --bg-main: #04110a;
            --sidebar-bg: rgba(3, 17, 9, 0.97);
            --card-bg: rgba(6, 27, 14, 0.88);
            --text-primary: #edfff1;
            --text-muted: #9cbea5;
            --border-color: rgba(112, 204, 129, 0.17);
            --accent-blue: #73db8a;
            --accent-green: #71d889;
            --accent-gold: #c1d979;
            --accent-red: #f27872;
            --shadow-card: 0 18px 42px rgba(0, 8, 3, 0.32);
            color-scheme: dark;
        }

        body {
            color: var(--text-primary) !important;
            background:
                radial-gradient(ellipse at 16% 12%, rgba(35, 155, 75, 0.24), transparent 34%),
                radial-gradient(ellipse at 86% 16%, rgba(21, 105, 47, 0.23), transparent 38%),
                linear-gradient(125deg, #020b06 0%, #04170b 48%, #071b0d 100%) !important;
        }

        body,
        body :not(i) {
            font-family: "Plus Jakarta Sans", sans-serif !important;
        }

        .sidebar {
            background: linear-gradient(180deg, rgba(3, 20, 10, 0.98), rgba(3, 16, 8, 0.98)) !important;
            border-right-color: rgba(112, 204, 129, 0.16) !important;
            box-shadow: 8px 0 28px rgba(0, 8, 3, 0.28);
        }

        .sidebar .brand-text p { color: #85e59a !important; }
        .sidebar .nav-item {
            color: #d7e8da !important;
            background: transparent;
            border-color: transparent;
            border-radius: 9px;
        }
        .sidebar .nav-item:hover { background: rgba(112, 204, 129, 0.1) !important; }
        .sidebar .nav-item.active {
            background: linear-gradient(100deg, rgba(20, 78, 37, 0.72), rgba(14, 52, 26, 0.7)) !important;
            box-shadow: inset 3px 0 #70e287;
        }
        .sidebar-toggle {
            background: linear-gradient(135deg, #37a856, #70d77f) !important;
            box-shadow: 0 8px 22px rgba(55, 168, 86, 0.28);
        }
        .sidebar-toggle:hover { background: linear-gradient(135deg, #4fbe67, #87e493) !important; }
        .sidebar .filter-card {
            background: rgba(6, 29, 14, 0.86) !important;
            border-color: rgba(112, 204, 129, 0.18) !important;
            border-radius: 14px;
            box-shadow: 0 12px 28px rgba(0, 8, 3, 0.22);
        }
        .sidebar .filter-header { color: #85e59a !important; }
        .sidebar .filter-group select,
        .monthly-zone-controls select,
        .chart-filter-field input,
        .chart-filter-field select {
            color: #edfff1 !important;
            background: rgba(3, 18, 8, 0.82) !important;
            border-color: rgba(112, 204, 129, 0.22) !important;
            border-radius: 9px !important;
        }
        .sidebar .filter-group select option,
        .monthly-zone-controls select option,
        .chart-filter-field select option { background: #092012; color: #edfff1; }

        .main-wrapper {
            background: rgba(2, 12, 5, 0.18);
            border: 1px solid rgba(112, 204, 129, 0.08);
            box-shadow: none;
            border-radius: 18px !important;
        }
        .top-bar,
        .card {
            background: linear-gradient(135deg, rgba(7, 31, 15, 0.94), rgba(7, 25, 13, 0.94)) !important;
            border-color: rgba(112, 204, 129, 0.18) !important;
            box-shadow: var(--shadow-card) !important;
            backdrop-filter: blur(14px);
            border-radius: 16px !important;
        }
        .main-wrapper h1,
        .main-wrapper h2,
        .main-wrapper h3,
        .main-wrapper [style*="color: #0f172a"] { color: #edfff1 !important; }
        .main-wrapper [style*="color: #0284c7"] { color: #85e59a !important; }
        .main-wrapper [style*="color: #475569"],
        .main-wrapper [style*="color: #64748b"] { color: #9cbea5 !important; }
        .badge-status-file,
        .upload-status-text {
            color: #c6dfca;
            background: rgba(3, 17, 8, 0.7);
            border-color: rgba(112, 204, 129, 0.17);
            border-radius: 10px;
        }
        .upload-button,
        #exportDataBtn {
            color: #06200d !important;
            background: linear-gradient(135deg, #53bd69, #79dc82) !important;
            box-shadow: 0 6px 18px rgba(43, 150, 66, 0.25);
            border-radius: 10px !important;
        }
        .upload-button:hover,
        #exportDataBtn:hover {
            color: #04190a !important;
            background: linear-gradient(135deg, #70d580, #93e69b) !important;
            box-shadow: 0 8px 22px rgba(43, 150, 66, 0.34);
        }

        .kpi-card,
        .kpi-blue,
        .kpi-green,
        .kpi-gold,
        .kpi-red {
            background: linear-gradient(145deg, rgba(10, 42, 20, 0.9), rgba(8, 30, 15, 0.92)) !important;
            border-color: rgba(112, 204, 129, 0.16) !important;
            border-radius: 14px !important;
        }
        .kpi-blue .kpi-icon-box,
        .kpi-green .kpi-icon-box,
        .kpi-gold .kpi-icon-box,
        .kpi-red .kpi-icon-box,
        .icon-circle-blue {
            color: #9af0a9 !important;
            background: rgba(54, 153, 74, 0.18) !important;
        }
        .kpi-value,
        .legend-stat-item .value { color: #edfff1 !important; }

        .chart-filter-bar,
        .monthly-zone-table .zone-track {
            background: rgba(3, 16, 7, 0.62) !important;
            border-color: rgba(112, 204, 129, 0.16) !important;
        }
        .chart-filter-bar { border-radius: 12px; }
        .irrigation-frequency-button {
            color: #9af0a9 !important;
            background: rgba(54, 153, 74, 0.18) !important;
        }
        .legend-stat-item,
        .wilayah-alert-item,
        .wilayah-alert-item.warning {
            background: rgba(7, 29, 14, 0.86) !important;
            border-color: rgba(112, 204, 129, 0.16) !important;
            border-radius: 12px !important;
        }
        .legend-stat-item .title,
        .wilayah-alert-content strong { color: #edfff1 !important; }
        .legend-stat-item .percentage,
        .wilayah-alert-content span { color: #9cbea5 !important; }
        .alert-count-badge { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
        .alert-count-safe { background: rgba(34, 197, 94, 0.14); color: #86efac; }
        .wilayah-alert-icon { background: rgba(239, 68, 68, 0.16); }
        .warning .wilayah-alert-icon { background: rgba(234, 179, 8, 0.16); }
        .wilayah-alert-action { background: rgba(239, 68, 68, 0.16); }
        .warning .wilayah-alert-action { background: rgba(234, 179, 8, 0.16); }

        table th {
            color: #c6dfca !important;
            background: rgba(3, 16, 7, 0.76) !important;
            border-bottom-color: rgba(112, 204, 129, 0.16) !important;
        }
        table td { border-bottom-color: rgba(112, 204, 129, 0.1) !important; }
        tbody tr:hover,
        .monthly-zone-table tbody tr:hover,
        .monthly-zone-details-table tbody tr:hover { background: rgba(112, 204, 129, 0.08) !important; }
        .monthly-zone-table tr.all-pg-row,
        .monthly-zone-table tr.all-pg-row:hover { background: rgba(34, 111, 48, 0.2) !important; }
        .monthly-zone-table .zone-count,
        .monthly-zone-chart-meta { color: #9cbea5 !important; }
        .monthly-zone-meta-badge,
        .monthly-zone-controls label { color: #c6dfca !important; }
        .monthly-zone-table .zone-critical .zone-value { color: #fca5a5 !important; }
        .monthly-zone-table .zone-drying .zone-value { color: #fde68a !important; }
        .monthly-zone-table .zone-safe .zone-value { color: #85e59a !important; }
        .monthly-zone-table .zone-full .zone-value { color: #86efac !important; }
        .monthly-zone-table .zone-drilldown-button:hover,
        .monthly-zone-table .zone-drilldown-button:focus-visible,
        .monthly-zone-table .zone-drilldown-button[aria-pressed="true"] {
            background: rgba(112, 204, 129, 0.16) !important;
            outline-color: #73db8a !important;
        }
        .empty-state-box i { color: #66836d !important; }
        .toast { background: rgba(6, 24, 11, 0.98); border-left-color: #73db8a; }
        ::selection { color: #ffffff; background: rgba(55, 146, 72, 0.55); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand-header">
            <div class="brand-logo-ggp">
                <img src="{{ asset('pineapplelogo.png') }}" alt="Logo PT. Great Giant Pineapple" id="ggpBrandImg" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/thumb/c/c8/Orange_logo.svg/1200px-Orange_logo.svg.png'">
            </div>
            <div class="brand-text">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <h2>PineBalance</h2>
                    <span class="ggp-logo-badge">GGP</span>
                </div>
                <p>Water Management v2.0</p>
            </div>
        </div>

        <nav class="nav-menu" style="margin-top: 20px;">
            <button class="nav-item active" onclick="switchTab('tab-dashboard', this)">
                <i class="fa-solid fa-chart-line"></i>
                <span>Dashboard</span>
            </button>
            <button class="nav-item" onclick="switchTab('tab-rawdata', this)">
                <i class="fa-solid fa-database"></i>
                <span>Data</span>
            </button>
            <button class="nav-item" onclick="switchTab('tab-summary', this)">
                <i class="fa-solid fa-table-columns"></i>
                <span>Summary & Analytics</span>
            </button>
        </nav>

        <div class="filter-card">
            <div class="filter-header">
                <i class="fa-solid fa-sliders"></i>
                <span>Filter Control</span>
            </div>
            
            <div class="filter-group">
                <label for="selectPG">Select PG</label>
                <select id="selectPG" onchange="onPGChange()">
                    <option value="">-- Select PG --</option>
                    @if(isset($pgList))
                        @foreach($pgList as $item)
                            @php 
                                $cleanItem = trim(preg_replace('/^pg\s*/i', '', $item)); 
                            @endphp
                            <option value="{{ $item }}">PG {{ $cleanItem }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            <div class="filter-group">
                <label for="selectLokasi">Select Location / Block</label>
                <select id="selectLokasi" onchange="onLokasiChange()" disabled>
                    <option value="">-- Select PG First --</option>
                </select>
            </div>
        </div>
    </aside>

    <button type="button" class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" aria-label="Collapse sidebar" title="Collapse sidebar">
        <i class="fa-solid fa-chevron-left"></i>
    </button>

    <div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

    <main class="main-wrapper">
        <header class="top-bar">
            <div>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a;">Daily Water Balance Monitoring System</h1>
                <p style="font-size: 13px; color: #0284c7; font-weight: 700; margin-top: 2px;">PT. Great Giant Pineapple - Irrigation PPIC</p>
            </div>

            <div class="upload-actions">
                <button type="button" id="exportDataBtn" class="upload-button" style="background: linear-gradient(135deg, #16a34a, #22c55e);">
                    <i class="fa-solid fa-download"></i>
                    Export Data
                </button>
                <input type="file" id="excelFileInput" accept=".xlsx,.xls,.csv" hidden>
                <button type="button" id="triggerUploadBtn" class="upload-button">
                    <i class="fa-solid fa-file-excel"></i>
                    Upload Excel
                </button>
                <div id="uploadStatusText" class="upload-status-text">No file selected</div>
                <div id="fileStatusBadge" class="badge-status-file">
                    <i class="fa-solid fa-database" style="color: #0284c7;"></i> Database Connected
                </div>
            </div>
        </header>

        <!-- TAB 1: DASHBOARD -->
        <div id="tab-dashboard" class="tab-page active">
            <div class="card">
                <div class="card-header">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div class="icon-circle-blue"><i class="fa-solid fa-droplet"></i></div>
                        <div>
                            <h2 style="font-size: 18px; font-weight: 800; color: #0f172a;">Daily Water Balance Trends & Distribution</h2>
                            <p style="font-size: 13px; color: var(--text-muted);">Daily water balance trends and water status distribution</p>
                        </div>
                    </div>
                    <span id="dataRowCountBadge" class="badge-status-file"><i class="fa-regular fa-calendar"></i> 0 Days</span>
                </div>

                <div class="kpi-grid">
                    <div class="kpi-card kpi-blue">
                        <div class="kpi-icon-box"><i class="fa-solid fa-droplet"></i></div>
                        <div>
                            <span class="kpi-title">Latest Water Balance</span>
                            <div class="kpi-value" id="statCurrentWB">- <small>mm</small></div>
                        </div>
                    </div>
                    <div class="kpi-card kpi-green">
                        <div class="kpi-icon-box"><i class="fa-solid fa-leaf"></i></div>
                        <div>
                            <span class="kpi-title">FC</span>
                            <div class="kpi-value">105 <small>mm</small></div>
                        </div>
                    </div>
                    <div class="kpi-card kpi-gold">
                        <div class="kpi-icon-box"><i class="fa-solid fa-ellipsis"></i></div>
                        <div>
                            <span class="kpi-title">MAD 50%</span>
                            <div class="kpi-value">80 <small>mm</small></div>
                        </div>
                    </div>
                    <div class="kpi-card kpi-red">
                        <div class="kpi-icon-box"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        <div>
                            <span class="kpi-title">WP</span>
                            <div class="kpi-value">54 <small>mm</small></div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="card alert-card full-width-card">
                <div class="card-header">
                    <div>
                        <h3><i class="fa-solid fa-bell" style="color: #dc2626;"></i> Lokasi Perlu Tindakan</h3>
                        <p class="alert-card-subtitle">Lokasi dengan persentase hari At WP lebih dari 20%</p>
                    </div>
                    <span id="wilayahAlertCount" class="alert-count-badge">Memuat...</span>
                </div>
                <div id="wilayahAlertsList" class="wilayah-alerts-list">
                    <div class="alert-loading"><i class="fa-solid fa-spinner fa-spin"></i> Memuat kondisi wilayah...</div>
                </div>
            </section>

            <div class="dashboard-vertical-grid">
                <section class="card full-width-card" style="margin-bottom: 0;">
                    <div class="card-header">
                        <h3><i class="fa-solid fa-chart-area" style="color: #0284c7;"></i> Water Balance Trend</h3>
                        <span id="statLokasiBadge" style="font-weight: 700; color: #0284c7; font-size: 13px;">-</span>
                    </div>
                    <div class="chart-filter-bar">
                        <label class="chart-filter-field">
                            <span>Date from</span>
                            <input type="date" id="chartDateFrom" disabled onchange="applyChartFilters()">
                        </label>
                        <label class="chart-filter-field">
                            <span>Date to</span>
                            <input type="date" id="chartDateTo" disabled onchange="applyChartFilters()">
                        </label>
                        <label class="chart-filter-field chart-status-filter">
                            <span>Irrigation priority</span>
                            <select id="chartPriorityFilter" disabled onchange="applyChartFilters()">
                                <option value="">All priorities</option>
                            </select>
                        </label>
                        <span id="chartFilterSummary" class="chart-filter-summary">Select a location to filter the chart.</span>
                    </div>
                    <div style="height: 380px; position: relative;">
                        <div class="empty-state-box" id="emptyChartState">
                            <i class="fa-solid fa-chart-line"></i>
                            <p>Select a PG and location using the filter on the left.</p>
                        </div>
                        <canvas id="waterBalanceChart" style="display: none;"></canvas>
                    </div>
                </section>

                <section class="card full-width-card" style="margin-bottom: 0;">
                    <div class="card-header">
                        <h3><i class="fa-solid fa-chart-pie" style="color: #22c55e;"></i> Water Status Distribution</h3>
                    </div>
                    <div class="pie-container-flex">
                        <div class="pie-chart-box">
                            <div class="empty-state-box" id="emptyPieState">
                                <i class="fa-solid fa-chart-pie"></i>
                                <p>Select a location first.</p>
                            </div>
                            <canvas id="statusPieChart" style="display: none;"></canvas>
                        </div>

                        <div class="pie-details-legend">
                            <div class="legend-stat-item fc">
                                <div class="title">🟢 FC</div>
                                <div class="value" id="legFcVal">0 Days</div>
                                <div class="percentage" id="legFcPerc">0% of total</div>
                            </div>
                            <div class="legend-stat-item fc-mad">
                                <div class="title">🔵 FC-MAD 50%</div>
                                <div class="value" id="legFcMadVal">0 Days</div>
                                <div class="percentage" id="legFcMadPerc">0% of total</div>
                            </div>
                            <div class="legend-stat-item mad-wp">
                                <div class="title">🟡 MAD 50%-WP</div>
                                <div class="value" id="legMadWpVal">0 Days</div>
                                <div class="percentage" id="legMadWpPerc">0% of total</div>
                            </div>
                            <div class="legend-stat-item wp">
                                <div class="title">🔴 WP</div>
                                <div class="value" id="legWpVal">0 Days</div>
                                <div class="percentage" id="legWpPerc">0% of total</div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- TAB 2: DATA -->
        <div id="tab-rawdata" class="tab-page">
            <section class="card">
                <div class="card-header">
                    <h3><i class="fa-solid fa-table-list" style="color: #0284c7;"></i> Daily Water Balance Data</h3>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Wilayah</th>
                                <th>Rainfall (mm)</th>
                                <th>Irrigated Area / Total (Ha)</th>
                                <th>Irrigation (mm)</th>
                                <th>Evapotranspirasi (mm/day)</th>
                                <th>Water Balance (mm)</th>
                                <th>Water Status</th>
                                <th>Status Lokasi</th>
                                <th>Priority / Status</th>
                            </tr>
                        </thead>
                        <tbody id="excelTableBody">
                            <tr>
                                        <td colspan="10">
                                    <div class="empty-state-box">
                                        <i class="fa-solid fa-folder-open"></i>
                                        <p>Select a location using the filter.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- TAB 3: SUMMARY & ANALYTICS -->
        <div id="tab-summary" class="tab-page">
            <section class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-filter" style="color: #0284c7;"></i> Summary PG Filter</h3>
                    <div class="monthly-zone-controls">
                        <label for="monthlyZonePgSelection">Pilih PG untuk semua ringkasan
                            <select id="monthlyZonePgSelection" aria-label="Pilih PG untuk ringkasan analitik">
                                <option value="__all__" selected>ALL PG</option>
                                @if(isset($pgList))
                                    @foreach($pgList as $item)
                                        @php($cleanItem = trim(preg_replace('/^pg\s*/i', '', $item)))
                                        <option value="pg:{{ $item }}">PG {{ $cleanItem }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </label>
                        <label for="monthlyZoneStatusSelection">Status harian
                            <select id="monthlyZoneStatusSelection" aria-label="Filter status harian untuk semua ringkasan" onchange="onAnalyticsStatusChange()">
                                <option value="" selected>Semua status</option>
                                @if(isset($statusList))
                                    @foreach($statusList as $status)
                                        <option value="{{ $status }}">{{ $status }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </label>
                        <label for="analyticsLocationStatusSelection">Status lokasi
                            <select id="analyticsLocationStatusSelection" aria-label="Filter status lokasi untuk semua ringkasan" onchange="onAnalyticsLocationStatusChange()">
                                <option value="" selected>Semua status</option>
                                <option value="NSFC">NSFC</option>
                                <option value="NSSC">NSSC</option>
                            </select>
                        </label>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-calendar-days" style="color: #0284c7;"></i> Monthly Water Zone Distribution</h3>
                    <span id="monthlyZoneSelectedPgLabel" class="monthly-zone-meta-badge"></span>
                </div>
                <div class="table-container">
                    <table class="monthly-zone-table">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th style="text-align: center; color: #b91c1c;">WP</th>
                                <th style="text-align: center; color: #a16207;">MAD 50%-WP</th>
                                <th style="text-align: center; color: #1d4ed8;">FC-MAD 50%</th>
                                <th style="text-align: center; color: #15803d;">FC</th>
                                <th style="text-align: center;">Total luas tanaman</th>
                                <th style="text-align: center;">Jumlah lokasi</th>
                            </tr>
                        </thead>
                        <tbody id="monthlyZoneSummaryBody">
                            <tr><td colspan="7" style="text-align: center;">Loading monthly summary...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card" id="monthlyZoneDetailsCard">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-table-list" style="color: #0284c7;"></i> Rincian Data Zona</h3>
                    <span id="monthlyZoneDetailsMeta" class="monthly-zone-meta-badge"></span>
                </div>
                <div class="table-container">
                    <table class="monthly-zone-details-table">
                        <thead>
                            <tr>
                                <th>PG</th>
                                <th>Lokasi</th>
                                <th style="text-align: center;">Jumlah hari</th>
                                <th style="text-align: center;">Luas tanaman</th>
                                <th>Status air</th>
                                <th>Status harian</th>
                            </tr>
                        </thead>
                        <tbody id="monthlyZoneDetailsBody">
                            <tr><td colspan="6" style="text-align: center;">Belum ada zona yang dipilih.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-ranking-star" style="color: #eab308;"></i> Location Water Health Ranking</h3>
                    <span id="summaryPgBadge" style="font-weight: 700; color: #0284c7; font-size: 13px;">-</span>
                </div>
                <div class="table-container summary-list-scroll" role="region" aria-label="Location Water Health Ranking" tabindex="0">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 60px; text-align: center;">Rank</th>
                                <th>PG - Location</th>
                                <th style="text-align: center;">FC (Days / %)</th>
                                <th style="text-align: center;">FC-MAD 50% (Days / %)</th>
                                <th style="text-align: center;">MAD 50%-WP (Days / %)</th>
                                <th style="text-align: center;">WP (Days / %)</th>
                                <th style="text-align: center;">Total Days</th>
                            </tr>
                        </thead>
                        <tbody id="summaryTableBody">
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state-box">
                                        <i class="fa-solid fa-chart-pie"></i>
                                        <p>Select a PG to compare all locations.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card full-width-card">
                <div class="card-header">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-chart-bar" style="color: #0284c7;"></i> Location Water Status Comparison</h3>
                </div>
                <div style="height: 350px; position: relative;">
                    <div class="empty-state-box" id="emptyCompareChartState">
                        <i class="fa-solid fa-chart-simple"></i>
                        <p>Select a PG to view the comparison chart.</p>
                    </div>
                    <canvas id="compareBarChart" style="display: none;"></canvas>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h3 style="color: #0f172a;"><i class="fa-solid fa-droplet" style="color: #0284c7;"></i> Monthly Irrigation Frequency</h3>
                </div>
                <div class="table-container summary-list-scroll" role="region" aria-label="Monthly Irrigation Frequency" tabindex="0">
                    <table>
                        <thead>
                            <tr id="irrigationMonthlyHeader">
                                <th>PG - Location</th>
                                <th style="text-align: center; color: #0284c7;">Total Irrigation</th>
                                <th style="text-align: center; color: #16a34a;">Average / Month</th>
                            </tr>
                        </thead>
                        <tbody id="irrigationMonthlyBody">
                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    <div class="empty-state-box">
                                        <i class="fa-solid fa-droplet-slash"></i>
                                        <p>Select a PG to load the monthly summary for all locations.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}-2"></script>
    <script>
        const uploadToken = '{{ csrf_token() }}';
        const excelFileInput = document.getElementById('excelFileInput');
        const triggerUploadBtn = document.getElementById('triggerUploadBtn');
        const exportDataBtn = document.getElementById('exportDataBtn');
        const uploadStatusText = document.getElementById('uploadStatusText');
        const toastContainer = document.getElementById('toastContainer');

        function showToast(type, title, message) {
            const toast = document.createElement('div');
            toast.className = 'toast ' + type;
            toast.innerHTML = `
                <div class="toast-title">
                    <i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i>
                    <span>${title}</span>
                </div>
                <div class="toast-message">${message}</div>
            `;

            toastContainer.appendChild(toast);

            setTimeout(() => {
                toast.remove();
            }, 4000);
        }

        triggerUploadBtn.addEventListener('click', () => {
            excelFileInput.click();
        });

        exportDataBtn.addEventListener('click', () => {
            const selectedPG = document.getElementById('selectPG')?.value || '';
            const exportUrl = selectedPG
                ? '{{ url("/api/water-balance/export") }}?pg=' + encodeURIComponent(selectedPG)
                : '{{ url("/api/water-balance/export") }}';

            window.location.href = exportUrl;
            showToast('success', 'Export Data', 'CSV file is downloading.');
        });

        excelFileInput.addEventListener('change', async () => {
            const file = excelFileInput.files[0];

            if (!file) {
                return;
            }

            uploadStatusText.textContent = 'Uploading ' + file.name + '...';
            uploadStatusText.style.color = '#0f172a';
            uploadStatusText.style.background = 'rgba(14, 165, 233, 0.10)';

            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('{{ url("/api/water-balance/import") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': uploadToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const responseText = await response.text();
                if (response.status === 504) {
                    throw new Error(
                        'Server kehabisan waktu saat memproses file (HTTP 504). Sebagian data mungkin sudah tersimpan. Periksa data dan log server sebelum mengunggah ulang; coba file yang lebih kecil.'
                    );
                }

                let result;

                try {
                    result = JSON.parse(responseText);
                } catch {
                    if (response.status === 413) {
                        throw new Error('File terlalu besar untuk batas upload server.');
                    }
                    if (response.status === 419) {
                        throw new Error('Sesi upload berakhir. Muat ulang halaman, lalu coba lagi.');
                    }

                    throw new Error(
                        'Server mengirim respons bukan JSON (HTTP ' + response.status +
                        '). Periksa batas ukuran upload atau log server jika masalah berlanjut.'
                    );
                }

                if (!result || typeof result !== 'object' || Array.isArray(result)) {
                    throw new Error('Server mengirim respons yang tidak valid.');
                }

                if (!response.ok || result.success === false) {
                    throw new Error(result.message || 'Import gagal (HTTP ' + response.status + ').');
                }

                const summary = result.summary || { created: 0, updated: 0, skipped: 0 };
                const summaryText = 'Baru: ' + summary.created + ', Update: ' + summary.updated + ', Lewat: ' + summary.skipped;
                uploadStatusText.textContent = 'Import complete | ' + summaryText;
                uploadStatusText.style.color = '#166534';
                uploadStatusText.style.background = 'rgba(34, 197, 94, 0.10)';
                showToast('success', 'Import Complete', (result.message || 'Excel berhasil diproses.') + ' (' + summaryText + ')');

                setTimeout(() => {
                    if (typeof onPGChange === 'function') {
                        onPGChange();
                    }
                    if (typeof onLokasiChange === 'function') {
                        onLokasiChange();
                    }
                    if (typeof renderMonthlyZoneSummary === 'function') {
                        renderMonthlyZoneSummary();
                    }
                }, 500);
            } catch (error) {
                const errMessage = error.message || 'Import failed.';
                uploadStatusText.textContent = errMessage;
                uploadStatusText.style.color = '#b91c1c';
                uploadStatusText.style.background = 'rgba(239, 68, 68, 0.10)';
                showToast('error', 'Import Failed', errMessage);
            } finally {
                excelFileInput.value = '';
            }
        });
    </script>
</body>
</html>