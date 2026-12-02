<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api/db.php';

$storage = BillingStorage::getInstance();
$initialSyncKey = sanitizeSyncKey($_GET['sync'] ?? DEFAULT_SYNC_KEY);
$authSession = $_SESSION['billing_auth'] ?? null;
$isPhpAuthed = is_array($authSession) && !empty($authSession['authenticated']) && ($authSession['shopKey'] ?? '') === $initialSyncKey;
$bootstrapConfig = [
    'apiBase' => 'api',
    'defaultSyncKey' => DEFAULT_SYNC_KEY,
    'dbDriver' => $storage->getDriver(),
    'authenticated' => $isPhpAuthed,
    'role' => $isPhpAuthed ? ($authSession['role'] ?? 'admin') : null,
    'staffName' => $isPhpAuthed ? ($authSession['staffName'] ?? 'Admin') : null,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Billing Hub - Powered By Lamination Hub</title>
    
    <!-- Tailwind & FontAwesome for New Print Bill Template -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="manifest" id="manifest-placeholder">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&display=swap');
        .font-cursive { font-family: 'Dancing Script', cursive; }

        :root { 
            --primary: #007bff; --success: #28a745; --danger: #dc3545; --warning: #ffc107; --dark: #2c3e50; 
            --bg-body: #f4f7f6; --bg-card: #ffffff; --bg-sidebar: #2c3e50; --text-main: #333333; --text-muted: #64748b; 
            --border-color: #edf2f7; --table-header: #f8fafc;
        }
        body.dark-theme {
            --bg-body: #0f172a; --bg-card: #1e293b; --bg-sidebar: #0b1329; --text-main: #f1f5f9; --text-muted: #94a3b8; 
            --border-color: #334155; --table-header: #1e293b;
        }
        body { font-family: 'Segoe UI', Roboto, sans-serif; margin: 0; background-color: var(--bg-body); color: var(--text-main); height: 100vh; height: 100dvh; overflow: hidden; transition: background 0.3s, color 0.3s; }
        
        #login-screen { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg-sidebar); display: flex; justify-content: center; align-items: center; z-index: 9999; padding: 12px; box-sizing: border-box; }
        .login-box { background: var(--bg-card); padding: 40px; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); text-align: center; width: 350px; max-width: 92vw; box-sizing: border-box; color: var(--text-main); }
        .login-box h2 { margin-top: 0; color: var(--text-main); }
        .login-box input { width: 100%; box-sizing: border-box; padding: 12px; margin: 20px 0; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1.1em; text-align: center; outline: none; background: var(--bg-body); color: var(--text-main); }
        .login-box input:focus { border-color: var(--primary); }
        

        #main-app { display: none; height: 100vh; height: 100dvh; width: 100%; flex-direction: row; overflow: hidden; position: relative; }
        .sidebar { width: 260px; background: var(--bg-sidebar); color: white; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 10px rgba(0,0,0,0.1); overflow-y: auto; box-sizing: border-box; }
        .sidebar-header { padding: 25px 20px; background: rgba(0,0,0,0.1); text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); position: relative; }
        
        #cloud-sync-status { padding: 8px; font-size: 11px; text-align: center; background: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255,255,255,0.05); }

        .profile-pic-container { width: 75px; height: 75px; margin: 0 auto 12px; border-radius: 50%; border: 3px solid var(--primary); overflow: hidden; background: #eee; }
        #sidebar-img { width: 100%; height: 100%; object-fit: cover; }
        .sidebar-header h2 { margin: 0; color: white; font-size: 1.3em; letter-spacing: 1px; }
        .nav-links { list-style: none; padding: 10px 0; margin: 0; flex-grow: 1; }
        .nav-links li { padding: 12px 20px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 12px; font-size: 0.9em; border-left: 4px solid transparent; color: #cbd5e1; }
        .nav-links li:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-links li.active { background: rgba(255,255,255,0.1); border-left-color: var(--primary); font-weight: 600; color: white; }
        .main-content { flex: 1; padding: 25px; overflow-y: auto; overflow-x: hidden; min-width: 0; padding-bottom: 80px; box-sizing: border-box; -webkit-overflow-scrolling: touch; }
        .view-section { display: none; animation: fadeIn 0.3s ease; } 
        .view-section.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .container { background: var(--bg-card); padding: 22px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin-bottom: 22px; border: 1px solid var(--border-color); box-sizing: border-box; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px; flex-wrap: wrap; }
        .header h1 { margin: 0; font-size: 1.6em; font-weight: 700; color: var(--text-main); }
        
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .metric-card { background: var(--bg-card); padding: 18px; border-radius: 12px; position: relative; overflow: hidden; border: 1px solid var(--border-color); }
        .metric-card::before { content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 5px; background: var(--primary); }
        .metric-card.success::before { background: var(--success); }
        .metric-card.danger::before { background: var(--danger); }
        .metric-card.warning::before { background: var(--warning); }
        .metric-card h3 { font-size: 0.75em; color: var(--text-muted); text-transform: uppercase; margin: 0; letter-spacing: 0.5px; }
        .metric-card .value { font-size: 1.8em; font-weight: 800; margin: 8px 0 0 0; color: var(--text-main); }
        
        .btn { padding: 9px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.2s; display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.9em; }
        .btn-blue { background: var(--primary); color: white; }
        .btn-green { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: #333; }
        .btn-dark { background: var(--dark); color: white; }
        .btn-gray { background: #e2e8f0; color: #4a5568; }
        body.dark-theme .btn-gray { background: #334155; color: #f1f5f9; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        
        .table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table.app-table { width: 100%; border-collapse: collapse; }
        table.app-table th { background: var(--table-header); color: var(--text-muted); font-weight: 600; text-transform: uppercase; font-size: 0.75em; padding: 12px; text-align: left; border-bottom: 2px solid var(--border-color); }
        table.app-table td { padding: 12px; border-bottom: 1px solid var(--border-color); font-size: 0.9em; color: var(--text-main); }
        tr.low-stock { background: rgba(220, 53, 69, 0.08); }
        
        .billing-workspace { display: flex; gap: 20px; flex-wrap: wrap; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px; }
        .product-card { background: var(--bg-card); padding: 12px; border: 1px solid var(--border-color); border-radius: 10px; text-align: center; cursor: pointer; transition: 0.2s; }
        .product-card:hover { border-color: var(--primary); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        .modal-bg { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); justify-content: center; align-items: center; z-index: 10000; backdrop-filter: blur(4px); padding: 12px; box-sizing: border-box; }
        .modal-box { background: var(--bg-card); color: var(--text-main); padding: 30px; border-radius: 14px; width: 450px; max-width: 95vw; max-height: 88vh; overflow-y: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.3); box-sizing: border-box; }
        .modal-box-large { width: 750px; max-width: 95vw; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85em; font-weight: bold; color: var(--text-muted); margin-bottom: 6px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; box-sizing: border-box; outline: none; background: var(--bg-body); color: var(--text-main); }
        
        .checkout-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border-color); gap: 8px; }
        .search-bar { padding: 9px 14px; border-radius: 8px; border: 1px solid var(--border-color); outline: none; min-width: 200px; font-size: 0.9em; background: var(--bg-body); color: var(--text-main); box-sizing: border-box; }
        
        /* Banner Styles */
        .alert-banner { padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .alert-banner.warning { background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; }
        .alert-banner.celebration { background: #fdf2f8; border: 1px solid #fbcfe8; color: #9d174d; }
        body.dark-theme .alert-banner.warning { background: #451a03; border-color: #78350f; color: #fde68a; }
        body.dark-theme .alert-banner.celebration { background: #500724; border-color: #831843; color: #fbcfe8; }
        
        #receipt-print-area { display: none; }
        
        @media print {
            @page { margin: 0; size: auto; }
            html, body { 
                margin: 0 !important; 
                padding: 0 !important; 
                height: auto !important; 
                overflow: visible !important; 
                background: white !important; 
                color: black !important; 
            }
            #main-app, .sidebar, .main-content, #login-screen, .modal-bg, #calculator-widget, .mobile-topbar, #mobile-sidebar-backdrop, .mobile-bottom-nav, .mobile-drawer-close { 
                display: none !important; 
            }
            #receipt-print-area { 
                display: block !important; 
                position: static !important; 
                width: 100% !important; 
                margin: 0 !important; 
                padding: 0 !important; 
                visibility: visible !important;
            }
            #receipt-print-area * { 
                visibility: visible !important; 
            }
            .print\:shadow-none { box-shadow: none !important; }
            .print\:border-none { border: none !important; }
            .print\:m-0 { margin: 0 !important; }
            .print\:p-0 { padding: 0 !important; }
        }
        
        #reader { width: 100%; border-radius: 8px; overflow: hidden; }
    
        /* === 11 FEATURES ADDONS === */
        /* Subnav Tabs */
        .subnav-tabs { display: flex; gap: 8px; border-bottom: 2px solid var(--border-color); margin-bottom: 20px; overflow-x: auto; padding-bottom: 5px; }
        .subnav-tab { padding: 9px 18px; border-radius: 8px 8px 0 0; background: transparent; border: none; font-weight: 600; cursor: pointer; color: var(--text-muted); transition: all 0.2s; white-space: nowrap; font-size: 0.9em; }
        .subnav-tab:hover { color: var(--primary); background: rgba(0,123,255,0.06); }
        .subnav-tab.active { color: var(--primary); border-bottom: 3px solid var(--primary); background: var(--bg-card); }

        /* POS Card Images */
        .pos-card-img { width: 100%; height: 80px; object-fit: cover; border-radius: 6px; margin-bottom: 6px; }
        .pos-card-placeholder { width: 100%; height: 80px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.04); border-radius: 6px; margin-bottom: 6px; color: var(--text-muted); font-size: 1.1em; }
        .dark-theme .pos-card-placeholder { background: rgba(255,255,255,0.05); }

        /* Growth Badges */
        .growth-badge-up { background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 12px; font-weight: bold; font-size: 0.82em; display: inline-flex; align-items: center; gap: 4px; }
        .growth-badge-down { background: #fee2e2; color: #b91c1c; padding: 2px 8px; border-radius: 12px; font-weight: bold; font-size: 0.82em; display: inline-flex; align-items: center; gap: 4px; }
        .growth-badge-neutral { background: #f1f5f9; color: #475569; padding: 2px 8px; border-radius: 12px; font-weight: bold; font-size: 0.82em; }

        /* Rank Badges */
        .rank-medal { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; font-weight: bold; font-size: 0.85em; }
        .rank-1 { background: #fef08a; color: #854d0e; border: 1px solid #facc15; }
        .rank-2 { background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }
        .rank-3 { background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; }

        /* Audit Log Badges */
        .audit-badge { padding: 3px 8px; border-radius: 6px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; display: inline-block; }
        .audit-badge-sale { background: #dbeafe; color: #1e40af; }
        .audit-badge-return { background: #fee2e2; color: #991b1b; }
        .audit-badge-stock { background: #fef3c7; color: #92400e; }
        .audit-badge-expense { background: #ffedd5; color: #9a3412; }
        .audit-badge-supplier { background: #e0e7ff; color: #3730a3; }
        .audit-badge-settings { background: #f3e8ff; color: #6b21a8; }
        .audit-badge-system { background: #f1f5f9; color: #334155; }

        /* Color Preset Swatches */
        .color-swatch { width: 28px; height: 28px; border-radius: 50%; cursor: pointer; border: 2px solid #fff; box-shadow: 0 0 0 1px #cbd5e1; display: inline-block; transition: transform 0.15s; vertical-align: middle; }
        .color-swatch:hover { transform: scale(1.18); }

        /* Customer Profile Modal */
        .cust-profile-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 15px; }
        .cust-stat-box { background: var(--bg-body); border-radius: 8px; padding: 12px; text-align: center; border: 1px solid var(--border-color); }
        .cust-stat-val { font-size: 1.3em; font-weight: bold; color: var(--text-main); margin-top: 4px; }

    
        /* === 4 NEW FEATURES CSS === */


        /* Coupon Chips in POS */
        .coupon-chip {
            background: rgba(0, 123, 255, 0.08); border: 1px dashed var(--primary);
            color: var(--primary); padding: 3px 8px; border-radius: 6px; font-size: 0.75em;
            font-weight: 600; cursor: pointer; transition: all 0.15s; display: inline-flex;
            align-items: center; gap: 4px;
        }
        .coupon-chip:hover {
            background: var(--primary); color: white; border-style: solid;
        }

        /* Parked Bills Badge */
        .held-badge {
            background: #f59e0b; color: #78350f; font-weight: bold; border-radius: 12px;
            padding: 2px 7px; font-size: 0.75em; margin-left: 4px;
        }


        /* === 5 NEW FEATURES CSS === */
        /* Hotkeys Badge */
        .hotkeys-badge {
            background: rgba(0,123,255,0.1); border: 1px solid var(--primary); color: var(--primary);
            padding: 4px 10px; border-radius: 20px; font-size: 0.78em; font-weight: 700;
            cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.2s;
        }
        .hotkeys-badge:hover {
            background: var(--primary); color: white;
        }

        /* Artwork Thumbnail in Job Card */
        .jc-artwork-thumb {
            width: 40px; height: 40px; object-fit: cover; border-radius: 6px;
            border: 1px solid var(--border-color); cursor: pointer; transition: transform 0.15s;
        }
        .jc-artwork-thumb:hover { transform: scale(1.15); }

        /* Barcode Sheet Grid Preview */
        .barcode-sheet-grid-a4 {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px;
            padding: 8px; background: white; border: 1px solid #cbd5e1;
        }
        .barcode-label-box {
            border: 1px dashed #cbd5e1; padding: 4px; text-align: center;
            font-family: sans-serif; background: white; color: black;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            min-height: 85px; overflow: hidden;
        }

        /* === MOBILE PREVIEW & RESPONSIVE LAYOUT === */
        .mobile-topbar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            background: var(--bg-sidebar);
            color: #ffffff;
            padding: 10px 12px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.18);
            z-index: 9000;
            width: 100%;
            box-sizing: border-box;
        }
        .mobile-menu-btn {
            background: rgba(255,255,255,0.14);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 7px 11px;
            font-size: 1.15em;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .mobile-drawer-close {
            display: none;
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255,255,255,0.18);
            color: #fff;
            border: none;
            border-radius: 6px;
            width: 30px;
            height: 30px;
            font-size: 1em;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }
        #mobile-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            z-index: 9400;
            backdrop-filter: blur(2px);
        }
        #mobile-sidebar-backdrop.active { display: block; }
        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.08);
            z-index: 9100;
            justify-content: space-around;
            align-items: center;
            padding: 5px 4px;
            box-sizing: border-box;
        }
        .mobile-bottom-nav button {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 0.72em;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            padding: 4px 6px;
            border-radius: 8px;
            cursor: pointer;
            flex: 1;
            min-width: 0;
        }
        .mobile-bottom-nav button span.mob-icon { font-size: 1.35em; line-height: 1.1; }
        .mobile-bottom-nav button.active { color: var(--primary); background: rgba(0,123,255,0.08); }

        @media (max-width: 900px) {
            #main-app { flex-direction: column; }
            .mobile-topbar { display: flex; }
            .mobile-drawer-close { display: inline-flex; }
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100%;
                width: 270px;
                max-width: 82vw;
                z-index: 9500;
                transform: translateX(-100%);
                transition: transform 0.25s ease;
            }
            .sidebar.mobile-open { transform: translateX(0); }
            .main-content { width: 100%; padding: 12px; padding-bottom: 85px; }
            .billing-workspace { flex-direction: column; gap: 14px; }
            .billing-workspace > .container { min-width: 0 !important; width: 100% !important; flex: none !important; padding: 14px !important; }
            #dashboard-view > div[style*="display:flex"] > .container {
                flex: 1 1 100% !important;
                width: 100% !important;
                min-width: 0 !important;
                height: 240px !important;
            }
        }

        @media (max-width: 768px) {
            .mobile-bottom-nav { display: flex; }
            #calculator-widget { bottom: 68px !important; right: 12px !important; z-index: 9200 !important; }
            #calculator-widget > button { width: 46px !important; height: 46px !important; font-size: 18px !important; }
            .container { padding: 14px; margin-bottom: 14px; }
            .header { gap: 10px; margin-bottom: 14px; }
            .header h1 { font-size: 1.25em; }
            .metrics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
            .metric-card { padding: 12px; }
            .metric-card .value { font-size: 1.25em; word-break: break-word; }
            .modal-box, .modal-box-large { width: 96vw !important; max-width: 96vw !important; padding: 16px !important; max-height: 88dvh !important; }
            table.app-table th, table.app-table td { padding: 8px 9px; font-size: 0.82em; }
            #mobile-install-banner { margin: 6px 0 12px 0 !important; padding: 10px 12px !important; flex-wrap: wrap; gap: 8px; }
        }

        @media (max-width: 600px) {
            .login-box { padding: 24px 18px; width: 92vw; }
            .search-bar { min-width: 0 !important; flex: 1 1 100%; width: 100% !important; }
            .hotkeys-badge { display: none !important; }
            #posSearch { flex: 1 1 100% !important; min-width: 0 !important; }
            #posCategoryFilter { flex: 1 1 100%; }
            .products-grid { grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 8px; }
            .product-card { padding: 9px; }
            .modal-box div[style*="grid-template-columns: 1fr 1fr 1fr 1fr"],
            .modal-box div[style*="grid-template-columns:repeat(4, 1fr)"],
            .modal-box div[style*="grid-template-columns: repeat(4, 1fr)"] {
                grid-template-columns: repeat(2, 1fr) !important;
            }
            .modal-box div[style*="grid-template-columns: 1fr 1fr 1fr"],
            .modal-box div[style*="grid-template-columns:repeat(3, 1fr)"],
            .modal-box div[style*="grid-template-columns: 1fr 1fr"],
            .modal-box div[style*="grid-template-columns:1fr 1fr"],
            .container div[style*="grid-template-columns: 1fr 1fr"] {
                grid-template-columns: 1fr !important;
            }
            .btn { padding: 8px 12px; font-size: 0.84em; }
        }

    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>

    <div id="login-screen">
        <div class="login-box">
            <h1 style="color:var(--primary); margin-bottom:0; font-size: 3.5em;">BH</h1>
            <h2 style="margin-bottom: 5px;">Billing Hub</h2>
            <p style="color:#888; font-size:0.85em; margin-top:0;">Powered By Lamination Hub</p>
            <p style="color:#666; margin-bottom: 20px; margin-top: 15px;" id="login-status">Connecting to PHP Backend...</p>

            <input type="password" id="passInput" placeholder="Enter Admin or Staff PIN" onkeypress="if(event.key==='Enter') handleLogin()">
            <button class="btn btn-blue" id="loginBtn" style="width: 100%; padding: 15px;" onclick="handleLogin()">Unlock System</button>
        </div>
    </div>

    <div id="main-app">
        <div id="mobile-sidebar-backdrop" onclick="closeMobileSidebar()"></div>
        <div class="mobile-topbar">
            <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                <button type="button" class="mobile-menu-btn" onclick="toggleMobileSidebar()" aria-label="Open Navigation">☰</button>
                <div style="min-width:0;">
                    <div id="mobile-topbar-title" style="font-weight:700; font-size:1.05em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Billing Hub</div>
                    <div id="mobile-sync-pill" onclick="openCloudSyncDiagnosticsModal()" style="font-size:0.72em; color:#ffc107; cursor:pointer;">🟡 Connecting...</div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:6px; flex-shrink:0;">
                <button type="button" class="btn btn-blue" style="padding:6px 10px; font-size:0.8em;" onclick="switchTab('pos')">🧾 Bill</button>
                <button type="button" class="btn btn-dark" style="padding:6px 9px; font-size:0.8em; background:rgba(255,255,255,0.14);" onclick="toggleDarkMode()" title="Theme">🌙</button>
            </div>
        </div>
        <div class="sidebar">
            <div class="sidebar-header">
                <button type="button" class="mobile-drawer-close" onclick="closeMobileSidebar()" aria-label="Close Navigation">✕</button>
                <div class="profile-pic-container">
                    <img id="sidebar-img" src="https://via.placeholder.com/80" alt="Profile">
                </div>
                <h2 id="brand-name" style="margin-bottom: 2px;">Billing Hub</h2>
                <div style="font-size: 0.7em; color: #ccc; margin-bottom: 5px;">Powered By Lamination Hub</div>
                <p id="brand-city" style="font-size: 0.8em; opacity: 0.7; margin-top: 5px;">Kurebhar Branch</p>
                <div style="font-size: 0.8em; color: #4ade80; margin-top: 5px;">👤 <span id="logged-staff-name">Admin</span></div>
                
                <div style="display: flex; gap: 8px; margin-top: 12px;">
                    <button class="btn btn-dark" style="flex:1; padding:6px; font-size:0.75em; background:rgba(255,255,255,0.15);" onclick="toggleDarkMode()">🌙 Theme</button>
                    <button class="btn btn-danger" style="flex:1; padding:6px; font-size:0.75em;" onclick="lockScreen()">🔒 Lock</button>
                </div>
            </div>
            
            <div id="cloud-sync-status" onclick="openCloudSyncDiagnosticsModal()" title="Click to view Backend Sync Diagnostics & Reconnect" style="cursor:pointer; background:rgba(255,255,255,0.06); padding:8px 10px; border-radius:8px; border:1px solid rgba(255,255,255,0.12); margin-top:10px; transition:all 0.2s;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-size:0.75em; opacity:0.8;">Server Sync:</span>
                    <span id="sync-badge" style="font-size:0.7em; padding:2px 6px; border-radius:4px; background:#ffc107; color:#000; font-weight:bold;">Connecting</span>
                </div>
                <div id="sync-text" style="color: #ffc107; font-weight: bold; font-size:0.85em; margin-top:3px; word-break:break-all;">Connecting Server...</div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                    <small id="last-sync-time" style="color: #aaa; font-size: 0.72em;"></small>
                    <span id="sync-action-hint" style="font-size:0.72em; color:#60a5fa; text-decoration:underline;" onclick="event.stopPropagation(); reconnectCloudLive(true);">Reconnect ⚡</span>
                </div>
            </div>

            <ul class="nav-links">
                <li id="nav-dashboard" class="active" onclick="switchTab('dashboard')">📊 Dashboard</li>
                <li id="nav-pos" onclick="switchTab('pos')">🧾 New Bill</li>
                <li id="nav-jobcards" onclick="switchTab('jobcards')">🛠️ Job Cards</li>
                <li id="nav-orders" onclick="switchTab('orders')">📋 Customer Orders</li>
                <li id="nav-reseller-orders" onclick="switchTab('reseller-orders')">🤝 Reseller Orders</li>
                <li id="nav-quotations" onclick="switchTab('quotations')">📝 Quotations</li>
                <li id="nav-history" onclick="switchTab('history')">📜 Sales History</li>
                <li id="nav-inventory" onclick="switchTab('inventory')">📦 Inventory</li>
                <li id="nav-suppliers" onclick="switchTab('suppliers')">🚚 Suppliers & Ledger</li>
                <li id="nav-expenses" onclick="switchTab('expenses')">💸 Expenses</li>
                <li id="nav-customers" onclick="switchTab('customers')">👥 Customers</li>
                <li id="nav-resellers" onclick="switchTab('resellers')">🤝 Resellers</li>
                <li id="nav-reports" onclick="switchTab('reports')">📈 Reports & Analytics</li>
                <li id="nav-settings" onclick="switchTab('settings')">⚙️ Settings</li>
            </ul>
        </div>

        <div class="main-content">
            <!-- MOBILE PWA APP INSTALL BANNER -->
            <div id="mobile-install-banner" style="display:none; background:linear-gradient(135deg, #4f46e5, #06b6d4); color:white; padding:10px 16px; border-radius:8px; margin: 10px 15px; justify-content:space-between; align-items:center; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="font-size:1.5em;">📲</span>
                    <div>
                        <strong style="font-size:0.95em;">Install Billing Hub App on Mobile</strong>
                        <div style="font-size:0.8em; opacity:0.9;">Run full screen on your phone with instant Cloud Sync</div>
                    </div>
                </div>
                <div style="display:flex; gap:8px;">
                    <button class="btn btn-green" onclick="installPWAApp()" style="padding:6px 14px; font-weight:bold; font-size:0.85em; background:white; color:#4f46e5; border:none; cursor:pointer;">Install App</button>
                    <button onclick="dismissInstallBanner()" style="background:transparent; border:none; color:white; font-size:1.1em; cursor:pointer;">✕</button>
                </div>
            </div>
            <!-- 1. DASHBOARD VIEW -->
            <div id="dashboard-view" class="view-section active">
                <div class="header">
                    <div>
                        <h1 style="margin: 0;">Dashboard</h1>
                        <div id="live-datetime" style="font-size: 0.9em; color: var(--text-muted); margin-top: 5px; font-weight: bold;"></div>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button class="btn btn-blue" onclick="switchTab('pos')">🛒 New Bill (POS)</button>
                        <button class="btn btn-warning" onclick="openProfitModal()">📊 Daily Profit & Balances</button>
                    </div>
                </div>

                <div id="celebration-banner" class="alert-banner celebration" style="display: none;">
                    <div>
                        <strong>🎉 Today's Customer Celebrations!</strong>
                        <div id="celebration-list" style="font-size: 0.9em; margin-top: 4px;"></div>
                    </div>
                </div>

                <div id="low-stock-banner" class="alert-banner warning" style="display: none;">
                    <div>
                        <strong>⚠️ Low Stock Alert!</strong>
                        <div id="low-stock-list" style="font-size: 0.9em; margin-top: 4px;"></div>
                    </div>
                    <button class="btn btn-warning" onclick="openPurchaseStockModal()">📥 Reorder Items</button>
                </div>

                <h3 style="margin-bottom:12px; color:var(--text-muted);">Today's Snapshot (Daily P/L)</h3>
                <div class="metrics-grid">
                    <div class="metric-card success"><span>Gross Sales</span><p class="value" id="today-sales">₹0</p></div>
                    <div class="metric-card danger"><span>Expenses</span><p class="value" id="today-expenses">₹0</p></div>
                </div>
                
                <h3 style="margin-bottom:12px; color:var(--text-muted);">Periodic Reports</h3>
                <div class="metrics-grid">
                    <div class="metric-card" style="border-left-color: #17a2b8;"><h3>This Month Sales</h3><p class="value" id="month-sales">₹0</p></div>
                    <div class="metric-card" style="border-left-color: #6610f2;"><h3>This Year Sales</h3><p class="value" id="year-sales">₹0</p></div>
                </div>
                
                <div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom:25px;">
                    <div class="container" style="flex:2; height: 280px; padding: 15px; margin-bottom:0;">
                        <h4 style="margin-top:0; color:var(--text-muted);">7-Day Trend</h4>
                        <canvas id="salesChart"></canvas>
                    </div>
                    <div class="container" style="flex:1; height: 280px; padding: 15px; margin-bottom:0;">
                        <h4 style="margin-top:0; color:var(--text-muted);">Expense Breakdown</h4>
                        <canvas id="expensePieChart"></canvas>
                    </div>
                </div>

                <h3 style="margin-bottom:12px; color:var(--text-muted);">Lifetime Stats</h3>
                <div class="metrics-grid">
                    <div class="metric-card"><h3>All-time Revenue</h3><p class="value" id="dash-sales">₹0</p></div>
                    <div class="metric-card"><h3>Customer Base</h3><p class="value" id="dash-cust-count">0</p></div>
                </div>
            </div>

            <!-- 2. POS VIEW -->
            <div id="pos-view" class="view-section">
                <div class="billing-workspace">
                    <div class="container" style="flex: 2; min-width: 300px;">
                        <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                            <input type="text" id="posSearch" placeholder="🔍 Search or scan..." style="flex: 1; font-size: 1.1em; padding:10px; border:1px solid var(--border-color); border-radius:8px;" oninput="refreshDisplays()" onkeypress="if(event.key==='Enter') handleBarcodeScan(this.value)">
                            <select id="posCategoryFilter" style="padding:10px; border:1px solid var(--border-color); border-radius:8px;" onchange="refreshDisplays()">
                                <option value="All">All Categories</option>
                            </select>
                            <button class="btn btn-outline" id="btnTogglePosImg" onclick="togglePosImages()" style="padding:10px 14px; border:1px solid var(--border-color); border-radius:8px; background:var(--bg-card); cursor:pointer; font-weight:600;" title="Toggle Images on Cards">🖼️ Images: ON</button>
                            <button class="btn btn-outline hotkeys-badge" onclick="openHotkeysCheatSheetModal()" title="Cashier Keyboard Shortcuts (F1..F9, Esc)" style="padding:10px 12px; border:1px solid #6366f1; color:#6366f1; border-radius:8px; background:var(--bg-card); cursor:pointer; font-weight:600;">⌨️ Hotkeys (F1..F9)</button>
                            <button class="btn btn-warning" onclick="openQuickBill()">🖩 QUICK BILL</button>
                            <button class="btn btn-blue" onclick="openCameraScanner()">📷 Scan</button>
                        </div>
                        <div class="products-grid" id="posProductList"></div>
                    </div>
                    
                    <div class="container" style="flex: 1.2; min-width: 300px;">
                        <h2 style="margin-top:0;">Checkout</h2>
                        <div style="background: var(--bg-body); padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid var(--border-color);">
                            <label style="font-size: 0.8em; font-weight: bold; color: var(--text-muted);">ASSIGN CUSTOMER</label>
                            <div style="display: flex; gap: 8px; margin: 10px 0;">
                                <input type="text" id="custSearchInput" placeholder="Search name or phone..." style="flex: 1; padding: 8px;" oninput="filterCustomerDropdown()">
                                <select id="posCustTypeFilter" style="padding: 8px; border-radius: 4px;" onchange="filterCustomerDropdown()">
                                    <option value="All">All</option>
                                    <option value="Customer">Customer</option>
                                    <option value="Reseller">Reseller</option>
                                </select>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <select id="posCustomerSelect" style="flex: 1; padding: 10px;" onchange="updateCartPrices()"><option value="1">Walk-in</option></select>
                                <button class="btn btn-green" onclick="openCustomerModal('pos')">+</button>
                            </div>
                        </div>

                        <table class="app-table" style="margin-bottom: 10px; width: 100%;"><tbody id="cartBody"></tbody></table>
                        
                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">SHIPPING (₹)</span>
                            <input type="number" id="posShipping" placeholder="0" style="width: 90px; padding: 6px; text-align: right;" oninput="updateCart()" min="0">
                        </div>

                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">TAX (%)</span>
                            <input type="number" id="posTax" placeholder="Auto" style="width: 90px; padding: 6px; text-align: right;" oninput="updateCart()" min="0">
                        </div>

                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">DISCOUNT</span>
                            <div style="display:flex; gap:5px;">
                                <input type="number" id="posDiscount" placeholder="0" style="width: 55px; padding: 6px; text-align: right;" oninput="updateCart()" min="0">
                                <select id="posDiscountType" style="padding: 6px;" onchange="updateCart()">
                                    <option value="flat">₹</option>
                                    <option value="percent">%</option>
                                </select>
                            </div>
                        </div>
                        <!-- DISCOUNT COUPON PROMO CODE ROW -->
                        <div style="background:var(--bg-body); border-radius:8px; padding:10px; margin: 10px 0; border: 1px dashed var(--border-color);">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <span style="font-size:0.8em; font-weight:bold; color:var(--text-muted);"><i class="fa fa-tag"></i> PROMO / COUPON CODE</span>
                                <span style="font-size:0.75em; color:var(--primary); cursor:pointer; font-weight:600;" onclick="openCouponsModal()">⚙️ Manage Coupons</span>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <input type="text" id="posCouponInput" placeholder="Enter coupon code..." style="flex:1; padding:7px; font-size:0.85em; text-transform:uppercase; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-card); color:var(--text-main);" onkeypress="if(event.key==='Enter') applyCoupon()">
                                <button type="button" class="btn btn-blue" style="padding:7px 12px; font-size:0.8em;" onclick="applyCoupon()">Apply</button>
                            </div>
                            <div id="appliedCouponBadge" style="display:none; margin-top:6px; font-size:0.82em; color:var(--success); font-weight:bold; background:rgba(40,167,69,0.1); padding:4px 8px; border-radius:4px; align-items:center; justify-content:space-between;">
                                <span id="appliedCouponText">🏷️ Code applied</span>
                                <span style="cursor:pointer; color:var(--danger); margin-left:8px;" onclick="removeAppliedCoupon()" title="Remove coupon">✕ Remove</span>
                            </div>
                            <div id="posCouponChips" style="display:flex; gap:5px; flex-wrap:wrap; margin-top:8px;"></div>
                        </div>
                        
                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">LOYALTY POINTS (<span id="availPoints">0</span> avail)</span>
                            <input type="number" id="posLoyalty" placeholder="0" style="width: 90px; padding: 6px; text-align: right;" oninput="updateCart()" min="0">
                        </div>
                        
                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">ADVANCE PAID (₹)</span>
                            <input type="number" id="posAdvance" placeholder="Full" style="width: 90px; padding: 6px; text-align: right;" oninput="updateCart()" min="0">
                        </div>

                        <div class="checkout-row">
                            <span style="font-weight: bold; color: var(--text-muted); font-size: 0.9em;">PAYMENT MODE</span>
                            <select id="posPayMode" style="width: 110px; padding: 6px;" onchange="handlePayModeChange()">
                                <option value="Cash">Cash</option>
                                <option value="UPI">UPI / QR</option>
                                <option value="Card">Card</option>
                                <option value="Split">Split (Cash+UPI)</option>
                            </select>
                        </div>


                        <div id="posSplitInputsRow" style="display:none; background:var(--bg-body); padding:10px 12px; border-radius:8px; margin: 8px 0; border: 1px solid var(--border-color);">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                                <span style="font-size:0.8em; font-weight:bold; color:var(--text-muted);"><i class="fa fa-wallet"></i> SPLIT PAYMENT AMOUNTS:</span>
                                <small id="splitBalanceHelper" style="font-size:0.75em; color:var(--primary); font-weight:bold;">Auto-balances to Total</small>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <div style="flex:1;">
                                    <label style="font-size:0.75em; color:var(--text-muted); font-weight:bold;">💵 Cash (₹)</label>
                                    <input type="number" id="posSplitCash" placeholder="0" style="width:100%; padding:6px; font-size:0.9em; font-weight:bold; text-align:right; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-card); color:var(--text-main);" oninput="calcSplitUpiFromCash()">
                                </div>
                                <div style="flex:1;">
                                    <label style="font-size:0.75em; color:var(--text-muted); font-weight:bold;">📱 UPI / QR (₹)</label>
                                    <input type="number" id="posSplitUpi" placeholder="0" style="width:100%; padding:6px; font-size:0.9em; font-weight:bold; text-align:right; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-card); color:var(--text-main);" oninput="calcSplitCashFromUpi()">
                                </div>
                            </div>
                        </div>


                        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top:15px;">
                            <span>Total Payable:</span>
                            <span style="font-size: 1.5em; font-weight: 800; color: var(--primary);" id="grandTotal">₹0</span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top:5px;">
                            <span style="color:var(--danger); font-weight:bold;">Due Balance:</span>
                            <span style="font-size: 1.2em; font-weight: bold; color: var(--danger);" id="dueTotal">₹0</span>
                        </div>

                        <!-- HOLD / PARK BILL BAR -->
                        <div style="display:flex; gap:8px; margin-top:12px; margin-bottom:4px;">
                            <button type="button" class="btn btn-outline" style="flex:1; padding:9px; font-size:0.85em; border:1px solid #d97706; color:#d97706; background:transparent; font-weight:600; cursor:pointer;" onclick="holdCurrentBill()" title="Park current cart to attend another customer">⏸️ Hold Bill</button>
                            <button type="button" class="btn btn-dark" style="flex:1; padding:9px; font-size:0.85em; font-weight:600; cursor:pointer;" onclick="openHeldBillsModal()" title="View and resume parked bills">📑 Parked (<span id="heldBillsBadge">0</span>)</button>
                        </div>

                        <div style="display:flex; gap:10px; margin-top: 10px;">
                            <button class="btn btn-warning" style="flex: 1; padding: 12px;" onclick="saveQuotation()">📝 QUOTE</button>
                            <button class="btn btn-green" style="flex: 1.5; padding: 12px;" onclick="completeSale('text')">📱 SEND WA</button>
                            <button class="btn btn-blue" style="flex: 1.5; padding: 12px;" onclick="completeSale('print')">✓ PRINT</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NEW JOB CARDS VIEW -->
            <div id="jobcards-view" class="view-section">
                <div class="header">
                    <h1>Custom Orders (Job Cards)</h1>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchJobs" class="search-bar" placeholder="🔍 Search jobs..." oninput="refreshDisplays()">
                        <button class="btn btn-dark" onclick="openJobCardModal()">+ Create Job Card</button>
                    </div>
                </div>
                <div class="container" style="padding:0;">
                    <div class="table-wrap">
                        <table class="app-table">
                            <thead>
                                <tr><th>Job #</th><th>Exp. Date</th><th>Customer</th><th>Device / Item</th><th>Artwork</th><th>Notes</th><th>Status</th><th>Total</th><th>Due</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="jobCardTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 3. ADVANCED REPORTS VIEW -->
                        <!-- 3. REPORTS & BUSINESS INTELLIGENCE HUB -->
            <div id="reports-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">📈 Reports & Business Intelligence</h1>
                        <small style="color:var(--text-muted);">Tax filing, sales performance, fast/dead stock analytics & audit trails</small>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button class="btn btn-green" onclick="exportReportsCSV('sales')">📑 Export Sales (GST) CSV</button>
                        <button class="btn btn-danger" onclick="exportReportsCSV('expenses')">💸 Export Expenses CSV</button>
                    </div>
                </div>

                <!-- SUBNAV TABS -->
                <div class="subnav-tabs">
                    <button class="subnav-tab active" id="tab-rep-tax" onclick="switchReportSubTab('tax')">📑 Tax & CA Reports</button>
                    <button class="subnav-tab" id="tab-rep-top" onclick="switchReportSubTab('top')">🏆 Top Selling Products</button>
                    <button class="subnav-tab" id="tab-rep-comp" onclick="switchReportSubTab('comp')">📈 Sales Comparison</button>
                    <button class="subnav-tab" id="tab-rep-dead" onclick="switchReportSubTab('dead')">⚠️ Dead Stock Report</button>
                    <button class="subnav-tab" id="tab-rep-audit" onclick="switchReportSubTab('audit')">🛡️ Audit & Activity Trail</button>
                </div>

                <!-- 1. TAX & CA EXPORT PANEL -->
                <div id="rep-panel-tax" class="rep-panel">
                    <div class="container">
                        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                            <div>
                                <label style="font-size:0.85em; font-weight:bold; color:var(--text-muted);">From Date:</label><br>
                                <input type="date" id="repFromDate" style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                            </div>
                            <div>
                                <label style="font-size:0.85em; font-weight:bold; color:var(--text-muted);">To Date:</label><br>
                                <input type="date" id="repToDate" style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                            </div>
                            <div style="align-self: flex-end;">
                                <button class="btn btn-blue" onclick="generateReport()">🔍 Filter Report</button>
                                <button class="btn btn-gray" onclick="resetReportDates()">Clear Filter</button>
                            </div>
                        </div>
                    </div>

                    <div class="metrics-grid">
                        <div class="metric-card success"><h3>Filtered Sales</h3><p class="value" id="rep-total-sales">₹0.00</p></div>
                        <div class="metric-card" style="border-left-color: #17a2b8;"><h3>Total Tax (GST)</h3><p class="value" id="rep-total-tax">₹0.00</p></div>
                        <div class="metric-card danger"><h3>Total Expenses</h3><p class="value" id="rep-total-exp">₹0.00</p></div>
                        <div class="metric-card warning"><h3>Net Operating Profit</h3><p class="value" id="rep-net-profit">₹0.00</p></div>
                    </div>

                    <div class="container" style="padding:0;">
                        <div class="table-wrap">
                            <table class="app-table">
                                <thead>
                                    <tr><th>INV #</th><th>Date</th><th>Customer</th><th>Taxable Amt</th><th>CGST</th><th>SGST</th><th>Total Bill</th><th>Cashier</th></tr>
                                </thead>
                                <tbody id="reportTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 2. TOP SELLING PRODUCTS PANEL -->
                <div id="rep-panel-top" class="rep-panel" style="display:none;">
                    <div class="container">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="display:flex; gap:10px; align-items:center;">
                                <label style="font-weight:bold; font-size:0.9em; color:var(--text-muted);">Timeframe:</label>
                                <select id="topSellingPeriod" onchange="renderTopSellingProducts()" style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                                    <option value="today">Today</option>
                                    <option value="7days">Last 7 Days</option>
                                    <option value="30days" selected>Last 30 Days</option>
                                    <option value="thisMonth">This Month</option>
                                    <option value="all">All Time</option>
                                </select>
                            </div>
                            <button class="btn btn-green" onclick="exportTopSellingCSV()">📥 Export Top Selling CSV</button>
                        </div>
                    </div>

                    <div class="metrics-grid">
                        <div class="metric-card success"><h3>Total Units Sold</h3><p class="value" id="top-units-count">0</p></div>
                        <div class="metric-card" style="border-left-color:#8b5cf6;"><h3>Total Revenue</h3><p class="value" id="top-revenue-amt">₹0.00</p></div>
                        <div class="metric-card warning"><h3>Gross Profit</h3><p class="value" id="top-profit-amt">₹0.00</p></div>
                        <div class="metric-card" style="border-left-color:#06b6d4;"><h3>Top Performer</h3><p class="value" id="top-star-prod" style="font-size:1.1em; line-height:1.2;">--</p></div>
                    </div>

                    <div class="container" style="padding:0;">
                        <div class="table-wrap">
                            <table class="app-table">
                                <thead>
                                    <tr>
                                        <th style="width:60px;">Rank</th>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>Units Sold</th>
                                        <th>Sales Revenue</th>
                                        <th>Est. Profit</th>
                                        <th>Margin</th>
                                        <th>Sales Share</th>
                                    </tr>
                                </thead>
                                <tbody id="topSellingTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 3. SALES COMPARISON PANEL -->
                <div id="rep-panel-comp" class="rep-panel" style="display:none;">
                    <div class="container">
                        <h3 style="margin-top:0;">📊 Period-Over-Period Sales Growth & Performance</h3>
                        <p style="font-size:0.85em; color:var(--text-muted); margin-bottom:15px;">Track business momentum and compare performance against previous periods.</p>
                        
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; margin-top:15px;">
                            <!-- Month over Month -->
                            <div class="container" style="margin:0; border:1px solid var(--border-color); background:var(--bg-card);">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                    <h4 style="margin:0;">📅 This Month vs Last Month</h4>
                                    <span id="comp-mom-badge" class="growth-badge-neutral">--</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">This Month Sales:</span>
                                    <strong id="comp-this-month" style="color:var(--primary);">₹0.00</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">Last Month Sales:</span>
                                    <strong id="comp-last-month">₹0.00</strong>
                                </div>
                                <hr style="border:none; border-top:1px dashed var(--border-color); margin:8px 0;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:0.85em;">
                                    <span style="color:var(--text-muted);">This Month Orders:</span>
                                    <span id="comp-this-orders">0</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; font-size:0.85em;">
                                    <span style="color:var(--text-muted);">Avg Order Value (AOV):</span>
                                    <span id="comp-this-aov">₹0.00</span>
                                </div>
                            </div>

                            <!-- Week over Week -->
                            <div class="container" style="margin:0; border:1px solid var(--border-color); background:var(--bg-card);">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                    <h4 style="margin:0;">📆 Last 7 Days vs Prior 7 Days</h4>
                                    <span id="comp-wow-badge" class="growth-badge-neutral">--</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">Last 7 Days Sales:</span>
                                    <strong id="comp-this-week" style="color:var(--primary);">₹0.00</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">Prior 7 Days Sales:</span>
                                    <strong id="comp-last-week">₹0.00</strong>
                                </div>
                                <hr style="border:none; border-top:1px dashed var(--border-color); margin:8px 0;">
                                <div style="display:flex; justify-content:space-between; font-size:0.85em;">
                                    <span style="color:var(--text-muted);">7-Day Orders Count:</span>
                                    <span id="comp-week-orders">0</span>
                                </div>
                            </div>

                            <!-- Today vs Yesterday -->
                            <div class="container" style="margin:0; border:1px solid var(--border-color); background:var(--bg-card);">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                    <h4 style="margin:0;">⏰ Today vs Yesterday</h4>
                                    <span id="comp-today-badge" class="growth-badge-neutral">--</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">Today's Sales:</span>
                                    <strong id="comp-today-sales" style="color:var(--primary);">₹0.00</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9em;">
                                    <span style="color:var(--text-muted);">Yesterday's Sales:</span>
                                    <strong id="comp-yest-sales">₹0.00</strong>
                                </div>
                                <hr style="border:none; border-top:1px dashed var(--border-color); margin:8px 0;">
                                <div style="display:flex; justify-content:space-between; font-size:0.85em;">
                                    <span style="color:var(--text-muted);">Bills Processed Today:</span>
                                    <span id="comp-today-bills">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. DEAD STOCK REPORT PANEL -->
                <div id="rep-panel-dead" class="rep-panel" style="display:none;">
                    <div class="container">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="display:flex; gap:10px; align-items:center;">
                                <label style="font-weight:bold; font-size:0.9em; color:var(--text-muted);">Inactivity Threshold:</label>
                                <select id="deadStockDaysFilter" onchange="renderDeadStockReport()" style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                                    <option value="30">No Sales in 30+ Days</option>
                                    <option value="60" selected>No Sales in 60+ Days</option>
                                    <option value="90">No Sales in 90+ Days</option>
                                    <option value="never">Never Sold (Zero Lifetime Sales)</option>
                                </select>
                            </div>
                            <button class="btn btn-green" onclick="exportDeadStockCSV()">📥 Export Dead Stock CSV</button>
                        </div>
                    </div>

                    <div class="metrics-grid">
                        <div class="metric-card danger"><h3>Dead Stock Items</h3><p class="value" id="dead-items-count">0</p></div>
                        <div class="metric-card warning"><h3>Idle Units Sitting</h3><p class="value" id="dead-units-count">0</p></div>
                        <div class="metric-card danger" style="border-left-color:#e11d48;"><h3>🔒 Locked Capital</h3><p class="value" id="dead-capital-locked">₹0.00</p></div>
                    </div>

                    <div class="container" style="padding:0;">
                        <div class="table-wrap">
                            <table class="app-table">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>Stock on Hand</th>
                                        <th>Cost Price (₹)</th>
                                        <th>Selling Price (₹)</th>
                                        <th>Locked Capital (₹)</th>
                                        <th>Last Sold</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="deadStockTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 5. AUDIT & ACTIVITY TRAIL PANEL -->
                <div id="rep-panel-audit" class="rep-panel" style="display:none;">
                    <div class="container">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                                <input type="text" id="auditSearchInput" placeholder="🔍 Search staff, action, invoice..." style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main); min-width:220px;" oninput="renderAuditLogs()">
                                <select id="auditActionFilter" onchange="renderAuditLogs()" style="padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                                    <option value="All">All Actions</option>
                                    <option value="BILL_CREATED">Bill Generated</option>
                                    <option value="CREDIT_NOTE">Return / Credit Note</option>
                                    <option value="SALE_DELETED">Bill Deleted</option>
                                    <option value="PRODUCT_SAVED">Product Added/Updated</option>
                                    <option value="STOCK_UPDATE">Stock Adjustment</option>
                                    <option value="EXPENSE">Expense Added</option>
                                    <option value="SUPPLIER">Supplier Activity</option>
                                    <option value="SETTINGS">Settings Changed</option>
                                </select>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <button class="btn btn-green" onclick="exportAuditLogCSV()">📥 Export Audit CSV</button>
                                <button class="btn btn-danger" onclick="clearAuditLogs()">🗑️ Clear Logs</button>
                            </div>
                        </div>
                    </div>

                    <div class="container" style="padding:0;">
                        <div class="table-wrap">
                            <table class="app-table">
                                <thead>
                                    <tr>
                                        <th style="width:160px;">Timestamp</th>
                                        <th style="width:120px;">Staff</th>
                                        <th style="width:140px;">Action</th>
                                        <th>Description & Details</th>
                                    </tr>
                                </thead>
                                <tbody id="auditTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>


            <!-- 4. INVENTORY VIEW (WITH SEARCH & BUYING PRODUCT IMPORT) -->
            <div id="inventory-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">Inventory Management</h1>
                        <small id="inv-count-badge" style="color:var(--text-muted); font-weight:600;">Loading stock...</small>
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <button class="btn btn-blue" onclick="autoGenerateAllBarcodes()" style="background:#4f46e5; color:white; font-weight:700; border:none; box-shadow:0 2px 4px rgba(79,70,229,0.25);" title="Auto-generate Barcode / SKU for all products in 1 click">⚡ Auto Barcode / SKU (All)</button>
                        <button class="btn btn-warning" onclick="openBarcodeSheetModal()" style="font-weight:700;">🏷️ Barcode Stickers</button>
                        <button class="btn btn-warning" onclick="openCategoryModal()">🏷️ Categories</button>
                        <button class="btn btn-dark" onclick="openCSVModal()">📄 Import Products</button>
                        <button class="btn btn-blue" style="background:#0284c7; color:white;" onclick="openBuyingCSVModal()">📥 Upload Buying Stock</button>
                        <button class="btn btn-blue" onclick="openBulkModal()">🔄 Bulk</button>
                        <button class="btn btn-success" style="background:#10b981; border:none; color:white;" onclick="openPurchaseStockModal()">+ Log Purchase</button>
                        <button class="btn btn-green" onclick="openProductModal()">+ Add Product</button>
                    </div>
                </div>

                <!-- INVENTORY SEARCH & FILTER TOOLBAR -->
                <div class="container" style="padding: 12px 18px; margin-bottom: 16px;">
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <div style="flex: 2; min-width: 220px;">
                            <input type="text" id="searchInventory" class="search-bar" style="width:100%; box-sizing:border-box;" placeholder="🔍 Search product name, barcode, brand, supplier..." oninput="refreshDisplays()">
                        </div>
                        <div style="min-width: 150px;">
                            <select id="filterInventoryCategory" class="search-bar" style="width:100%;" onchange="refreshDisplays()">
                                <option value="All">All Categories</option>
                            </select>
                        </div>
                        <div style="min-width: 150px;">
                            <select id="filterInventorySupplier" class="search-bar" style="width:100%;" onchange="refreshDisplays()">
                                <option value="All">All Suppliers</option>
                            </select>
                        </div>
                        <div style="min-width: 140px;">
                            <select id="filterInventoryStock" class="search-bar" style="width:100%;" onchange="refreshDisplays()">
                                <option value="All">All Stock Levels</option>
                                <option value="in">In Stock (> 0)</option>
                                <option value="low">Low Stock (≤ 5)</option>
                                <option value="out">Out of Stock (0)</option>
                            </select>
                        </div>
                        <button class="btn btn-gray" onclick="clearInventorySearch()">✕ Reset</button>
                    </div>
                </div>

                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>Item Name</th><th>Category / Brand</th><th>Supplier</th><th>Buy / Sell Price</th><th>Stock</th><th>Action</th></tr></thead><tbody id="inventoryTableBody"></tbody></table></div></div>
            </div>

            <!-- 5. SUPPLIERS VIEW (WITH PURCHASE, PAY & BALANCE METRICS) -->
            <div id="suppliers-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">Supplier Contacts & Ledger</h1>
                        <small style="color:var(--text-muted);">Track purchase bills, payments made and balance left</small>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchSuppliers" class="search-bar" placeholder="🔍 Search suppliers..." oninput="refreshDisplays()">
                        <button class="btn btn-green" onclick="openSupplierPurchaseModal()">📥 + Log Purchase Bill</button>
                        <button class="btn btn-dark" onclick="openSupplierModal()">+ Add Supplier</button>
                    </div>
                </div>

                <div class="metrics-grid">
                    <div class="metric-card" style="border-left-color: #17a2b8;"><h3>Total Purchases (Bought)</h3><p class="value" id="sup-metric-bought">₹0.00</p></div>
                    <div class="metric-card success"><h3>Total Amount Paid</h3><p class="value" id="sup-metric-paid">₹0.00</p></div>
                    <div class="metric-card danger"><h3>Balance Left (Total Due)</h3><p class="value" id="sup-metric-due">₹0.00</p></div>
                </div>

                <div class="container" style="padding:0;">
                    <div class="table-wrap">
                        <table class="app-table">
                            <thead><tr><th>Supplier & Company</th><th>Contact Info</th><th>Total Purchases</th><th>Total Paid</th><th>Balance Left</th><th>Actions</th></tr></thead>
                            <tbody id="supplierTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 6. EXPENSES VIEW -->
            <div id="expenses-view" class="view-section">
                <div class="header"><h1>Expense Tracker</h1><button class="btn btn-danger" onclick="openExpenseModal()">+ Log Expense</button></div>
                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th>Receipt</th><th>Action</th></tr></thead><tbody id="expenseTableBody"></tbody></table></div></div>
            </div>

            <!-- 7. CUSTOMER ORDERS VIEW (RETAIL ONLY - RESELLER ORDERS EXCLUDED) -->
            <div id="orders-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">Customer Orders</h1>
                        <small style="color:var(--text-muted);">Retail Customer Orders (Reseller orders managed in Reseller Orders section)</small>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchOrders" class="search-bar" placeholder="🔍 Search customer orders..." oninput="refreshDisplays()">
                        <select id="filterOrderStatus" class="search-bar" style="width: auto;" onchange="refreshDisplays()">
                            <option value="All">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="Ready">Ready</option>
                            <option value="Delivered">Delivered</option>
                        </select>
                        <button class="btn btn-warning" onclick="switchTab('reseller-orders')">🤝 Go to Reseller Orders ➔</button>
                    </div>
                </div>
                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Items</th><th>Status</th><th>Total</th><th>Advance Paid</th><th>Pending Amount</th><th>Actions</th></tr></thead><tbody id="orderTableBody"></tbody></table></div></div>
            </div>

            <!-- 7B. DEDICATED RESELLER ORDERS VIEW -->
            <div id="reseller-orders-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">Reseller Orders</h1>
                        <small style="color:var(--text-muted);">B2B Reseller Orders, Deliveries & Due Balances</small>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchResellerOrders" class="search-bar" placeholder="🔍 Search reseller order..." oninput="refreshDisplays()">
                        <select id="filterResellerOrderStatus" class="search-bar" style="width: auto;" onchange="refreshDisplays()">
                            <option value="All">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="Ready">Ready</option>
                            <option value="Delivered">Delivered</option>
                        </select>
                        <button class="btn btn-blue" onclick="switchTab('orders')">📋 Go to Customer Orders ➔</button>
                    </div>
                </div>

                <div class="metrics-grid">
                    <div class="metric-card success"><h3>Reseller Total Value</h3><p class="value" id="ro-tot-sales">₹0.00</p></div>
                    <div class="metric-card warning"><h3>Active Reseller Orders</h3><p class="value" id="ro-active-count">0</p></div>
                    <div class="metric-card danger"><h3>Total Reseller Due</h3><p class="value" id="ro-tot-due">₹0.00</p></div>
                </div>

                <div class="container" style="padding:0;">
                    <div class="table-wrap">
                        <table class="app-table">
                            <thead>
                                <tr><th>Order ID</th><th>Date</th><th>Reseller</th><th>Items</th><th>Status</th><th>Total Bill</th><th>Advance Paid</th><th>Pending Due</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="resellerOrderTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 8. HISTORY VIEW -->
            <div id="history-view" class="view-section">
                <div class="header">
                    <div style="display:flex; justify-content:space-between; align-items:center; width:100%; flex-wrap:wrap; gap:10px;">
                        <h1 style="margin:0;">Sales Records</h1>
                        <button class="btn btn-warning" onclick="openCreditNotesList()">📑 Credit Notes / Returns</button>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchHistory" class="search-bar" placeholder="🔍 Search invoice, name or date..." oninput="refreshDisplays()">
                        <select id="filterHistoryType" onchange="refreshDisplays()" class="search-bar" style="width: auto;">
                            <option value="All">All Types</option>
                            <option value="Customer">Customers</option>
                            <option value="Reseller">Resellers</option>
                        </select>
                    </div>
                </div>
                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>INV #</th><th>Date</th><th>Customer</th><th>Items</th><th>Total Bill</th><th>Due</th><th>Cashier</th><th>Actions</th></tr></thead><tbody id="historyTableBody"></tbody></table></div></div>
            </div>

            <!-- 9. QUOTATIONS VIEW -->
            <div id="quotations-view" class="view-section">
                <div class="header"><h1>Saved Quotations</h1></div>
                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>QUOTE #</th><th>Date</th><th>Customer</th><th>Tax</th><th>Total Amt</th><th>Actions</th></tr></thead><tbody id="quotationTableBody"></tbody></table></div></div>
            </div>
            
            <!-- 10. CUSTOMERS VIEW -->
            <div id="customers-view" class="view-section">
                <div class="header">
                    <h1>Customer Directory</h1>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchCustomersTable" class="search-bar" placeholder="🔍 Search customers..." oninput="refreshDisplays()">
                        <select id="filterCustomerTableType" onchange="refreshDisplays()" class="search-bar" style="width: auto;">
                            <option value="All">All Types</option>
                            <option value="Customer">Customers</option>
                            <option value="Reseller">Resellers</option>
                        </select>
                        <button class="btn btn-danger" onclick="openDueRemindersModal('Customer')" style="font-weight:bold;">💰 Due Reminders</button>
                        <button class="btn btn-green" onclick="openFestivalGreetingModal()">🎉 Festival Greetings</button>
                        <button class="btn btn-blue" onclick="openBroadcastModal()">📢 Send Promo</button>
                        <button class="btn btn-dark" onclick="openCustomerModal('list')">+ Add New Customer</button>
                    </div>
                </div>
                <div class="container" style="padding:0;"><div class="table-wrap"><table class="app-table"><thead><tr><th>Name</th><th>Phone</th><th>DOB / Anniversary</th><th>Points</th><th>Total Spent</th><th>Due Amt</th><th>Actions</th></tr></thead><tbody id="customerTableBody"></tbody></table></div></div>
            </div>

            <!-- 11. RESELLERS VIEW -->
            <div id="resellers-view" class="view-section">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">Reseller Directory</h1>
                        <small style="color:var(--text-muted);">Manage B2B Resellers and custom wholesale pricing</small>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="searchResellersTable" class="search-bar" placeholder="🔍 Search resellers..." oninput="refreshDisplays()">
                        <button class="btn btn-danger" onclick="openDueRemindersModal('Reseller')" style="font-weight:bold;">💰 Reseller Dues</button>
                        <button class="btn btn-blue" onclick="switchTab('reseller-orders')">📦 View Reseller Orders</button>
                        <button class="btn btn-dark" onclick="openCustomerModal('list'); document.getElementById('cType').value = 'Reseller';">+ Add New Reseller</button>
                    </div>
                </div>
                <div class="container" style="padding:0;">
                    <div class="table-wrap">
                        <table class="app-table">
                            <thead>
                                <tr><th>Name</th><th>Phone</th><th>Total Bought</th><th>Due Amt</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="resellerTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 12. SETTINGS VIEW -->
            <div id="settings-view" class="view-section">
                <div class="header">
                    <h1>Settings</h1>
                    <button class="btn btn-warning" onclick="switchTab('reports')" style="font-weight:bold; font-size: 1em;">📈 Open Tax & CA Reports</button>
                </div>
                
                <div class="container">
                    <h3>👥 Staff & Multi-Cashier Management</h3>
                    <p style="font-size: 0.85em; color: var(--text-muted); margin-bottom: 15px;">Create separate PINs for your employees. Their name will be stamped on bills they process.</p>
                    <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                        <input type="text" id="newStaffName" placeholder="Staff Name (e.g. Rahul)" style="flex: 1; min-width: 150px;">
                        <input type="password" id="newStaffPin" placeholder="4-digit PIN" style="width: 130px; flex: 0 1 130px;">
                        <button class="btn btn-blue" onclick="addNewStaffMember()">+ Add Staff</button>
                    </div>
                    <div id="staffListContainer" style="border: 1px solid var(--border-color); border-radius: 8px; padding: 10px; max-height: 150px; overflow-y: auto;"></div>

                    <!-- STAFF PERMISSION MATRIX (SECURITY & ROLES) -->
                    <div style="margin-top:15px; background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <h4 style="margin:0; font-size:0.95em; color:var(--primary);"><i class="fa fa-shield-alt"></i> Staff Role Permission Matrix (Security & Controls)</h4>
                            <small style="color:var(--text-muted);">Enforced when cashier logs in with staff PIN</small>
                        </div>
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:10px; font-size:0.88em; margin-bottom:10px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" id="set-staff-hide-cost" checked>
                                <span>Hide Purchase Cost & Profit Margins</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" id="set-staff-disallow-del" checked>
                                <span>Disallow Deleting Bills (Requires Admin PIN)</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" id="set-staff-hide-suppliers" checked>
                                <span>Hide Supplier Purchases & Ledgers</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" id="set-staff-disallow-price-edit" checked>
                                <span>Disallow Direct Price Editing in Checkout</span>
                            </label>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px; font-size:0.88em; border-top:1px dashed var(--border-color); padding-top:8px;">
                            <span>Max Discount Allowed for Staff without Admin Authorization:</span>
                            <div style="display:inline-flex; align-items:center; gap:4px;">
                                <input type="number" id="set-staff-max-disc" value="10" min="0" max="100" style="width:65px; padding:4px; text-align:right;">
                                <b>%</b>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="container">
                    <h3>🔐 System & Printers</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label>Printer Format</label>
                            <select id="set-printer">
                                <option value="A4">Standard A4 / PDF</option>
                                <option value="80mm">3-inch Thermal (80mm)</option>
                                <option value="58mm">2-inch Thermal (58mm)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Print Connection</label>
                            <select id="set-print-method">
                                <option value="browser">PC USB / Standard Browser Print</option>
                                <option value="mobile_pdf">Mobile (System Print / Save PDF)</option>
                                <option value="rawbt">Mobile Bluetooth (Requires RawBT App)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Receipt Language</label>
                            <select id="set-lang">
                                <option value="EN">English</option>
                                <option value="HI">Hindi (हिंदी)</option>
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-dark" onclick="signOut()">🚪 Sign Out Completely</button>
                </div>

                <div class="container">
                    <h3>🏢 Business Profile & Tax</h3>
                    
                    <div class="form-group">
                        <label>Business Logo (Appears on Bills)</label>
                        <input type="file" id="set-profile-pic" accept="image/png, image/jpeg, image/*" onchange="handleLogoUpload(event)">
                        <small style="color: var(--text-muted);">Upload your shop's logo (PNG or JPG). It will instantly appear on your next print bill.</small>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group"><label>Shop Name</label><input type="text" id="set-name"></div>
                        <div class="form-group"><label>GSTIN Number</label><input type="text" id="set-gst"></div>
                        <div class="form-group"><label>City/Branch</label><input type="text" id="set-city"></div>
                        <div class="form-group"><label>Contact Number</label><input type="text" id="set-phone"></div>
                        <div class="form-group"><label>Shop Email</label><input type="email" id="set-email" placeholder="e.g. contact@myshop.com"></div>
                        <div class="form-group"><label>UPI ID (For QR Payments)</label><input type="text" id="set-upi-id" placeholder="e.g. 9876543210@ybl"></div>
                        <div class="form-group"><label>Instagram ID</label><input type="text" id="set-instagram" placeholder="e.g. @laminationhub"></div>
                        
                        <div class="form-group">
                            <label>Default Tax Rate (%)</label>
                            <div style="display: flex; gap: 10px;">
                                <select id="tax-dropdown" onchange="handleTaxDropdown()" style="flex: 1;"></select>
                                <button id="btn-delete-tax" class="btn btn-danger" style="display: none;" onclick="deleteCustomTaxRate()" title="Delete this rate">🗑️</button>
                            </div>
                            <div style="display: flex; gap: 10px; margin-top: 8px;">
                                <input type="number" id="set-tax-rate" placeholder="Enter Custom %" style="display: none; flex: 1;">
                                <button id="btn-save-tax" class="btn btn-green" style="display: none;" onclick="saveCustomTaxRate()">Save</button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Tax Calculation Mode</label>
                            <select id="set-tax-mode">
                                <option value="EXCLUSIVE">Exclusive (Add to Bill)</option>
                                <option value="INCLUSIVE">Inclusive (Inside Price)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label>Full Address</label><textarea id="set-address" rows="2"></textarea></div>
                    <button class="btn btn-blue" onclick="saveShopSettings()">Update Settings</button>
                </div>
                
                
                <!-- GST INVOICE NUMBERING SYSTEM -->
                <div class="container">
                    <h3>🧾 GST Invoice Numbering Configuration</h3>
                    <p style="font-size: 0.85em; color: var(--text-muted); margin-bottom: 15px;">Setup legal sequential invoice numbering with customizable prefix, financial year, and padded sequence.</p>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display:flex; align-items:center; gap:8px; font-weight:bold; cursor:pointer;">
                            <input type="checkbox" id="set-gst-inv-enable" checked onchange="updateGstInvoicePreview()">
                            <span>Enable Sequential GST Invoice Numbering (e.g. INV/2026-27/0001)</span>
                        </label>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label>Invoice Prefix</label>
                            <input type="text" id="set-gst-inv-prefix" placeholder="INV" value="INV" oninput="updateGstInvoicePreview()">
                        </div>
                        <div class="form-group">
                            <label>Financial Year Format</label>
                            <select id="set-gst-inv-fy" onchange="updateGstInvoicePreview()">
                                <option value="AUTO" selected>Auto (e.g. 2026-27)</option>
                                <option value="SHORT">Short (e.g. 26-27)</option>
                                <option value="NONE">None (No FY in bill)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Separator</label>
                            <select id="set-gst-inv-sep" onchange="updateGstInvoicePreview()">
                                <option value="/" selected>Slash (/)</option>
                                <option value="-">Hyphen (-)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Next Sequence Number</label>
                            <input type="number" id="set-gst-inv-seq" value="1" min="1" oninput="updateGstInvoicePreview()">
                        </div>
                    </div>

                    <div style="background: var(--bg-body); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:0.9em; color:var(--text-muted);">Preview of Next Generated Invoice:</span>
                        <span id="gst-inv-preview" style="font-size:1.1em; font-weight:bold; color:var(--primary); font-family:monospace;">INV/2026-27/0001</span>
                    </div>
                </div>

                <!-- BILL & INVOICE CUSTOMIZATION -->
                <div class="container">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <h3 style="margin:0;">🎨 Bill & Invoice Customization</h3>
                        <button class="btn btn-warning" onclick="previewBillTemplate()" style="font-weight:bold;">👁️ Live Preview Bill</button>
                    </div>
                    <p style="font-size: 0.85em; color: var(--text-muted); margin-bottom: 15px;">Customize invoice header titles, print colors, visibility toggles, terms & conditions, and greetings.</p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label>Invoice Header Title</label>
                            <input type="text" id="set-inv-title" placeholder="TAX INVOICE" value="TAX INVOICE">
                        </div>
                        <div class="form-group">
                            <label>Template Layout Style</label>
                            <select id="set-inv-theme">
                                <option value="classic" selected>Classic Clean</option>
                                <option value="modern">Modern Navy Banner</option>
                                <option value="minimal">Minimalist Ink Saver (B&W)</option>
                                <option value="bold">Bold Accent Branded</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Accent Brand Color</label>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <input type="color" id="set-inv-color" value="#007bff" style="width:40px; height:36px; padding:2px; border-radius:6px; cursor:pointer;">
                                <div style="display:flex; gap:6px;">
                                    <span class="color-swatch" style="background:#007bff;" onclick="document.getElementById('set-inv-color').value='#007bff'" title="Royal Blue"></span>
                                    <span class="color-swatch" style="background:#1e293b;" onclick="document.getElementById('set-inv-color').value='#1e293b'" title="Slate Navy"></span>
                                    <span class="color-swatch" style="background:#16a34a;" onclick="document.getElementById('set-inv-color').value='#16a34a'" title="Forest Green"></span>
                                    <span class="color-swatch" style="background:#ea580c;" onclick="document.getElementById('set-inv-color').value='#ea580c'" title="Warm Orange"></span>
                                    <span class="color-swatch" style="background:#e11d48;" onclick="document.getElementById('set-inv-color').value='#e11d48'" title="Crimson Red"></span>
                                    <span class="color-swatch" style="background:#7c3aed;" onclick="document.getElementById('set-inv-color').value='#7c3aed'" title="Royal Violet"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 15px; background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color);">
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-logo" checked> Show Shop Logo</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-address" checked> Show Shop Address & Phone</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-gst" checked> Show GSTIN on Bill</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-qr" checked> Show UPI Payment QR</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-staff" checked> Show Cashier / Staff Name</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-due" checked> Show Customer Due Balance</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-terms" checked> Show Terms & Conditions Box</label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:0.88em; cursor:pointer;"><input type="checkbox" id="set-inv-show-footer" checked> Show Thank You Greeting</label>
                    </div>

                    <div class="form-group">
                        <label>Custom Terms & Conditions (Shown on Printed Bill)</label>
                        <textarea id="set-inv-terms" rows="3" style="width:100%; padding:8px; border-radius:6px; border:1px solid var(--border-color); font-family:monospace; font-size:0.85em;">1. Goods once sold will not be returned without original receipt.
2. Warranty claims as per manufacturer policy.
3. Custom printed/laminated items cannot be cancelled once processed.
4. Subject to local jurisdiction only.</textarea>
                    </div>

                    <div class="form-group">
                        <label>Footer Greeting / Thank You Note</label>
                        <input type="text" id="set-inv-footer" value="Thank you for your business! Have a great day! 🙏" style="width:100%;">
                    </div>
                </div>

                <!-- GOOGLE REVIEW & CUSTOMER FEEDBACK -->
                <div class="container">
                    <h3>⭐ Google Business Review & Feedback Collection</h3>
                    <p style="font-size: 0.85em; color: var(--text-muted); margin-bottom: 15px;">Collect genuine 5-star Google reviews from happy customers with 1-click WhatsApp invitations.</p>
                    
                    <div class="form-group">
                        <label>Google Business Review URL / Link</label>
                        <input type="text" id="set-google-review-url" placeholder="e.g. https://g.page/r/CbXx.../review or your Google Maps short link" style="width:100%;">
                        <small style="color:var(--text-muted);">Tip: Open Google Business Profile &gt; Get more reviews &gt; Copy short link and paste it here.</small>
                    </div>

                    <div class="form-group">
                        <label style="display:flex; align-items:center; gap:8px; font-weight:bold; cursor:pointer;">
                            <input type="checkbox" id="set-auto-review-wa" checked>
                            <span>Auto-append Google Review request link in WhatsApp invoice messages</span>
                        </label>
                    </div>
                </div>

                <div class="container">
                    
                <!-- DISCOUNT COUPONS MANAGEMENT -->
                <div class="container">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <h3 style="margin:0;">🏷️ Promotional Discount Coupons</h3>
                        <button class="btn btn-blue" onclick="openCouponsModal()">+ Create Coupon</button>
                    </div>
                    <p style="font-size: 0.85em; color: var(--text-muted); margin-bottom: 15px;">Create promotional discount vouchers (e.g. FLAT50, HOLI10, WELCOME) with min order value and expiry limits.</p>
                    <div id="settingsCouponsContainer" style="border:1px solid var(--border-color); border-radius:8px; padding:10px; max-height:160px; overflow-y:auto;"></div>
                </div>


                <!-- REAL-TIME PHP SERVER SYNC & MOBILE PAIRING -->
                <div class="container" style="border: 2px solid #4f46e5; border-radius:12px; background:rgba(79,70,229,0.02); padding:18px; margin-top:15px; margin-bottom:20px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div>
                            <h3 style="margin:0; color:#4f46e5;"><i class="fa fa-server"></i> Real-time PHP Server Sync (PC + Mobile)</h3>
                            <small style="color:var(--text-muted);">Share live inventory, billing, job cards & customer dues across PC and Mobile using your PHP backend.</small>
                        </div>
                        <span id="cloud-pill-status" style="background:#10b981; color:white; padding:4px 12px; border-radius:20px; font-size:0.8em; font-weight:bold;">🟢 Server Sync Active</span>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; background:var(--bg-body); padding:10px 14px; border-radius:8px; border:1px solid var(--border-color); margin-top:12px; flex-wrap:wrap; gap:10px;">
                        <div>
                            <strong style="font-size:0.9em; display:block;">PHP Backend Connection:</strong>
                            <span id="settings-google-status" style="font-size:0.85em; color:#10b981;">Connected to PHP Backend</span>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button class="btn btn-outline" onclick="openCloudSyncDiagnosticsModal()" style="padding:6px 14px; font-size:0.85em;">🔍 Sync Diagnostics</button>
                            <button class="btn btn-green" onclick="forceCloudRefresh()" style="padding:6px 14px; font-size:0.85em;">🔄 Sync Now</button>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:15px; margin-top:12px;">
                        <div style="background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color);">
                            <label style="font-weight:bold; font-size:0.85em; color:var(--text-muted); display:block; margin-bottom:6px;">SHOP SYNC KEY:</label>
                            <div style="display:flex; gap:8px;">
                                <input type="text" id="inputShopSyncKey" value="lamination_hub_kurebhar" style="flex:1; font-family:monospace; font-weight:bold; padding:8px; border:1px solid var(--border-color); border-radius:6px;">
                                <button class="btn btn-blue" onclick="saveCustomSyncKey()">Update Key</button>
                            </div>
                            <small style="color:var(--text-muted); display:block; margin-top:6px;">Both PC and Mobile devices using this key automatically share live data via PHP backend.</small>
                            <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
                                <button class="btn btn-outline" onclick="copyPairingLink()" style="font-size:0.85em; padding:6px 12px; border:1px solid #4f46e5; color:#4f46e5; cursor:pointer;">📋 Copy Mobile Sync Link</button>
                                <button class="btn btn-green" onclick="forceCloudRefresh()" style="font-size:0.85em; padding:6px 12px;">🔄 Force Sync Now</button>
                            </div>
                        </div>

                        <div style="background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color); text-align:center;">
                            <label style="font-weight:bold; font-size:0.85em; color:var(--text-muted); display:block; margin-bottom:6px;">📱 SCAN TO PAIR MOBILE PHONE:</label>
                            <div id="mobile-pair-qrcode" style="display:flex; justify-content:center; margin:8px 0;"></div>
                            <small id="mobile-pair-url-text" style="font-size:0.75em; color:var(--text-muted); word-break:break-all;"></small>
                        </div>
                    </div>
                </div>

                <h3>💾 Data & Sync (PHP Server + Local)</h3>
                    <div style="display: flex; gap: 15px; align-items: flex-end;">
                        <div class="form-group" style="flex:1; margin:0;"><label>Admin Password</label><input type="password" id="new-pass"></div>
                        <button class="btn btn-danger" onclick="updatePassword()">Update Admin Pass</button>
                    </div>
                    <hr style="margin:25px 0; border:none; border-top:1px solid var(--border-color);">
                    <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:space-between; align-items:center;">
                        <div style="display:flex; gap:10px; flex-wrap:wrap;">
                            <button class="btn btn-green" onclick="exportData()">⬇️ Export Backup</button>
                            <button class="btn btn-gray" onclick="document.getElementById('importFile').click()">⬆️ Restore Data</button>
                        </div>
                        <button class="btn btn-blue" onclick="forceCloudRefresh()">🔄 Manual Server Sync</button>
                    </div>
                    <input type="file" id="importFile" style="display: none;" onchange="importData(event)">
                </div>
            </div>
        </div>
        <nav class="mobile-bottom-nav" id="mobileBottomNav">
            <button type="button" id="mob-nav-dashboard" class="active" onclick="switchTab('dashboard')"><span class="mob-icon">📊</span><span>Home</span></button>
            <button type="button" id="mob-nav-pos" onclick="switchTab('pos')"><span class="mob-icon">🧾</span><span>New Bill</span></button>
            <button type="button" id="mob-nav-inventory" onclick="switchTab('inventory')"><span class="mob-icon">📦</span><span>Stock</span></button>
            <button type="button" id="mob-nav-suppliers" onclick="switchTab('suppliers')"><span class="mob-icon">🚚</span><span>Suppliers</span></button>
            <button type="button" id="mob-nav-more" onclick="toggleMobileSidebar()"><span class="mob-icon">☰</span><span>Menu</span></button>
        </nav>
    </div>

    <!-- MODALS SECTION -->
    <div id="customerModal" class="modal-bg">
        <div class="modal-box">
            <h3>Customer Info</h3>
            <div class="form-group"><label>Full Name</label><input type="text" id="cName"></div>
            <div class="form-group"><label>Phone</label><input type="text" id="cPhone"></div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Date of Birth</label><input type="date" id="cDob"></div>
                <div class="form-group"><label>Anniversary</label><input type="date" id="cAnniversary"></div>
            </div>
            <div class="form-group"><label>Type</label><select id="cType"><option value="Customer">Customer</option><option value="Reseller">Reseller</option></select></div>
            <button class="btn btn-green" style="width:100%" onclick="saveCustomer()">Save</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="jobCardModal" class="modal-bg">
        <div class="modal-box modal-box-large">
            <h3>Create Custom Job Card</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group"><label>Customer</label><select id="jcCustomer"></select></div>
                <div class="form-group"><label>Expected Delivery Date</label><input type="date" id="jcExpDate"></div>
                <div class="form-group"><label>Device / Item (e.g. iPhone 15)</label><input type="text" id="jcDevice" placeholder="What are we making?"></div>
                <div class="form-group"><label>Total Price (₹)</label><input type="number" id="jcTotal" oninput="calcJcDue()"></div>
                <div class="form-group" style="grid-column: span 2;"><label>Design Notes / Instructions</label><textarea id="jcNotes" rows="2" placeholder="e.g. Matte black skin, keep apple logo cut..."></textarea></div>
                <div class="form-group"><label>Advance Paid (₹)</label><input type="number" id="jcAdvance" oninput="calcJcDue()"></div>
                <div class="form-group"><label>Pending Due (₹)</label><input type="number" id="jcDue" disabled style="background:var(--border-color); font-weight:bold; color:red;"></div>

                <div class="form-group" style="grid-column: span 2; background:var(--bg-body); padding:10px 12px; border-radius:8px; border:1px dashed var(--border-color); margin-top:5px;">
                    <label style="font-weight:bold; font-size:0.9em;"><i class="fa fa-image"></i> Artwork / Custom Photo Attachment</label>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:4px;">
                        <input type="file" id="jcArtworkFile" accept="image/*" style="display:none;" onchange="handleJobArtworkUpload(event)">
                        <button type="button" class="btn btn-blue" style="padding:6px 12px; font-size:0.85em; white-space:nowrap;" onclick="document.getElementById('jcArtworkFile').click()">📁 Upload Design / Photo</button>
                        <input type="text" id="jcArtworkUrl" placeholder="Or paste image URL (http...)" style="flex:1; padding:6px; font-size:0.85em;" oninput="updateJobArtworkPreview()">
                        <button type="button" class="btn btn-gray" style="padding:6px 10px;" onclick="clearJobArtwork()">✕ Clear</button>
                    </div>
                    <div id="jcArtworkPreviewBox" style="display:none; margin-top:8px; display:flex; align-items:center; gap:10px;">
                        <img id="jcArtworkPreviewImg" src="" style="width:75px; height:75px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color);">
                        <small style="color:var(--text-muted);">Artwork ready. Machine operator can view and download full-resolution image from Job Cards table.</small>
                    </div>
                </div>

            </div>
            <button class="btn btn-blue" style="width:100%; margin-top:10px;" onclick="saveJobCard()">Save & Print Job Card</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="partialReturnModal" class="modal-bg">
        <div class="modal-box modal-box-large">
            <h3>Process Return / Exchange</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Select the items & quantities to return. Stock and ledger dues will be adjusted automatically.</p>
            <input type="hidden" id="returnSaleId">
            <div id="returnItemsContainer" style="max-height: 250px; overflow-y: auto; margin: 15px 0; border: 1px solid var(--border-color); border-radius: 8px;"></div>
            <div style="display:flex; justify-content:space-between; align-items:baseline; margin: 15px 0;">
                <span>Total Refund Amount:</span>
                <span id="returnRefundTotal" style="font-size:1.4em; font-weight:bold; color:var(--danger);">₹0.00</span>
            </div>
            
            <div class="form-group" style="margin: 10px 0;">
                <label style="font-size:0.85em; font-weight:bold;">Return Reason</label>
                <select id="returnReason" style="width:100%; padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                    <option value="Customer Return / Exchange">Customer Return / Exchange</option>
                    <option value="Defective / Damaged Item">Defective / Damaged Item</option>
                    <option value="Wrong Item / Size Delivered">Wrong Item / Size Delivered</option>
                    <option value="Customer Dissatisfied">Customer Dissatisfied</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-size:0.85em; font-weight:bold;">Settlement Method</label>
                <select id="returnSettlementMode" style="width:100%; padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                    <option value="Cash Refund">Cash Refund (Hand over cash)</option>
                    <option value="UPI Refund">UPI / Online Refund</option>
                    <option value="Deduct from Customer Due / Store Credit">Deduct from Due / Store Credit</option>
                </select>
            </div>
            <button class="btn btn-danger" style="width:100%" onclick="submitPartialReturn()">Confirm & Process Return</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="expenseModal" class="modal-bg">
        <div class="modal-box">
            <h3>Log Expense</h3>
            <div class="form-group">
                <label>Category</label>
                <select id="eCat">
                    <option value="Raw Materials">Raw Materials</option>
                    <option value="Rent">Rent</option>
                    <option value="Electricity">Electricity</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Tea & Refreshment">Tea & Refreshment</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group"><label>Description</label><input type="text" id="eDesc"></div>
            <div class="form-group"><label>Amount (₹)</label><input type="number" id="eAmt"></div>
            <div class="form-group">
                <label>Upload Receipt Photo (Optional)</label>
                <input type="file" id="eReceipt" accept="image/*" onchange="handleReceiptUpload(event)">
            </div>
            <button class="btn btn-danger" style="width:100%" onclick="saveExpense()">Save Expense</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="viewReceiptModal" class="modal-bg">
        <div class="modal-box" style="text-align: center;">
            <h3>Expense Receipt</h3>
            <img id="receiptPreviewImg" src="" style="max-width: 100%; max-height: 60vh; border-radius: 8px; margin: 10px 0;">
            <br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Close</button>
        </div>
    </div>

    <div id="purchaseStockModal" class="modal-bg">
        <div class="modal-box">
            <h3>Log Product Purchase (Inward Stock)</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Adds stock to inventory and records the bill to your Supplier's ledger automatically. <br><small style="color:var(--primary); font-weight:bold;">Tip: Enter negative quantity for a Purchase Return.</small></p>
            
            <div class="form-group">
                <label>Select Product</label>
                <input type="text" id="psProductSearch" placeholder="🔍 Quick search product..." style="width: 100%; padding: 8px; margin-bottom: 5px;" oninput="filterPurchaseProducts()">
                <select id="psProduct" onchange="loadPurchaseProductDetails()"></select>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Qty Bought</label><input type="number" id="psQty" step="0.01" oninput="calcPurchaseTotal()" placeholder="0"></div>
                <div class="form-group"><label>Buy Price / Unit (₹)</label><input type="number" id="psPrice" step="0.01" oninput="calcPurchaseTotal()" placeholder="0"></div>
            </div>
            
            <div class="form-group" style="background: var(--bg-body); padding: 12px; border-radius: 8px; border: 1px solid var(--border-color);">
                <label style="margin:0; font-size: 0.9em;">Total Bill Amount: <span id="psTotalStr" style="color:var(--primary); font-size:1.4em; float:right;">₹0.00</span></label>
                <div style="clear:both;"></div>
            </div>
            
            <div class="form-group">
                <label>Supplier (Optional - Adds to Ledger)</label>
                <select id="psSupplier"></select>
            </div>
            
            <button class="btn btn-blue" style="width:100%" onclick="savePurchaseStock()">Add to Inventory & Ledger</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <!-- NEW: UPLOAD BUYING PRODUCTS CSV MODAL -->
    <div id="buyingCSVModal" class="modal-bg">
        <div class="modal-box">
            <h3>📥 Upload Buying Products (Auto-Update Stock)</h3>
            <p style="font-size:0.85em; color:var(--text-muted); margin-bottom:12px;">Upload a CSV of purchased products. If the item already exists in inventory, its stock quantity will increase (added) and purchase rate updated. New products will be added automatically, and supplier balances updated.</p>
            
            <button class="btn btn-warning" style="width:100%; margin-bottom:15px; font-weight:bold;" onclick="downloadBuyingTemplate()">⬇️ Download Buying Template (CSV)</button>
            
            <div class="form-group">
                <label>Default Supplier (Optional override)</label>
                <select id="bsSupplier">
                    <option value="auto">Use Supplier Name from CSV</option>
                </select>
                <small style="color:var(--text-muted);">Leave as auto or pick one to apply to all imported rows.</small>
            </div>

            <div class="form-group">
                <label>Select Buying CSV File</label>
                <input type="file" id="bsFileInput" accept=".csv" style="padding:10px; border:1px dashed #ccc; width:100%; box-sizing:border-box;">
            </div>
            <button class="btn btn-blue" style="width:100%; font-size:1.1em; padding:12px;" onclick="processBuyingCSVImport()">⬆️ Upload & Auto-Update Inventory</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="csvModal" class="modal-bg">
        <div class="modal-box">
            <h3>Import Inventory (CSV)</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Upload a .csv file to bulk add or update products in inventory.</p>
            <button class="btn btn-warning" style="width:100%; margin-bottom:15px; font-weight:bold;" onclick="downloadCSVTemplate()">⬇️ Download Template</button>
            <div class="form-group">
                <label>Select CSV File</label>
                <input type="file" id="csvFileInput" accept=".csv" style="padding:10px; border:1px dashed #ccc; width:100%; box-sizing:border-box;">
            </div>
            <button class="btn btn-blue" style="width:100%; font-size:1.1em; padding:12px;" onclick="processCSVImport()">⬆️ Upload & Import</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <!-- ENHANCED DAILY PROFIT, BALANCES & DATE-WISE ANALYTICS MODAL -->
    <div id="profitModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="background: var(--bg-body); padding: 22px; max-width: 920px; width: 95vw; max-height: 88vh; overflow-y: auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <div>
                    <h2 style="margin: 0; font-size: 1.4em; display:flex; align-items:center; gap:8px;">📊 Daily Profit, Balances & Date-Wise Analytics</h2>
                    <small style="color:var(--text-muted);">Track daily net profit, drawer cash, and period-over-period date-wise financial analytics</small>
                </div>
                <span style="color:#999; cursor:pointer; font-size:1.6em; line-height:1;" onclick="closeModals()">✕</span>
            </div>

            <!-- MODAL SUBNAV TABS -->
            <div class="subnav-tabs" style="margin-bottom: 15px;">
                <button type="button" class="subnav-tab active" id="btn-pm-tab-day" onclick="switchProfitTab('day')">📅 Single Day P/L & Cash Drawer</button>
                <button type="button" class="subnav-tab" id="btn-pm-tab-analytics" onclick="switchProfitTab('analytics')">📈 Date-Wise Analytics & History Table</button>
            </div>

            <!-- VIEW 1: SINGLE DAY P/L & DRAWER VIEW -->
            <div id="pm-view-day">
                <!-- DATE SELECTION TOOLBAR -->
                <div style="background: var(--bg-card); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <label style="font-weight:bold; font-size:0.85em; color:var(--text-muted);">SELECT DATE:</label>
                        <input type="date" id="pm-date-picker" onchange="renderProfitForSelectedDate(this.value)" style="padding:6px 10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main); font-weight:bold;">
                        <button type="button" class="btn btn-blue" onclick="setProfitDateQuick('today')" style="padding:5px 10px; font-size:0.8em;">Today</button>
                        <button type="button" class="btn btn-gray" onclick="setProfitDateQuick('yesterday')" style="padding:5px 10px; font-size:0.8em;">Yesterday</button>
                    </div>
                    <div id="pm-date-display" style="font-size:0.95em; font-weight:bold; color:var(--primary);"></div>
                </div>

                <div class="form-group" style="background: var(--bg-card); padding: 14px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                    <label style="font-size:0.85em; font-weight:bold;">Opening Cash in Drawer for this Date (₹)</label>
                    <div style="display:flex; gap:10px; align-items:center; margin-top:4px;">
                        <input type="number" id="pm-opening" placeholder="0" value="0" oninput="calculateClosingBalance()" style="font-size: 1.1em; font-weight:bold; width: 100%; max-width: 180px;">
                        <small style="color:var(--text-muted);">Enter morning cash in till to calculate expected drawer closing cash for this day.</small>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; background: var(--bg-card); padding: 16px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Stock Valuation (Current at Cost):</span><span id="pm-open-stock" style="font-weight:bold;">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Gross Sales on Date:</span><span id="pm-tot-sales" style="font-weight:bold; color:var(--primary);">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Cost of Goods Sold (COGS):</span><span id="pm-cogs" style="font-weight:bold;">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Gross Product Margin:</span><span id="pm-gross-margin" style="font-weight:bold; color:var(--success);">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em;"><span style="color:var(--text-muted);">Discounts Given:</span><span id="pm-sell-disc">₹ 0.00</span></div>
                    </div>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Total Expenses on Date:</span><span id="pm-tot-exp" style="color:var(--danger); font-weight:bold;">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Shipping Charges:</span><span id="pm-sell-shipping">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em; margin-bottom: 8px;"><span style="color:var(--text-muted);">Returns / Refunds:</span><span id="pm-sell-ret" style="color:var(--danger);">₹ 0.00</span></div>
                        <div style="display:flex; justify-content:space-between; font-size: 0.9em;"><span style="color:var(--text-muted);">Pending Dues Created:</span><span id="pm-today-dues" style="color:red; font-weight:bold;">₹ 0.00</span></div>
                    </div>
                </div>

                <!-- PAYMENT COLLECTIONS BREAKDOWN -->
                <div style="background: var(--bg-card); padding: 14px 18px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                    <h4 style="margin:0 0 10px 0; font-size:0.85em; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.5px;">Inflow Payment Collections (On Date)</h4>
                    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:10px; text-align:center;">
                        <div style="padding:10px; background:var(--bg-body); border-radius:6px; border:1px solid var(--border-color);">
                            <small style="color:var(--text-muted);">💵 Cash Collected</small>
                            <div id="pm-cash-in" style="font-size:1.2em; font-weight:bold; color:var(--text-main); margin-top:4px;">₹ 0.00</div>
                        </div>
                        <div style="padding:10px; background:var(--bg-body); border-radius:6px; border:1px solid var(--border-color);">
                            <small style="color:var(--text-muted);">📱 UPI / QR Received</small>
                            <div id="pm-upi-in" style="font-size:1.2em; font-weight:bold; color:#10b981; margin-top:4px;">₹ 0.00</div>
                        </div>
                        <div style="padding:10px; background:var(--bg-body); border-radius:6px; border:1px solid var(--border-color);">
                            <small style="color:var(--text-muted);">💳 Card Collected</small>
                            <div id="pm-card-in" style="font-size:1.2em; font-weight:bold; color:#6366f1; margin-top:4px;">₹ 0.00</div>
                        </div>
                    </div>
                </div>

                <div style="background: var(--bg-card); padding: 18px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                    <div style="display:flex; justify-content:space-between; align-items: center; margin-bottom: 10px;">
                        <div>
                            <span style="font-size: 1.15em; font-weight: bold;">Net Day Profit (Operating Margin):</span><br>
                            <small style="color:var(--text-muted);">Sales - Product Cost - Expenses</small>
                        </div>
                        <span id="pm-net-profit" style="font-size: 1.4em; font-weight: 800; color: var(--success);">₹ 0.00</span>
                    </div>
                    <hr style="margin: 12px 0; border: none; border-top: 1px dashed var(--border-color);">
                    <div style="display:flex; justify-content:space-between; align-items: center;">
                        <div>
                            <span style="font-size: 1.1em; color: var(--text-muted); font-weight: bold;">Expected Drawer Cash (EOD):</span><br>
                            <small style="color:var(--text-muted);">Opening Cash + Cash Inflows - Cash Expenses</small>
                        </div>
                        <strong id="pm-closing-drawer" style="font-size: 1.5em; color: var(--primary);">₹ 0.00</strong>
                    </div>
                </div>

                <!-- ORDERS & EXPENSES BREAKDOWN FOR THE CHOSEN DATE -->
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div style="background: var(--bg-card); padding: 14px; border-radius: 8px; border: 1px solid var(--border-color);">
                        <h4 style="margin:0 0 8px 0; font-size:0.9em; display:flex; justify-content:space-between;">
                            <span>🧾 Bills Generated (<span id="pm-day-bills-count">0</span>)</span>
                            <span id="pm-day-bills-sum" style="color:var(--primary); font-weight:bold;">₹0.00</span>
                        </h4>
                        <div id="pm-day-bills-list" style="max-height:160px; overflow-y:auto; font-size:0.85em;"></div>
                    </div>
                    <div style="background: var(--bg-card); padding: 14px; border-radius: 8px; border: 1px solid var(--border-color);">
                        <h4 style="margin:0 0 8px 0; font-size:0.9em; display:flex; justify-content:space-between;">
                            <span>💸 Expenses Logged (<span id="pm-day-exp-count">0</span>)</span>
                            <span id="pm-day-exp-sum" style="color:var(--danger); font-weight:bold;">₹0.00</span>
                        </h4>
                        <div id="pm-day-exp-list" style="max-height:160px; overflow-y:auto; font-size:0.85em;"></div>
                    </div>
                </div>
            </div>

            <!-- VIEW 2: DATE-WISE ANALYTICS & HISTORY TABLE -->
            <div id="pm-view-analytics" style="display:none;">
                <div style="background: var(--bg-card); padding: 14px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <label style="font-weight:bold; font-size:0.85em; color:var(--text-muted);">PERIOD:</label>
                            <select id="pm-range-select" onchange="handleProfitRangeChange()" style="padding:6px 10px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main); font-weight:600;">
                                <option value="7days">Last 7 Days</option>
                                <option value="15days">Last 15 Days</option>
                                <option value="30days" selected>Last 30 Days</option>
                                <option value="thisMonth">This Month</option>
                                <option value="lastMonth">Last Month</option>
                                <option value="custom">Custom Date Range</option>
                            </select>
                            <div id="pm-custom-range-inputs" style="display:none; gap:6px; align-items:center;">
                                <input type="date" id="pm-range-from" style="padding:5px 8px; border-radius:6px; border:1px solid var(--border-color); font-size:0.85em;">
                                <span style="font-size:0.85em; color:var(--text-muted);">to</span>
                                <input type="date" id="pm-range-to" style="padding:5px 8px; border-radius:6px; border:1px solid var(--border-color); font-size:0.85em;">
                                <button type="button" class="btn btn-blue" onclick="renderDateWiseAnalytics()" style="padding:5px 10px; font-size:0.8em;">Apply</button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-green" onclick="exportDateWiseProfitCSV()" style="font-size:0.85em; padding:6px 12px;">📥 Export Date-Wise CSV</button>
                    </div>
                </div>

                <!-- AGGREGATE SUMMARY METRICS -->
                <div class="metrics-grid" style="margin-bottom: 15px;">
                    <div class="metric-card success" style="padding:12px;"><h3>Period Sales</h3><p class="value" id="pma-tot-sales" style="font-size:1.4em;">₹0.00</p></div>
                    <div class="metric-card" style="border-left-color: #6366f1; padding:12px;"><h3>Period COGS</h3><p class="value" id="pma-tot-cogs" style="font-size:1.4em;">₹0.00</p></div>
                    <div class="metric-card danger" style="padding:12px;"><h3>Period Expenses</h3><p class="value" id="pma-tot-exp" style="font-size:1.4em;">₹0.00</p></div>
                    <div class="metric-card warning" style="padding:12px;"><h3>Net Profit</h3><p class="value" id="pma-net-profit" style="font-size:1.4em;">₹0.00</p></div>
                </div>

                <div class="container" style="padding:0; margin:0;">
                    <div class="table-wrap" style="max-height:360px; overflow-y:auto;">
                        <table class="app-table" style="font-size:0.88em; margin:0;">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Bills</th>
                                    <th>Gross Sales</th>
                                    <th>Cost (COGS)</th>
                                    <th>Gross Margin</th>
                                    <th>Expenses</th>
                                    <th>Net Profit</th>
                                    <th>Margin %</th>
                                    <th>Inflow (Cash/UPI)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="pm-analytics-tbody"></tbody>
                            <tfoot id="pm-analytics-tfoot" style="background:var(--table-header); font-weight:bold; border-top:2px solid var(--border-color);"></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="quickBillModal" class="modal-bg">
        <div class="modal-box" style="width: 350px; max-width: 95vw; background: var(--bg-body); padding: 20px; border-radius: 16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px;">
                <h3 style="margin:0;">Fast Entry</h3>
                <span style="cursor:pointer; font-size:1.5em; line-height:1;" onclick="closeModals()">✕</span>
            </div>
            
            <div style="background: var(--bg-card); padding: 12px; border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 15px; text-align: right; min-height: 80px; display:flex; flex-direction:column; justify-content:space-between;">
                <div id="qb-expr" style="font-size: 1.1em; color: var(--text-muted); word-wrap: break-word; min-height: 24px;"></div>
                <div id="qb-total" style="font-size: 2.2em; font-weight: 700; color: var(--text-main);">0</div>
            </div>

            <style>
                .qb-btn { border: none; border-radius: 8px; font-size: 1.4em; font-weight: 600; cursor: pointer; padding: 12px 0; transition: 0.1s; display: flex; align-items: center; justify-content: center; }
                .qb-btn:active { transform: scale(0.95); }
                .qb-btn.num { background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-color); }
                .qb-btn.op-blue { background: #e0e7ff; color: #4338ca; }
                .qb-btn.op-org { background: #f97316; color: white; }
                .qb-btn.op-grn { background: #22c55e; color: white; }
                .qb-btn.op-red { background: #ef4444; color: white; }
            </style>

            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;">
                <button class="qb-btn op-red" onclick="qbClear()" style="font-size:1.1em;">AC</button>
                <button class="qb-btn op-blue" onclick="qbInput('(')">(</button>
                <button class="qb-btn op-blue" onclick="qbInput(')')">)</button>
                <button class="qb-btn op-blue" onclick="qbInput('%')">%</button>

                <button class="qb-btn num" onclick="qbInput('7')">7</button>
                <button class="qb-btn num" onclick="qbInput('8')">8</button>
                <button class="qb-btn num" onclick="qbInput('9')">9</button>
                <button class="qb-btn op-blue" onclick="qbInput('/')">÷</button>

                <button class="qb-btn num" onclick="qbInput('4')">4</button>
                <button class="qb-btn num" onclick="qbInput('5')">5</button>
                <button class="qb-btn num" onclick="qbInput('6')">6</button>
                <button class="qb-btn op-org" onclick="qbInput('*')">×</button>

                <button class="qb-btn num" onclick="qbInput('1')">1</button>
                <button class="qb-btn num" onclick="qbInput('2')">2</button>
                <button class="qb-btn num" onclick="qbInput('3')">3</button>
                <button class="qb-btn op-blue" onclick="qbInput('-')">-</button>

                <button class="qb-btn op-red" onclick="qbBackspace()">⌫</button>
                <button class="qb-btn num" onclick="qbInput('0')">0</button>
                <button class="qb-btn num" onclick="qbInput('.')">.</button>
                <button class="qb-btn op-grn" onclick="qbInput('+')">+</button>
            </div>
            
            <button id="qb-add-btn" class="btn btn-blue" style="width: 100%; margin-top: 15px; padding: 14px; font-weight:700;" onclick="addQuickBillToCart()">ADD TO CART ➔</button>
        </div>
    </div>

    <!-- UPGRADED SUPPLIER MODAL (WITH DIRECT EDIT OF TOTAL BOUGHT, TOTAL PAID & BALANCE LEFT) -->
    <div id="supplierModal" class="modal-bg">
        <div class="modal-box modal-box-large">
            <h3 id="supplierModalTitle">Add / Edit Supplier</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Supplier Name *</label><input type="text" id="supName"></div>
                <div class="form-group"><label>Company Name</label><input type="text" id="supCompany"></div>
                <div class="form-group"><label>Mobile Number *</label><input type="text" id="supMobile"></div>
                <div class="form-group"><label>WhatsApp Number</label><input type="text" id="supWa"></div>
                <div class="form-group"><label>Email</label><input type="email" id="supEmail"></div>
                <div class="form-group"><label>GSTIN</label><input type="text" id="supTax"></div>
                <div class="form-group"><label>Address</label><input type="text" id="supAddress"></div>
                <div class="form-group"><label>State</label><input type="text" id="supState"></div>
                
                <!-- FINANCIAL LEDGER UPDATE INPUTS -->
                <div class="form-group">
                    <label>Total Purchases / Bought (₹)</label>
                    <input type="number" id="supTotalBought" value="0" step="0.01" oninput="calcSupplierBalancePreview()">
                    <small style="color:var(--text-muted);">How much goods bought from supplier</small>
                </div>
                <div class="form-group">
                    <label>Total Amount Paid (₹)</label>
                    <input type="number" id="supTotalPaid" value="0" step="0.01" oninput="calcSupplierBalancePreview()">
                    <small style="color:var(--text-muted);">How much you have paid them</small>
                </div>
                <div class="form-group">
                    <label>Opening Balance (₹)</label>
                    <input type="number" id="supOpeningBalance" value="0" step="0.01" oninput="calcSupplierBalancePreview()">
                    <small style="color:var(--text-muted);">Starting due before using system</small>
                </div>
                <div class="form-group">
                    <label>Payment Terms</label>
                    <select id="supTerms">
                        <option value="Cash">Cash</option>
                        <option value="Credit">Credit</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank">Bank Transfer</option>
                    </select>
                </div>
                
                <div class="form-group" style="grid-column: span 2; background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color);">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-weight:bold;">Calculated Balance Left:</span>
                        <span id="supBalancePreview" style="font-size:1.3em; font-weight:800; color:var(--primary);">₹0.00</span>
                    </div>
                    <small style="color:var(--text-muted);">Formula: (Total Purchases - Total Paid) + Opening Balance</small>
                </div>

                <div class="form-group" style="grid-column: span 2;"><label>Notes / Remarks</label><textarea id="supNotes" rows="2"></textarea></div>
            </div>
            <button class="btn btn-dark" style="width:100%; margin-top: 15px;" onclick="saveSupplier()">Save Supplier & Ledger</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <!-- NEW: LOG PURCHASE FROM SUPPLIER MODAL -->
    <div id="supplierPurchaseModal" class="modal-bg">
        <div class="modal-box">
            <h3>📥 Log Purchase from Supplier</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Record an inward invoice or goods purchased. This automatically increases the supplier's Total Purchases and Balance Left.</p>
            <div class="form-group">
                <label>Select Supplier *</label>
                <select id="spBuy_supplierId"></select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Bill / Purchase Amount (₹) *</label><input type="number" id="spBuy_billAmount" step="0.01" placeholder="0.00"></div>
                <div class="form-group"><label>Invoice / Bill Ref #</label><input type="text" id="spBuy_billNo" placeholder="e.g. INV-1045"></div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Paid Now (₹)</label><input type="number" id="spBuy_paidNow" step="0.01" value="0"></div>
                <div class="form-group">
                    <label>Payment Mode</label>
                    <select id="spBuy_payMode">
                        <option value="Cash">Cash</option>
                        <option value="UPI">UPI / QR</option>
                        <option value="Bank">Bank Transfer</option>
                        <option value="Credit">Credit (Unpaid)</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>Description / Items</label><input type="text" id="spBuy_desc" placeholder="e.g. 50 rolls matte vinyl, accessories"></div>
            <button class="btn btn-green" style="width:100%" onclick="saveSupplierPurchaseBill()">Record Purchase Bill</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <!-- UPGRADED SUPPLIER PAYMENT MODAL -->
    <div id="supplierPaymentModal" class="modal-bg">
        <div class="modal-box">
            <h3>💸 Log Payment to Supplier</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Record payment made to settle supplier dues. Increases Total Paid and reduces Balance Left.</p>
            <input type="hidden" id="spId_payment">
            <div style="background:var(--bg-body); padding:10px; border-radius:6px; margin-bottom:12px; border:1px solid var(--border-color);">
                <div style="font-weight:bold;" id="spPay_supplierName">Supplier</div>
                <div style="font-size:0.9em; margin-top:4px;">Current Balance Left: <strong id="spPay_currentDue" style="color:red;">₹0.00</strong></div>
            </div>
            <div class="form-group"><label>Amount Paid (₹) *</label><input type="number" id="spAmountPaid" step="0.01" placeholder="Enter amount"></div>
            <div class="form-group">
                <label>Payment Mode</label>
                <select id="spPaymentMode">
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI / QR</option>
                    <option value="Bank">Bank Transfer</option>
                </select>
            </div>
            <div class="form-group"><label>Payment Note / Ref No.</label><input type="text" id="spPaymentNote" placeholder="e.g. Paid via GPay / Cheque"></div>
            <button type="button" class="btn btn-green" style="width:100%" onclick="saveSupplierPayment()">Record Payment</button><br><br>
            <button type="button" class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <!-- NEW: SUPPLIER STATEMENT / LEDGER MODAL -->
    <div id="supplierLedgerModal" class="modal-bg">
        <div class="modal-box modal-box-large">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <div>
                    <h3 style="margin:0;" id="slModalTitle">Supplier Ledger Statement</h3>
                    <small id="slModalSubtitle" style="color:var(--text-muted);"></small>
                </div>
                <span style="font-size:1.5em; cursor:pointer;" onclick="closeModals()">✕</span>
            </div>

            <div class="metrics-grid" style="margin-bottom:15px;">
                <div class="metric-card" style="border-left-color: #17a2b8; padding:12px;"><h3>Total Purchased</h3><p class="value" id="sl-tot-bought" style="font-size:1.4em;">₹0.00</p></div>
                <div class="metric-card success" style="padding:12px;"><h3>Total Paid</h3><p class="value" id="sl-tot-paid" style="font-size:1.4em;">₹0.00</p></div>
                <div class="metric-card danger" style="padding:12px;"><h3>Balance Left</h3><p class="value" id="sl-balance-left" style="font-size:1.4em;">₹0.00</p></div>
            </div>

            <div style="max-height: 280px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px; margin-bottom:15px;">
                <table class="app-table" style="font-size:0.85em;">
                    <thead>
                        <tr><th>Date</th><th>Type</th><th>Details / Ref</th><th>Purchased (Debit)</th><th>Paid (Credit)</th><th>Balance Left</th></tr>
                    </thead>
                    <tbody id="slLedgerBody"></tbody>
                </table>
            </div>

            <div style="display:flex; gap:10px;">
                <button class="btn btn-green" style="flex:1;" onclick="sendSupplierStatementWA()">📱 Share on WhatsApp</button>
                <button class="btn btn-gray" style="flex:1;" onclick="closeModals()">Close</button>
            </div>
        </div>
    </div>
    
    <div id="categoryModal" class="modal-bg"><div class="modal-box"><h3>Manage Categories</h3><div class="form-group"><label>New Category Name</label><input type="text" id="newCatName"></div><button class="btn btn-warning" style="width:100%; margin-bottom: 15px;" onclick="addCategory()">Add Category</button><div id="catListArea" style="max-height: 150px; overflow-y:auto; border: 1px solid var(--border-color); padding: 10px; border-radius: 5px;"></div><br><button class="btn btn-gray" style="width:100%" onclick="closeModals()">Close</button></div></div>

    <div id="productModal" class="modal-bg">
        <div class="modal-box">
            <h3>Product Info</h3>
            <div class="form-group"><label>Name</label><input type="text" id="pName"></div>
            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                    <label style="margin:0;">Barcode / SKU (Optional)</label>
                    <button type="button" class="btn btn-outline" onclick="generateSingleProductBarcode()" style="padding:2px 8px; font-size:0.75em; border:1px solid #4f46e5; color:#4f46e5; background:var(--bg-body); cursor:pointer; font-weight:600;" title="Click to auto-generate unique Barcode / SKU">⚡ Auto Generate</button>
                </div>
                <div style="display:flex; gap:6px;">
                    <input type="text" id="pBarcode" placeholder="Scan or type barcode..." style="flex:1;">
                    <button type="button" class="btn btn-blue" onclick="generateSingleProductBarcode()" style="padding:6px 12px; font-size:0.85em; background:#4f46e5; border:none; color:white; cursor:pointer;" title="Auto 1-Click Barcode / SKU">⚡ Auto</button>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Category</label><select id="pCat"></select></div>
                <div class="form-group"><label>Supplier</label><select id="pSupplier"></select></div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Brand</label><input type="text" id="pBrand" placeholder="e.g. 3M"></div>
                <div class="form-group">
                    <label>Unit</label>
                    <select id="pUnit">
                        <option value="pcs">Pieces (pcs)</option>
                        <option value="kg">Kilogram (kg)</option>
                        <option value="mtr">Meter (mtr)</option>
                        <option value="sqft">Sq. Ft.</option>
                        <option value="pkt">Packet</option>
                        <option value="box">Box</option>
                    </select>
                </div>
            </div>

            <div class="form-group"><label>Warranty</label><input type="text" id="pWarranty" placeholder="e.g. 6 Months, 1 Year, None"></div>
            <div class="form-group">
                <label>Product Image</label>
                <div style="display:flex; gap:10px; align-items:center;">
                    <input type="text" id="pImageUrl" placeholder="Image URL (http...)" style="flex:1;" oninput="if(this.value){ document.getElementById('pImgPreview').src=this.value; document.getElementById('pImgPreview').style.display='block'; }">
                    <input type="file" id="pImgFile" accept="image/*" style="display:none;" onchange="handleProductImageUpload(event)">
                    <button type="button" class="btn btn-blue" onclick="document.getElementById('pImgFile').click()">📁 Upload</button>
                    <button type="button" class="btn btn-gray" onclick="removeProductImagePreview()">✕ Clear</button>
                </div>
                <div style="margin-top:8px;">
                    <img id="pImgPreview" src="" style="width:70px; height:70px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color); display:none;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 10px;">
                <div class="form-group"><label>Buy Price (₹)</label><input type="number" id="pPurchasePrice"></div>
                <div class="form-group"><label>Retail Price (₹)</label><input type="number" id="pPrice"></div>
                <div class="form-group"><label>Reseller Price (₹)</label><input type="number" id="pResellerPrice"></div>
                <div class="form-group"><label>Stock Qty</label><input type="number" id="pStock" step="0.01"></div>
            </div>
            <button class="btn btn-blue" style="width:100%" onclick="saveProduct()">Save Product</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>
    
    <div id="viewBillModal" class="modal-bg"><div class="modal-box" id="billDetailContent"></div></div>
    
    <div id="billPaymentModal" class="modal-bg">
        <div class="modal-box">
            <h3>Pay Pending Bill Due</h3>
            <p style="font-size: 0.9em; color:var(--text-muted);">Current Due: <strong style="color:red;">₹<span id="bpCurrentDue">0</span></strong></p>
            <input type="hidden" id="bpBillId">
            <div class="form-group"><label>Amount to Pay (₹)</label><input type="number" id="bpAmount"></div>
            <button class="btn btn-green" style="width:100%" onclick="saveBillPayment()">Submit Payment</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="customerPaymentModal" class="modal-bg">
        <div class="modal-box">
            <h3>Pay Customer Due Balance</h3>
            <p style="font-size: 0.9em; color:var(--text-muted);">Total Due: <strong style="color:red;">₹<span id="cpCurrentDue">0</span></strong></p>
            <input type="hidden" id="cpCustId">
            <div class="form-group"><label>Amount Paid (₹)</label><input type="number" id="cpAmount"></div>
            <button class="btn btn-green" style="width:100%" onclick="saveCustomerPayment()">Apply Payment</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>
    
    <div id="bulkModal" class="modal-bg">
        <div class="modal-box" style="width: 500px;">
            <h3>Bulk Stock Update</h3>
            <div id="bulkItemsContainer" style="max-height: 300px; overflow-y: auto; margin: 15px 0; border: 1px solid var(--border-color); border-radius: 8px;"></div>
            <button class="btn btn-blue" style="width:100%" onclick="saveBulkStock()">Update All</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="scannerModal" class="modal-bg"><div class="modal-box"><h3>📷 Scan Barcode</h3><div id="reader"></div><button class="btn btn-gray" style="width:100%; margin-top:15px;" onclick="closeScanner()">Cancel</button></div></div>

    <div id="broadcastModal" class="modal-bg">
        <div class="modal-box" style="width: 500px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h3 style="margin:0;">📢 WhatsApp Promo</h3>
                <button class="btn btn-warning" style="font-size: 0.8em; padding: 6px 12px; border-radius: 20px;" onclick="autoGeneratePromo()">✨ AI Generate</button>
            </div>
            <textarea id="broadcastMsg" rows="5" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 10px; background:var(--bg-body); color:var(--text-main);" placeholder="Ex: Flat 20% off on mobile skins this weekend!"></textarea>
            <button class="btn btn-blue" style="width:100%" onclick="generateBroadcastLinks()">Generate Send Links</button>
            <div id="broadcastLinksContainer" style="max-height: 250px; overflow-y: auto; margin-top: 15px;"></div>
            <button class="btn btn-gray" style="width:100%; margin-top:15px;" onclick="closeModals()">Close</button>
        </div>
    </div>

    <div id="readyNotifyModal" class="modal-bg">
        <div class="modal-box">
            <h3>Notify Customer</h3>
            <textarea id="readyNotifyMsg" rows="6" style="width:100%; padding:10px; border-radius:8px; border:1px solid var(--border-color); margin-bottom:10px; background:var(--bg-body); color:var(--text-main);"></textarea>
            <button class="btn btn-green" style="width:100%" onclick="sendReadyNotify()">Send WhatsApp</button><br><br>
            <button class="btn btn-gray" style="width:100%" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="deliveryPaymentPromptModal" class="modal-bg">
        <div class="modal-box">
            <h3>Pending Due Alert</h3>
            <p>This order has a pending due of <strong style="color:red; font-size:1.2em;">₹<span id="dpPendingAmount">0</span></strong>.</p>
            <input type="hidden" id="dpOrderId">
            <button class="btn btn-green" style="width:100%; margin-bottom:10px;" onclick="proceedToDeliveryPayment()">Yes, Collect Payment & Deliver</button>
            <button class="btn btn-warning" style="width:100%; margin-bottom:10px;" onclick="markDeliveredOnly()">No, Just Mark Delivered</button>
            <button class="btn btn-gray" style="width:100%;" onclick="closeModals()">Cancel</button>
        </div>
    </div>

    <div id="calculator-widget" style="position:fixed; bottom:20px; right:20px; z-index:9999;">
        <button class="btn btn-dark" style="border-radius:50%; width:55px; height:55px; font-size:22px; box-shadow:0 4px 10px rgba(0,0,0,0.3);" onclick="toggleCalc()">🖩</button>
        <div id="calc-container" style="display:none; position:absolute; bottom:65px; right:0; background:var(--bg-card); padding:15px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:200px; border:1px solid var(--border-color);">
            <input type="text" id="calc-display" style="width:100%; margin-bottom:10px; text-align:right; font-size:1.1em; padding:6px; background:var(--bg-body); color:var(--text-main);" disabled>
            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:4px;">
                <button class="btn btn-gray" onclick="calcInput('7')">7</button><button class="btn btn-gray" onclick="calcInput('8')">8</button><button class="btn btn-gray" onclick="calcInput('9')">9</button><button class="btn btn-warning" onclick="calcInput('/')">÷</button>
                <button class="btn btn-gray" onclick="calcInput('4')">4</button><button class="btn btn-gray" onclick="calcInput('5')">5</button><button class="btn btn-gray" onclick="calcInput('6')">6</button><button class="btn btn-warning" onclick="calcInput('*')">×</button>
                <button class="btn btn-gray" onclick="calcInput('1')">1</button><button class="btn btn-gray" onclick="calcInput('2')">2</button><button class="btn btn-gray" onclick="calcInput('3')">3</button><button class="btn btn-warning" onclick="calcInput('-')">-</button>
                <button class="btn btn-danger" onclick="calcClear()">C</button><button class="btn btn-gray" onclick="calcInput('0')">0</button><button class="btn btn-success" onclick="calcEval()">=</button><button class="btn btn-warning" onclick="calcInput('+')">+</button>
            </div>
        </div>
    </div>

    <!-- The actual print target container -->
    
    <!-- 1. CUSTOMER PROFILE & PURCHASE HISTORY MODAL -->
    <div id="customerProfileModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:850px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
                <div>
                    <h3 id="cp-modal-name" style="margin:0; font-size:1.3em;">Customer Profile</h3>
                    <span id="cp-modal-meta" style="font-size:0.85em; color:var(--text-muted);">Phone: -- | Type: Customer</span>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <!-- STATS CARDS -->
            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:12px; margin-bottom:15px;">
                <div class="cust-stat-box">
                    <span style="font-size:0.8em; color:var(--text-muted);">TOTAL ORDERS</span>
                    <div id="cp-stat-orders" class="cust-stat-val">0</div>
                </div>
                <div class="cust-stat-box">
                    <span style="font-size:0.8em; color:var(--text-muted);">TOTAL SPENT</span>
                    <div id="cp-stat-spent" class="cust-stat-val" style="color:var(--primary);">₹0.00</div>
                </div>
                <div class="cust-stat-box">
                    <span style="font-size:0.8em; color:var(--text-muted);">OUTSTANDING DUE</span>
                    <div id="cp-stat-due" class="cust-stat-val" style="color:red;">₹0.00</div>
                </div>
                <div class="cust-stat-box">
                    <span style="font-size:0.8em; color:var(--text-muted);">LOYALTY POINTS</span>
                    <div id="cp-stat-points" class="cust-stat-val" style="color:#d97706;">0</div>
                </div>
            </div>

            <!-- FAST ACTIONS -->
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:15px; padding:10px; background:var(--bg-body); border-radius:8px; border:1px solid var(--border-color);">
                <button id="cp-btn-wa" class="btn btn-green" style="font-size:0.85em;">📱 WhatsApp</button>
                <button id="cp-btn-pay" class="btn btn-blue" style="font-size:0.85em;">💰 Record Payment</button>
                <button id="cp-btn-festive" class="btn btn-warning" style="font-size:0.85em;">🎉 Festive Wish</button>
                <button id="cp-btn-review" class="btn btn-dark" style="font-size:0.85em;">⭐ Request Review</button>
            </div>

            <!-- ORDERS HISTORY TABLE -->
            <h4 style="margin:0 0 8px 0;">📜 Purchase & Invoicing History</h4>
            <div style="max-height:280px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px;">
                <table class="app-table" style="margin:0; font-size:0.88em;">
                    <thead>
                        <tr>
                            <th>Bill #</th>
                            <th>Date</th>
                            <th>Items Summary</th>
                            <th>Total Amt</th>
                            <th>Due</th>
                            <th>Pay Mode</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cp-orders-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. CREDIT NOTES LIST MODAL -->
    <div id="creditNotesListModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:850px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
                <div>
                    <h3 style="margin:0;">📑 Credit Notes / Return Memos</h3>
                    <small style="color:var(--text-muted);">History of customer returns, stock adjustments, and credit memos</small>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <input type="text" id="cnSearchInput" placeholder="🔍 Search credit note #, customer or bill #..." style="flex:1; padding:8px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);" oninput="renderCreditNotesList()">
            </div>

            <div style="max-height:350px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px;">
                <table class="app-table" style="margin:0; font-size:0.88em;">
                    <thead>
                        <tr>
                            <th>Credit Note #</th>
                            <th>Date</th>
                            <th>Orig. Bill #</th>
                            <th>Customer</th>
                            <th>Refund Amt</th>
                            <th>Settlement Mode</th>
                            <th>Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cnListTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. CREDIT NOTE PRINT MODAL -->
    <div id="creditNotePrintModal" class="modal-bg">
        <div class="modal-box" style="max-width:450px; text-align:center;">
            <h3>🧾 Credit Note / Return Memo</h3>
            <p style="font-size:0.85em; color:var(--text-muted);">Credit Note has been generated and stock has been restored to inventory.</p>
            <div id="cn-print-preview" style="border:1px dashed #94a3b8; padding:15px; margin:15px 0; background:#fff; color:#000; text-align:left; font-size:12px; font-family:monospace; max-height:300px; overflow-y:auto;"></div>
            <div style="display:flex; gap:8px;">
                <button class="btn btn-blue" style="flex:1;" onclick="executeCreditNotePrint()">🖨️ Print Credit Memo</button>
                <button class="btn btn-green" style="flex:1;" id="cn-btn-wa" onclick="sendActiveCreditNoteWA()">📱 WhatsApp Memo</button>
            </div>
            <button class="btn btn-gray" style="width:100%; margin-top:8px;" onclick="closeModals()">Close</button>
        </div>
    </div>

    <!-- 4. FESTIVAL GREETING MODAL -->
    <div id="festivalGreetingModal" class="modal-bg">
        <div class="modal-box" style="max-width:550px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h3 style="margin:0;">🎉 Festival & Occasion Greetings</h3>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕</button>
            </div>
            <p style="font-size:0.85em; color:var(--text-muted);">Send warm personalized festive greetings to your customers via WhatsApp.</p>

            <div class="form-group">
                <label>Target Customer / Recipient</label>
                <select id="festiveCustSelect" onchange="updateFestiveGreetingPreview()" style="width:100%;"></select>
            </div>

            <div class="form-group">
                <label>Select Occasion / Festival</label>
                <select id="festiveOccasionSelect" onchange="updateFestiveGreetingPreview()" style="width:100%;">
                    <option value="diwali">🪔 Happy Diwali / Deepavali</option>
                    <option value="holi">🎨 Happy Holi</option>
                    <option value="eid">🌙 Eid Mubarak</option>
                    <option value="newyear">🎆 Happy New Year</option>
                    <option value="republic">🇮🇳 Republic / Independence Day</option>
                    <option value="dussehra">🏹 Happy Dussehra / Navratri</option>
                    <option value="birthday">🎂 Birthday Special Greeting</option>
                    <option value="anniversary">💍 Anniversary Greeting</option>
                    <option value="festive_sale">🏷️ Special Festival Discount Offer</option>
                </select>
            </div>

            <div class="form-group">
                <label>Personalized WhatsApp Message</label>
                <textarea id="festiveMsgText" rows="6" style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--border-color); font-size:0.9em;"></textarea>
            </div>

            <div style="display:flex; gap:10px;">
                <button class="btn btn-green" style="flex:1;" onclick="sendSingleFestivalGreetingWA()">📱 Send to Customer</button>
                <button class="btn btn-blue" style="flex:1;" onclick="generateFestiveBroadcastLinks()">📢 Generate All Links</button>
            </div>
            <div id="festiveLinksContainer" style="display:none; margin-top:15px; max-height:180px; overflow-y:auto; border:1px solid var(--border-color); border-radius:6px; padding:10px;"></div>
        </div>
    </div>

    <!-- 5. LIVE BILL PREVIEW MODAL -->
    <div id="billPreviewModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:850px; text-align:center;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:8px;">
                <h3 style="margin:0;">👁️ Live Bill Template Preview</h3>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>
            <div id="billPreviewContainer" style="max-height:65vh; overflow-y:auto; border:1px solid #cbd5e1; border-radius:8px; padding:15px; background:#fff; text-align:left;"></div>
            <div style="margin-top:15px; display:flex; justify-content:flex-end; gap:10px;">
                <button class="btn btn-blue" onclick="executePrint()">🖨️ Test Print</button>
                <button class="btn btn-gray" onclick="closeModals()">Done</button>
            </div>
        </div>
    </div>


    


    <!-- 3. HELD / PARKED BILLS MODAL -->
    <div id="heldBillsModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:700px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
                <div>
                    <h3 style="margin:0;">⏸️ Parked / Held Bills</h3>
                    <small style="color:var(--text-muted);">Resume any customer's paused cart to complete billing</small>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <div id="heldBillsListContainer" style="max-height:360px; overflow-y:auto;"></div>

            <div style="margin-top:15px; text-align:right;">
                <button class="btn btn-gray" onclick="closeModals()">Done</button>
            </div>
        </div>
    </div>

    <!-- 4. COUPONS MANAGEMENT MODAL -->
    <div id="couponsModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:650px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
                <div>
                    <h3 style="margin:0;">🏷️ Discount Coupons & Promo Codes</h3>
                    <small style="color:var(--text-muted);">Create promo codes for store campaigns</small>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <!-- ADD COUPON FORM -->
            <div style="background:var(--bg-body); padding:15px; border-radius:10px; border:1px solid var(--border-color); margin-bottom:15px;">
                <h4 style="margin:0 0 10px 0;">+ Create New Coupon</h4>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div class="form-group" style="margin:0;">
                        <label>Coupon Code (e.g. FLAT50)</label>
                        <input type="text" id="coupCode" placeholder="PROMO10" style="text-transform:uppercase;">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Discount Type</label>
                        <select id="coupType">
                            <option value="flat">Flat Amount (₹)</option>
                            <option value="percent">Percentage (%)</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div class="form-group" style="margin:0;">
                        <label>Discount Value</label>
                        <input type="number" id="coupVal" placeholder="50">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Min Order (₹)</label>
                        <input type="number" id="coupMin" placeholder="0">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Max Disc (₹)</label>
                        <input type="number" id="coupMax" placeholder="No limit">
                    </div>
                </div>
                <button class="btn btn-green" style="width:100%;" onclick="saveCoupon()">Save Coupon</button>
            </div>

            <div style="max-height:220px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px;">
                <table class="app-table" style="margin:0; font-size:0.88em;">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Min Order</th>
                            <th>Usage</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="couponsTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 5. WHATSAPP DUE PAYMENT REMINDER HUB MODAL -->
    <div id="dueRemindersModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:850px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
                <div>
                    <h3 style="margin:0;">💰 Due Reminders & Collection Hub</h3>
                    <small style="color:var(--text-muted);">Track customer & reseller dues and send 1-click WhatsApp payment reminders with UPI</small>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <!-- SUMMARY CARDS -->
            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin-bottom:15px;">
                <div class="cust-stat-box" style="border-left:4px solid var(--danger);">
                    <span style="font-size:0.8em; color:var(--text-muted);">TOTAL MARKET DUES</span>
                    <div id="dr-total-due" class="cust-stat-val" style="color:var(--danger);">₹0.00</div>
                </div>
                <div class="cust-stat-box" style="border-left:4px solid var(--primary);">
                    <span style="font-size:0.8em; color:var(--text-muted);">CUSTOMERS WITH DUES</span>
                    <div id="dr-cust-count" class="cust-stat-val">0</div>
                </div>
                <div class="cust-stat-box" style="border-left:4px solid var(--warning);">
                    <span style="font-size:0.8em; color:var(--text-muted);">RESELLER DUES</span>
                    <div id="dr-reseller-due" class="cust-stat-val" style="color:#d97706;">₹0.00</div>
                </div>
            </div>

            <!-- FILTERS & MESSAGE STYLE -->
            <div style="display:flex; gap:10px; margin-bottom:12px; flex-wrap:wrap; align-items:center; justify-content:space-between;">
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <input type="text" id="drSearch" placeholder="🔍 Search name or phone..." style="padding:7px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);" oninput="renderDueReminders()">
                    <select id="drTypeFilter" onchange="renderDueReminders()" style="padding:7px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                        <option value="All">All Dues</option>
                        <option value="Customer">Retail Customers Only</option>
                        <option value="Reseller">Resellers Only</option>
                    </select>
                    <select id="drToneSelect" style="padding:7px; border-radius:6px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main);">
                        <option value="friendly">Tone: Friendly Check-in</option>
                        <option value="formal">Tone: Formal Account Statement</option>
                        <option value="urgent">Tone: Urgent Payment Overdue</option>
                    </select>
                </div>
                <button class="btn btn-green" onclick="generateBatchDueReminderLinks()">📢 Generate All WA Links</button>
            </div>

            <div id="drBatchLinksArea" style="display:none; background:var(--bg-body); padding:10px; border-radius:8px; border:1px solid var(--border-color); margin-bottom:15px; max-height:160px; overflow-y:auto;"></div>

            <!-- TABLE OF DUES -->
            <div style="max-height:280px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px;">
                <table class="app-table" style="margin:0; font-size:0.88em;">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th>Category</th>
                            <th>Due Balance</th>
                            <th>Unpaid Bills</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="dueRemindersTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>


    
    <!-- 1. ARTWORK / MOCKUP VIEWER MODAL -->
    <div id="artworkViewerModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:650px; text-align:center;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:8px;">
                <div style="text-align:left;">
                    <h3 id="avm-title" style="margin:0; font-size:1.2em;">Job Card Artwork</h3>
                    <small id="avm-meta" style="color:var(--text-muted);">Customer: -- | Device: --</small>
                </div>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
            </div>

            <div style="background:#0f172a; padding:12px; border-radius:10px; margin-bottom:15px; display:flex; justify-content:center; align-items:center; min-height:250px;">
                <img id="avm-img" src="" style="max-width:100%; max-height:55vh; object-fit:contain; border-radius:6px; box-shadow:0 4px 12px rgba(0,0,0,0.4);">
            </div>

            <div style="display:flex; gap:10px; justify-content:center;">
                <button class="btn btn-blue" id="avm-download-btn" onclick="downloadActiveArtwork()">📥 Download Artwork for Print</button>
                <button class="btn btn-gray" onclick="closeModals()">Close</button>
            </div>
        </div>
    </div>

    <!-- 2. BARCODE PRICE STICKER LABEL SHEET GENERATOR MODAL -->
    <div id="barcodeSheetModal" class="modal-bg">
        <div class="modal-box modal-box-large" style="max-width:850px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:8px;">
                <div>
                    <h3 style="margin:0;">🏷️ Barcode Price Sticker Label Sheet Generator</h3>
                    <small style="color:var(--text-muted);">Print sheets of barcode price tags on sticky paper or thermal rolls</small>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="btn btn-outline" onclick="autoGenerateAllBarcodes()" style="font-size:0.78em; padding:4px 8px; border:1px solid #4f46e5; color:#4f46e5; font-weight:700; cursor:pointer;" title="Auto-generate Barcode / SKU for all products">⚡ Auto Barcode / SKU (All)</button>
                    <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕ Close</button>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:10px; margin-bottom:12px; background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color);">
                <div class="form-group" style="margin:0;">
                    <label style="font-weight:bold; font-size:0.85em;">Select Product</label>
                    <select id="bsm-product-select" onchange="renderBarcodeSheetPreview()" style="width:100%;"></select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label style="font-weight:bold; font-size:0.85em;">Sheet / Roll Format</label>
                    <select id="bsm-layout-select" onchange="renderBarcodeSheetPreview()" style="width:100%;">
                        <option value="a4_24">A4 Sticky Sheet (24 Labels - 3x8 Grid)</option>
                        <option value="a4_40">A4 Sticky Sheet (40 Labels - 4x10 Grid)</option>
                        <option value="thermal_50x25">Thermal Roll (50mm x 25mm)</option>
                        <option value="thermal_38x25">Thermal Roll (38mm x 25mm Mini)</option>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label style="font-weight:bold; font-size:0.85em;">Number of Copies / Stickers</label>
                    <input type="number" id="bsm-copies" value="24" min="1" max="200" oninput="renderBarcodeSheetPreview()" style="width:100%;">
                </div>
            </div>

            <div style="display:flex; gap:12px; margin-bottom:12px; font-size:0.85em; flex-wrap:wrap;">
                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox" id="bsm-show-shop" checked onchange="renderBarcodeSheetPreview()"> Show Shop Name</label>
                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox" id="bsm-show-price" checked onchange="renderBarcodeSheetPreview()"> Show Price / MRP (₹)</label>
                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox" id="bsm-show-name" checked onchange="renderBarcodeSheetPreview()"> Show Product Name</label>
            </div>

            <!-- LIVE PREVIEW CONTAINER -->
            <div style="max-height:360px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px; padding:10px; background:var(--bg-body);">
                <div id="barcodeSheetPreviewContainer"></div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:15px;">
                <span id="bsm-summary-text" style="font-size:0.85em; color:var(--text-muted);">Ready to print 24 labels</span>
                <div style="display:flex; gap:8px;">
                    <button class="btn btn-blue" onclick="executeBarcodeSheetPrint()">🖨️ Print Label Sheet</button>
                    <button class="btn btn-gray" onclick="closeModals()">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PRO CASHIER HOTKEYS CHEAT SHEET MODAL -->
    <div id="hotkeysModal" class="modal-bg">
        <div class="modal-box" style="max-width:500px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:8px;">
                <h3 style="margin:0;">⌨️ Pro Cashier Keyboard Shortcuts (Hotkeys)</h3>
                <button class="btn btn-gray" onclick="closeModals()" style="padding:4px 10px;">✕</button>
            </div>
            <p style="font-size:0.85em; color:var(--text-muted); margin-bottom:15px;">Operate counter billing with lightning speed without touching the mouse.</p>

            <table class="app-table" style="font-size:0.88em; margin:0;">
                <thead>
                    <tr><th>Shortcut Key</th><th>Action / Command</th></tr>
                </thead>
                <tbody>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F1</kbd></td><td>Focus Search & Scan Barcode</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F2</kbd></td><td>Complete Sale in Cash & Print</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F3</kbd></td><td>Complete Sale via UPI & Print</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F4</kbd></td><td>Hold / Park Current Bill</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F7</kbd></td><td>Open Parked Bills List</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F8</kbd></td><td>Open Quick Bill Calculator</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">F9</kbd></td><td>Open Camera Barcode Scanner</td></tr>
                    <tr><td><kbd style="background:var(--bg-body); padding:2px 6px; border:1px solid var(--border-color); border-radius:4px; font-weight:bold;">Esc</kbd></td><td>Close Active Modal / Reset</td></tr>
                </tbody>
            </table>

            <div style="margin-top:15px; text-align:right;">
                <button class="btn btn-gray" onclick="closeModals()">Got It</button>
            </div>
        </div>
    </div>


    <!-- PHP BACKEND SYNC STATUS & DIAGNOSTICS MODAL -->
    <div id="cloudSyncModal" class="modal-bg" style="display:none; align-items:center; justify-content:center; z-index:99999;">
        <div class="modal-box" style="max-width:520px; width:92%; border-radius:12px; padding:24px; background:var(--bg-card); color:var(--text-main); border:1px solid var(--border-color); box-shadow:0 12px 30px rgba(0,0,0,0.4);">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:16px;">
                <h3 style="margin:0; font-size:1.2em; display:flex; align-items:center; gap:8px;">
                    🖥️ PHP Backend Sync Status
                </h3>
                <button class="btn-close" onclick="closeModals()" style="font-size:1.3em; cursor:pointer; background:transparent; border:none; color:var(--text-main);">&times;</button>
            </div>
            
            <div id="csm-status-card" style="padding:14px; border-radius:8px; margin-bottom:16px; border:1px solid #ffc107; background:rgba(255,193,7,0.1);">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <strong style="font-size:0.95em;">Sync Status:</strong>
                    <span id="csm-badge" style="font-weight:bold; font-size:0.85em; padding:3px 8px; border-radius:4px; background:#ffc107; color:#000;">Offline Cached</span>
                </div>
                <div id="csm-detail" style="font-size:0.85em; margin-top:8px; line-height:1.4; color:var(--text-main);">
                    Checking PHP backend connection...
                </div>
            </div>

            <div style="background:var(--bg-body); padding:12px; border-radius:8px; border:1px solid var(--border-color); margin-bottom:16px; font-size:0.85em;">
                <div style="margin-bottom:8px;">
                    <strong>Backend API:</strong> <span id="csm-server-url" style="color:#60a5fa; font-weight:bold;">api/sync.php</span>
                </div>
                <div style="margin-bottom:8px;">
                    <strong>Database Engine:</strong> <span id="csm-db-driver" style="color:#10b981; font-weight:bold;">SQLite</span>
                </div>
                <div style="margin-bottom:8px;">
                    <strong>Shop Sync Key:</strong> <code id="csm-shop-key" style="background:rgba(255,255,255,0.1); padding:2px 6px; border-radius:4px;">lamination_hub_kurebhar</code>
                </div>
                <div style="margin-bottom:8px;">
                    <strong>Server Revision:</strong> <span id="csm-revision" style="color:#f59e0b; font-weight:bold;">1</span>
                </div>
                <div>
                    <strong>Last Sync:</strong> <span id="csm-last-sync" style="color:var(--text-muted);">Never</span>
                </div>
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button class="btn btn-outline" onclick="closeModals()" style="padding:8px 16px;">Close</button>
                <button class="btn btn-green" onclick="reconnectCloudLive(true)" style="padding:8px 18px; font-weight:bold;">🔄 Reconnect Server Now</button>
            </div>
        </div>
    </div>

    <div id="receipt-print-area"></div>

    <script>
        const PHP_BACKEND = <?= json_encode($bootstrapConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        const manifest = { "name": "Billing Hub", "short_name": "Billing Hub", "start_url": ".", "display": "standalone", "background_color": "#2c3e50", "theme_color": "#007bff", "icons": [{"src": "https://via.placeholder.com/192/007bff/ffffff?text=BH", "sizes": "192x192", "type": "image/png"}] };
        const manifestBlob = new Blob([JSON.stringify(manifest)], {type: 'application/json'});
        document.getElementById('manifest-placeholder').href = URL.createObjectURL(manifestBlob);

        // PHP Backend API Integration (Firebase removed)

        // ====================================================================
        // UNIVERSAL DATE PARSING & COMPARISON ENGINE (Cross-Device & Cross-Locale)
        // ====================================================================
        function parseDateSafe(val) {
            if (!val) return null;
            if (val instanceof Date) return isNaN(val.getTime()) ? null : val;
            if (typeof val === 'number') {
                let d = new Date(val);
                return isNaN(d.getTime()) ? null : d;
            }
            if (typeof val === 'object') {
                if (val.timestamp) return parseDateSafe(val.timestamp);
                if (val.isoDate) return parseDateSafe(val.isoDate);
                if (val.date) return parseDateSafe(val.date);
            }
            let str = String(val).trim();
            if (!str) return null;
            
            // Numeric timestamp as string (e.g. "1732628400000")
            if (/^\d{11,15}$/.test(str)) {
                let d = new Date(parseInt(str, 10));
                return isNaN(d.getTime()) ? null : d;
            }
            
            // Native Date parse attempt first (handles ISO "2026-11-26T...", "Nov 26, 2026", "2026/11/26", etc.)
            let direct = new Date(str);
            if (!isNaN(direct.getTime()) && str.includes('-') && str.length >= 10 && str.charAt(4) === '-') {
                return direct; // ISO format YYYY-MM-DD is always reliable
            }

            // Extract date part (handles "26/11/2026, 7:03:00 pm" or "26-11-2026")
            let datePart = str.split(',')[0].trim().split(' ')[0].trim();
            let timePart = str.includes(',') ? str.split(',')[1].trim() : (str.split(' ').length > 1 ? str.substring(str.indexOf(' ') + 1).trim() : '');

            let year = 0, month = 0, day = 0;
            let mIso = datePart.match(/^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$/);
            if (mIso) {
                year = parseInt(mIso[1], 10);
                month = parseInt(mIso[2], 10);
                day = parseInt(mIso[3], 10);
            } else {
                let m = datePart.match(/^(\d{1,2})[-/.](\d{1,2})[-/.](\d{2,4})$/);
                if (m) {
                    let p1 = parseInt(m[1], 10), p2 = parseInt(m[2], 10), p3 = parseInt(m[3], 10);
                    if (p3 < 100) p3 += 2000;
                    year = p3;
                    if (p1 > 12) {
                        day = p1; month = p2;
                    } else if (p2 > 12) {
                        day = p2; month = p1;
                    } else {
                        // Standard in India / Lamination Hub: DD/MM/YYYY
                        day = p1; month = p2;
                    }
                }
            }

            if (year > 1900 && month >= 1 && month <= 12 && day >= 1 && day <= 31) {
                let hours = 0, mins = 0, secs = 0;
                if (timePart) {
                    let isPm = /pm/i.test(timePart);
                    let isAm = /am/i.test(timePart);
                    let tClean = timePart.replace(/[^0-9:]/g, '');
                    let tParts = tClean.split(':');
                    if (tParts.length >= 2) {
                        hours = parseInt(tParts[0], 10) || 0;
                        mins = parseInt(tParts[1], 10) || 0;
                        secs = parseInt(tParts[2], 10) || 0;
                        if (isPm && hours < 12) hours += 12;
                        if (isAm && hours === 12) hours = 0;
                    }
                }
                return new Date(year, month - 1, day, hours, mins, secs);
            }

            // Fallback to standard JS Date parser
            if (!isNaN(direct.getTime())) return direct;
            return null;
        }

        function isSameDay(d1, d2) {
            let date1 = parseDateSafe(d1);
            let date2 = parseDateSafe(d2);
            if (!date1 || !date2) return false;
            return date1.getFullYear() === date2.getFullYear() &&
                   date1.getMonth() === date2.getMonth() &&
                   date1.getDate() === date2.getDate();
        }

        function isSameMonthYear(d1, monthIndex, yearNum) {
            let date1 = parseDateSafe(d1);
            if (!date1) return false;
            return date1.getFullYear() === yearNum && date1.getMonth() === monthIndex;
        }

        function isSameYear(d1, yearNum) {
            let date1 = parseDateSafe(d1);
            if (!date1) return false;
            return date1.getFullYear() === yearNum;
        }

        // Bulletproof Customer Sale Matcher
        function isCustomerSaleMatch(s, c) {
            if (!s || !c || s.returned) return false;
            if (s.custId && c.id && String(s.custId) === String(c.id)) return true;
            let sCust = (s.cust || '').trim().toLowerCase().replace(/\s+/g, ' ');
            let cName = (c.name || '').trim().toLowerCase().replace(/\s+/g, ' ');
            if (sCust && cName && sCust === cName) return true;
            let sPhone10 = (s.phone || '').replace(/\D/g, '').slice(-10);
            let cPhone10 = (c.phone || '').replace(/\D/g, '').slice(-10);
            if (sPhone10.length === 10 && cPhone10.length === 10 && sPhone10 === cPhone10) return true;
            return false;
        }

        function getIsoDateString(val) {
            let d = parseDateSafe(val);
            if (!d) return '';
            let y = d.getFullYear();
            let m = String(d.getMonth() + 1).padStart(2, '0');
            let day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }

        // SHARED CLOUD SYNC KEY FOR PC + MOBILE APP
        let shopSyncKey = localStorage.getItem('shop_sync_key') || 'lamination_hub_kurebhar';
        try {
            const sp = new URLSearchParams(window.location.search).get('sync');
            if (sp && sp.trim()) {
                shopSyncKey = sp.trim();
                localStorage.setItem('shop_sync_key', shopSyncKey);
            }
        } catch(e) {}
        
        let isBackendAuthenticated = Boolean(PHP_BACKEND && PHP_BACKEND.authenticated);
        let serverRevision = 0;
        let activeDbDriver = (PHP_BACKEND && PHP_BACKEND.dbDriver) ? PHP_BACKEND.dbDriver : 'sqlite';
        let userRole = 'admin';
        let currentStaffName = 'Admin';

        // DATA STATE
        let appPass = '1234';
        let settings = { name: 'Billing Hub', city: 'Kurebhar', address: '', gst: '', phone: '', email: '', instagram: '', profilePic: '', staffList: [], printerSize: 'A4', receiptLanguage: 'EN', taxRate: 0, taxMode: 'EXCLUSIVE', customTaxRates: [], upiId: '', printMethod: 'browser', darkMode: false, openingDrawerCash: 0 };
        let inventory = []; let sales = []; let expenses = []; let customers = [{id:1, name:'Walk-in', phone:'--', spent:0, due:0, points:0}];
        let suppliers = []; let quotations = []; let categories = ["General"]; let deletedItems = [];
        let creditNotes = []; let auditLogs = []; let heldBills = [];
        let coupons = [
            { code: 'WELCOME50', type: 'flat', val: 50, minOrder: 250, maxDisc: 50, active: true, timesUsed: 0 },
            { code: 'FLAT100', type: 'flat', val: 100, minOrder: 500, maxDisc: 100, active: true, timesUsed: 0 },
            { code: 'FESTIVE10', type: 'percent', val: 10, minOrder: 200, maxDisc: 100, active: true, timesUsed: 0 }
        ];
        let currentAppliedCoupon = null;
        let currentReportSubTab = 'tax';
        let posShowImages = true;
        let tempProductImg = '';
        let activeCreditNoteId = null;
        let notifySaleId = null;
        let tempJobArtwork = '';
        let activeViewerArtwork = '';
        let activeViewerFilename = '';
        let cart = []; let custTrigger = "list"; let tempBase64Img = ""; let tempExpReceiptImg = ""; let editingProductId = null;
        let editingCustomerId = null; let editingSupplierId = null; let activeLedgerSupId = null;
        let html5QrcodeScanner = null; let salesChartInstance = null; let pieChartInstance = null;

        // DARK MODE TOGGLE
        function toggleDarkMode() {
            settings.darkMode = !settings.darkMode;
            applyTheme();
            saveToStorage();
        }
        function applyTheme() {
            if (settings.darkMode) document.body.classList.add('dark-theme');
            else document.body.classList.remove('dark-theme');
        }

        // CLOCK
        function updateClock() {
            const dt = document.getElementById('live-datetime');
            if(dt) {
                const now = new Date();
                dt.innerText = now.toLocaleDateString('en-IN', { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' });
            }
        }
        setInterval(updateClock, 1000);
        updateClock();

        // ----------------------------------------------------
        // 1. INVENTORY: CSV IMPORT & UPLOAD BUYING PRODUCTS
        // ----------------------------------------------------
        function openCSVModal() { document.getElementById('csvModal').style.display = 'flex'; document.getElementById('csvFileInput').value = ''; }
        function downloadCSVTemplate() {
            const headers = "Name,Barcode,Category,Supplier,Brand,Unit,Warranty,PurchasePrice,Price,Stock\nSample Product,123456,General,None,Generic,pcs,1 Year,100,150,50\n";
            const blob = new Blob([headers], { type: 'text/csv' });
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'BillingHub_Inventory_Template.csv'; a.click();
        }

        // NEW: DOWNLOAD BUYING PRODUCTS TEMPLATE
        function downloadBuyingTemplate() {
            const headers = "Barcode,Name,QtyBought,PurchasePrice,RetailPrice,ResellerPrice,Supplier,Category,Brand,Unit\n890123,Matte Mobile Skin,50,45,150,80,Vinod Traders,Mobile Skins,Generic,pcs\n890124,Glossy Laptop Skin,30,80,250,140,Vinod Traders,Laptop Skins,3M,pcs\n";
            const blob = new Blob([headers], { type: 'text/csv' });
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'BillingHub_Buying_Products_Template.csv'; a.click();
        }

        function openBuyingCSVModal() {
            const sel = document.getElementById('bsSupplier');
            sel.innerHTML = '<option value="auto">Use Supplier Name from CSV</option>' + suppliers.map(s => `<option value="${s.name}">${s.name}</option>`).join('');
            document.getElementById('bsFileInput').value = '';
            document.getElementById('buyingCSVModal').style.display = 'flex';
        }

        function parseCSVLine(text) {
            let ret = [], keep = false, value = '';
            for (let i = 0; i < text.length; i++) {
                let c = text[i];
                if (c === '"') { keep = !keep; }
                else if (c === ',' && !keep) { ret.push(value.trim()); value = ''; }
                else { value += c; }
            }
            ret.push(value.trim());
            return ret.map(v => v.replace(/^"|"$/g, '').trim());
        }

        // AUTO-UPDATE INVENTORY VIA BUYING PRODUCT CSV UPLOAD
        function processBuyingCSVImport() {
            const file = document.getElementById('bsFileInput').files[0];
            if (!file) return alert("Please select a buying products CSV file.");
            const defaultSup = document.getElementById('bsSupplier').value;

            const reader = new FileReader();
            reader.onload = function(e) {
                const lines = e.target.result.split(/\r?\n/).filter(line => line.trim() !== '');
                if (lines.length <= 1) return alert("The selected CSV file is empty.");
                
                const headers = lines[0].split(',').map(h => h.trim().toLowerCase().replace(/[^a-z0-9]/g, ''));
                const idx = {
                    name: headers.findIndex(h => h.includes('name') || h.includes('item')),
                    barcode: headers.findIndex(h => h.includes('barcode') || h.includes('sku')),
                    qty: headers.findIndex(h => h.includes('qty') || h.includes('bought') || h.includes('stock') || h.includes('quantity')),
                    purchasePrice: headers.findIndex(h => h.includes('purchase') || h.includes('buy') || h.includes('cost')),
                    price: headers.findIndex(h => h.includes('retail') || h.includes('sell') || h.includes('price')),
                    resellerPrice: headers.findIndex(h => h.includes('reseller') || h.includes('wholesale')),
                    supplier: headers.findIndex(h => h.includes('supplier')),
                    category: headers.findIndex(h => h.includes('cat')),
                    brand: headers.findIndex(h => h.includes('brand')),
                    unit: headers.findIndex(h => h.includes('unit'))
                };

                if (idx.name === -1 && idx.barcode === -1) return alert("CSV must contain at least 'Name' or 'Barcode'.");

                let updatedCount = 0;
                let addedCount = 0;
                let totalPurchaseValue = 0;
                let supplierTotals = {};

                for (let i = 1; i < lines.length; i++) {
                    let row = parseCSVLine(lines[i]);
                    let pName = idx.name !== -1 ? row[idx.name] : '';
                    let pBarcode = idx.barcode !== -1 ? (row[idx.barcode] || '') : '';
                    if (!pName && !pBarcode) continue;

                    let qtyBought = idx.qty !== -1 ? (parseFloat(row[idx.qty]) || 0) : 0;
                    let pPurPrice = idx.purchasePrice !== -1 ? (parseFloat(row[idx.purchasePrice]) || 0) : 0;
                    let pPrice = idx.price !== -1 ? (parseFloat(row[idx.price]) || 0) : 0;
                    let pResellerPrice = idx.resellerPrice !== -1 ? (parseFloat(row[idx.resellerPrice]) || 0) : 0;
                    let pCat = idx.category !== -1 ? (row[idx.category] || 'General') : 'General';
                    let pBrand = idx.brand !== -1 ? (row[idx.brand] || '') : '';
                    let pUnit = idx.unit !== -1 ? (row[idx.unit] || 'pcs') : 'pcs';
                    
                    let pSupplier = defaultSup !== 'auto' ? defaultSup : (idx.supplier !== -1 ? (row[idx.supplier] || 'None') : 'None');

                    // Check if product already exists in inventory (matching by barcode or name)
                    let existing = inventory.find(x => 
                        (pBarcode && x.barcode && String(x.barcode).trim().toLowerCase() === String(pBarcode).trim().toLowerCase()) ||
                        (pName && x.name && x.name.trim().toLowerCase() === pName.trim().toLowerCase())
                    );

                    if (existing) {
                        // AUTO-UPDATE EXISTING INVENTORY PRODUCT
                        existing.stock = (parseFloat(existing.stock) || 0) + qtyBought;
                        if (pPurPrice > 0) existing.purchasePrice = pPurPrice;
                        if (pPrice > 0) existing.price = pPrice;
                        if (pResellerPrice > 0) existing.resellerPrice = pResellerPrice;
                        if (pBarcode && !existing.barcode) existing.barcode = pBarcode;
                        if (pSupplier && pSupplier !== 'None') existing.supplier = pSupplier;
                        if (pBrand && !existing.brand) existing.brand = pBrand;
                        if (pCat && pCat !== 'General' && (!existing.category || existing.category === 'General')) existing.category = pCat;
                        updatedCount++;
                    } else {
                        // ADD AS NEW PRODUCT
                        inventory.push({
                            id: Date.now() + '_' + i,
                            name: pName || ('Product ' + pBarcode),
                            barcode: pBarcode,
                            purchasePrice: pPurPrice,
                            price: pPrice || pPurPrice,
                            resellerPrice: pResellerPrice || pPrice || pPurPrice,
                            stock: qtyBought,
                            category: pCat || 'General',
                            supplier: pSupplier || 'None',
                            brand: pBrand,
                            unit: pUnit,
                            warranty: ''
                        });
                        if (pCat && pCat !== 'General' && !categories.includes(pCat)) categories.push(pCat);
                        addedCount++;
                    }

                    let rowTotal = qtyBought * pPurPrice;
                    totalPurchaseValue += rowTotal;

                    // Track supplier ledger accumulation
                    if (pSupplier && pSupplier !== 'None') {
                        supplierTotals[pSupplier] = (supplierTotals[pSupplier] || 0) + rowTotal;
                    }
                }

                // Update Supplier Ledgers for affected suppliers
                Object.keys(supplierTotals).forEach(supName => {
                    let s = suppliers.find(x => x.name.trim().toLowerCase() === supName.trim().toLowerCase());
                    let amt = supplierTotals[supName];
                    if (s && amt > 0) {
                        s.totalBought = (s.totalBought || 0) + amt;
                        s.due = (s.totalBought - (s.totalPaid || 0)) + (s.openingBalance || 0);
                        if (!s.history) s.history = [];
                        s.history.push({
                            id: Date.now() + '_' + Math.random().toString().slice(-4),
                            date: new Date().toLocaleDateString(),
                            type: 'Purchase',
                            ref: 'CSV Inward Import',
                            bought: amt,
                            paid: 0,
                            balanceLeft: s.due
                        });
                    }
                });

                saveToStorage();
                refreshDisplays();
                closeModals();
                alert(`✅ Successfully Processed Buying Stock!\n\n- Existing Products Updated (Stock Increased): ${updatedCount}\n- New Products Added: ${addedCount}\n- Total Purchase Inward Value: ₹${totalPurchaseValue.toFixed(2)}`);
            };
            reader.readAsText(file);
        }

        // ORIGINAL CSV IMPORT
        function processCSVImport() {
            const file = document.getElementById('csvFileInput').files[0];
            if (!file) return alert("Select a CSV file.");
            const reader = new FileReader();
            reader.onload = function(e) {
                const lines = e.target.result.split(/\r?\n/).filter(line => line.trim() !== '');
                if (lines.length <= 1) return alert("File empty.");
                const headers = lines[0].split(',').map(h => h.trim().toLowerCase().replace(/[^a-z]/g, ''));
                const idx = { name: headers.indexOf('name'), barcode: headers.indexOf('barcode'), category: headers.indexOf('category'), supplier: headers.indexOf('supplier'), brand: headers.indexOf('brand'), unit: headers.indexOf('unit'), warranty: headers.indexOf('warranty'), purchasePrice: headers.indexOf('purchaseprice'), price: headers.indexOf('price'), stock: headers.indexOf('stock') };
                if (idx.name === -1 || idx.price === -1) return alert("CSV must contain 'Name' and 'Price'.");
                let added = 0; let updated = 0;
                for (let i = 1; i < lines.length; i++) {
                    let row = parseCSVLine(lines[i]);
                    let pName = row[idx.name]; if (!pName) continue;
                    let pPrice = parseFloat(row[idx.price]) || 0;
                    let pPurPrice = idx.purchasePrice !== -1 ? (parseFloat(row[idx.purchasePrice]) || 0) : 0;
                    let pStock = idx.stock !== -1 ? (parseFloat(row[idx.stock]) || 0) : 0;
                    let pCat = idx.category !== -1 ? (row[idx.category] || 'General') : 'General';
                    let pBarcode = idx.barcode !== -1 ? (row[idx.barcode] || '') : '';
                    let pSupplier = idx.supplier !== -1 ? (row[idx.supplier] || 'None') : 'None';
                    let pBrand = idx.brand !== -1 ? (row[idx.brand] || '') : '';
                    let pUnit = idx.unit !== -1 ? (row[idx.unit] || 'pcs') : 'pcs';
                    let pWarranty = idx.warranty !== -1 ? (row[idx.warranty] || '') : '';

                    let existing = inventory.find(x => (pBarcode && x.barcode === pBarcode) || (x.name.toLowerCase() === pName.toLowerCase()));
                    if (existing) {
                        existing.stock = (parseFloat(existing.stock) || 0) + pStock;
                        if (pPrice > 0) existing.price = pPrice;
                        if (pPurPrice > 0) existing.purchasePrice = pPurPrice;
                        if (pBarcode && !existing.barcode) existing.barcode = pBarcode;
                        updated++;
                    } else {
                        inventory.push({ id: Date.now() + i, name: pName, barcode: pBarcode, purchasePrice: pPurPrice, price: pPrice, resellerPrice: pPrice, stock: pStock, category: pCat, supplier: pSupplier, brand: pBrand, unit: pUnit, warranty: pWarranty });
                        if (pCat !== 'General' && !categories.includes(pCat)) categories.push(pCat);
                        added++;
                    }
                }
                saveToStorage(); refreshDisplays(); closeModals(); alert(`Imported: ${added} new products added, ${updated} existing updated!`);
            };
            reader.readAsText(file);
        }

        // RESET INVENTORY SEARCH
        function clearInventorySearch() {
            document.getElementById('searchInventory').value = '';
            document.getElementById('filterInventoryCategory').value = 'All';
            document.getElementById('filterInventorySupplier').value = 'All';
            document.getElementById('filterInventoryStock').value = 'All';
            refreshDisplays();
        }

        // ENHANCED MOBILE & DESKTOP PRINT ROUTER
        function executePrint() {
            let method = settings.printMethod || 'browser';
            let pSize = settings.printerSize || 'A4';
            let receiptContent = document.getElementById('receipt-print-area').innerHTML;

            if (!receiptContent.trim()) {
                return alert("No bill content to print.");
            }

            if (method === 'rawbt') {
                let htmlToPrint = `<html><head><meta name="viewport" content="width=device-width, initial-scale=1.0"><style>body{margin:0;padding:0;font-family:sans-serif;color:#000;}</style></head><body>${receiptContent}</body></html>`;
                window.location.href = "rawbt:data:text/html;base64," + btoa(unescape(encodeURIComponent(htmlToPrint)));
                return;
            }

            if (method === 'mobile_pdf' || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                let printWindow = window.open('', '_blank');
                if (printWindow) {
                    let pageStyle = pSize === 'A4' 
                        ? '@page { size: A4; margin: 0; } body { margin: 0; padding: 10px; background: #fff; color: #000; font-family: sans-serif; -webkit-print-color-adjust: exact; }'
                        : `@page { size: ${pSize} auto; margin: 0; } body { margin: 0; padding: 0; display:flex; justify-content:center; background: #fff; color: #000; font-family: sans-serif; }`;
                        
                    printWindow.document.write(`
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <title>Print Receipt - ${settings.name}</title>
                            ${pSize === 'A4' ? '<script src="https://cdn.tailwindcss.com"><\/script>' : ''}
                            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                            <style>${pageStyle}</style>
                        </head>
                        <body>
                            ${receiptContent}
                            <script>
                                window.onload = function() {
                                    setTimeout(function() {
                                        window.print();
                                        window.close();
                                    }, 800);
                                };
                            <\/script>
                        </body>
                        </html>
                    `);
                    printWindow.document.close();
                    return;
                }
            }

            window.print();
        }

        // QUICK BILL
        let qbExpression = "";
        function openQuickBill() { qbExpression = ""; updateQuickBillDisplay(); document.getElementById('quickBillModal').style.display = 'flex'; }
        function qbInput(char) { const ops = ['+','-','*','/']; if (qbExpression === "" && ops.includes(char)) return; let last = qbExpression.slice(-1); if (ops.includes(char) && ops.includes(last)) qbExpression = qbExpression.slice(0,-1) + char; else qbExpression += char; updateQuickBillDisplay(); }
        function qbBackspace() { qbExpression = qbExpression.slice(0,-1); updateQuickBillDisplay(); }
        function qbClear() { qbExpression = ""; updateQuickBillDisplay(); }
        function updateQuickBillDisplay() {
            document.getElementById('qb-expr').innerText = qbExpression.replace(/\*/g,' × ').replace(/\//g,' ÷ ').replace(/\+/g,' + ').replace(/\-/g,' - ');
            let total = 0;
            try { if (qbExpression) { let evalExpr = qbExpression.replace(/(\d+(?:\.\d+)?)\s*([\+\-])\s*(\d+(?:\.\d+)?)%/g, "($1 $2 ($1 * $3 / 100))").replace(/%/g,'/100'); total = eval(evalExpr) || 0; } } catch(e){ total = 0; }
            total = Math.round(total * 100) / 100;
            document.getElementById('qb-total').innerText = total;
            document.getElementById('qb-add-btn').innerHTML = `ADD TO CART (₹ ${total}) ➔`;
        }
        function addQuickBillToCart() {
            if (!qbExpression) return;
            try {
                let parts = qbExpression.split('+');
                let offset = cart.filter(c => c.name.startsWith("Quick Item")).length;
                parts.forEach((part, index) => {
                    let safe = part.replace(/(\d+(?:\.\d+)?)\s*([\+\-])\s*(\d+(?:\.\d+)?)%/g, "($1 $2 ($1 * $3 / 100))").replace(/%/g, '/100');
                    let rate = eval(safe) || 0;
                    if (rate > 0) cart.push({ id: 'quick_' + Date.now() + '_' + index, name: `Quick Item ${offset + index + 1}`, price: Math.round(rate * 100)/100, qty: 1, unit: 'pcs', brand: '' });
                });
                updateCart(); closeModals();
            } catch(e) { alert("Invalid expression"); }
        }

        // DATA LOADER
        function loadLocalData() {
            appPass = '1234'; 
            settings = { 
                name: 'Billing Hub', city: 'Kurebhar', address: '', gst: '', phone: '', email: '', instagram: '', profilePic: '', staffList: [], 
                printerSize: 'A4', receiptLanguage: 'EN', taxRate: 0, taxMode: 'EXCLUSIVE', customTaxRates: [], upiId: '', printMethod: 'browser', darkMode: false, openingDrawerCash: 0,
                enableGstInvoiceNo: true, gstInvoicePrefix: 'INV', gstInvoiceFy: 'AUTO', gstInvoiceSep: '/', gstInvoiceSeq: 1, creditNoteSeq: 1,
                invoiceTitle: 'TAX INVOICE', invoiceTheme: 'classic', invoiceAccentColor: '#007bff',
                showLogo: true, showAddress: true, showGst: true, showQr: true, showStaff: true, showCustomerDue: true, showTerms: true, showFooter: true,
                termsAndConditions: '1. Goods once sold will not be returned without original receipt.\n2. Warranty claims as per manufacturer policy.\n3. Custom printed/laminated items cannot be cancelled once processed.\n4. Subject to local jurisdiction only.',
                footerGreeting: 'Thank you for your business! Have a great day! 🙏',
                googleReviewUrl: '', autoIncludeReviewWa: true, posShowImages: true
            };
            inventory = []; sales = []; expenses = []; customers = [{id:1, name:'Walk-in', phone:'--', spent:0, due:0, points:0}];
            suppliers = []; quotations = []; categories = ["General"]; deletedItems = []; creditNotes = []; auditLogs = []; heldBills = [];
            try { if(localStorage.getItem('l_pass')) appPass = localStorage.getItem('l_pass'); } catch(e){}
            try { if(localStorage.getItem('l_settings')) settings = JSON.parse(localStorage.getItem('l_settings')); } catch(e){}
            try { if(localStorage.getItem('l_inv')) inventory = JSON.parse(localStorage.getItem('l_inv')); } catch(e){}
            try { if(localStorage.getItem('l_sales')) sales = JSON.parse(localStorage.getItem('l_sales')); } catch(e){}
            try { if(localStorage.getItem('l_exp')) expenses = JSON.parse(localStorage.getItem('l_exp')); } catch(e){}
            try { if(localStorage.getItem('l_cust')) customers = JSON.parse(localStorage.getItem('l_cust')); } catch(e){}
            try { if(localStorage.getItem('l_sup')) suppliers = JSON.parse(localStorage.getItem('l_sup')); } catch(e){}
            try { if(localStorage.getItem('l_quote')) quotations = JSON.parse(localStorage.getItem('l_quote')); } catch(e){}
            try { if(localStorage.getItem('l_creditnotes')) creditNotes = JSON.parse(localStorage.getItem('l_creditnotes')); } catch(e){}
            try { if(localStorage.getItem('l_audit')) auditLogs = JSON.parse(localStorage.getItem('l_audit')); } catch(e){}
            try { if(localStorage.getItem('l_held_bills')) heldBills = JSON.parse(localStorage.getItem('l_held_bills')); } catch(e){}
            try { if(localStorage.getItem('l_coupons')) coupons = JSON.parse(localStorage.getItem('l_coupons')); } catch(e){}
            try { if(localStorage.getItem('l_cat')) categories = JSON.parse(localStorage.getItem('l_cat')); } catch(e){}
            try { if(localStorage.getItem('l_deleted')) deletedItems = JSON.parse(localStorage.getItem('l_deleted')); } catch(e){}
            applyTheme();
        }

        let liveSyncTimer = null;
        let isSavingRemote = false;
        let pendingRemoteSave = false;
        let lastCloudSyncError = '';
        let lastCloudSyncTime = '';

        function buildApiUrl(endpoint, params = {}) {
            const base = (PHP_BACKEND && PHP_BACKEND.apiBase) ? PHP_BACKEND.apiBase : 'api';
            const qs = new URLSearchParams(params);
            const qStr = qs.toString();
            return `${base}/${endpoint}${qStr ? '?' + qStr : ''}`;
        }

        function updateCloudStatusUI(connected, text) {
            let syncEl = document.getElementById('sync-text');
            let badge = document.getElementById('sync-badge');
            let lastSyncEl = document.getElementById('last-sync-time');
            let pillEl = document.getElementById('cloud-pill-status');
            let hintEl = document.getElementById('sync-action-hint');
            let setServerStatus = document.getElementById('settings-google-status');
            let timeStr = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

            if (connected) {
                lastCloudSyncTime = timeStr;
                if (syncEl) { syncEl.innerText = text || `Live Connected (${shopSyncKey})`; syncEl.style.color = '#28a745'; }
                if (badge) { badge.innerText = 'Live Connected'; badge.style.background = '#28a745'; badge.style.color = '#fff'; }
                if (lastSyncEl) lastSyncEl.innerText = `Synced: ${timeStr}`;
                if (pillEl) { pillEl.innerText = '🟢 Server Sync Active'; pillEl.style.background = '#10b981'; }
                if (hintEl) { hintEl.innerText = 'Connected 🟢'; hintEl.style.color = '#4ade80'; }
                let mobPill = document.getElementById('mobile-sync-pill');
                if (mobPill) { mobPill.innerText = `🟢 Live (${shopSyncKey})`; mobPill.style.color = '#4ade80'; }
                if (setServerStatus) {
                    setServerStatus.innerText = `🟢 Connected (${activeDbDriver.toUpperCase()} | Key: ${shopSyncKey})`;
                    setServerStatus.style.color = '#10b981';
                }
            } else {
                if (syncEl) { syncEl.innerText = text || 'Offline Cached'; syncEl.style.color = '#ffc107'; }
                if (badge) { badge.innerText = 'Offline Cached'; badge.style.background = '#ffc107'; badge.style.color = '#000'; }
                if (lastSyncEl && lastCloudSyncTime) lastSyncEl.innerText = `Last: ${lastCloudSyncTime}`;
                if (pillEl) { pillEl.innerText = '🟡 Offline Cached Mode'; pillEl.style.background = '#f59e0b'; }
                if (hintEl) { hintEl.innerText = 'Reconnect ⚡'; hintEl.style.color = '#60a5fa'; }
                let mobPill = document.getElementById('mobile-sync-pill');
                if (mobPill) { mobPill.innerText = '🟡 Offline Cached'; mobPill.style.color = '#ffc107'; }
                if (setServerStatus) {
                    setServerStatus.innerText = '🟡 Offline Cached Mode (Click Sync Now to reconnect)';
                    setServerStatus.style.color = '#ffc107';
                }
            }
        }

        function openCloudSyncDiagnosticsModal() {
            let modal = document.getElementById('cloudSyncModal');
            let badge = document.getElementById('csm-badge');
            let detail = document.getElementById('csm-detail');
            let serverUrlEl = document.getElementById('csm-server-url');
            let dbDriverEl = document.getElementById('csm-db-driver');
            let keyEl = document.getElementById('csm-shop-key');
            let revEl = document.getElementById('csm-revision');
            let syncTime = document.getElementById('csm-last-sync');
            let card = document.getElementById('csm-status-card');

            if (serverUrlEl) serverUrlEl.innerText = window.location.origin + window.location.pathname.replace(/[^/]*$/, '') + 'api/sync.php';
            if (dbDriverEl) dbDriverEl.innerText = (activeDbDriver || 'sqlite').toUpperCase();
            if (keyEl) keyEl.innerText = shopSyncKey;
            if (revEl) revEl.innerText = String(serverRevision || 1);
            if (syncTime) syncTime.innerText = lastCloudSyncTime || 'Not synced yet in this session';

            if (isBackendAuthenticated && !lastCloudSyncError) {
                if (card) { card.style.borderColor = '#28a745'; card.style.background = 'rgba(40,167,69,0.1)'; }
                if (badge) { badge.innerText = 'Connected'; badge.style.background = '#28a745'; badge.style.color = '#fff'; }
                if (detail) detail.innerHTML = `PHP Backend Sync is active using <strong>${activeDbDriver.toUpperCase()}</strong> for shop key <strong>${shopSyncKey}</strong>.<br><small style="color:var(--text-muted); display:block; margin-top:6px;">All PC and Mobile devices connected to this PHP server sync automatically every few seconds.</small>`;
            } else {
                if (card) { card.style.borderColor = '#ffc107'; card.style.background = 'rgba(255,193,7,0.1)'; }
                if (badge) { badge.innerText = 'Offline Cached'; badge.style.background = '#ffc107'; badge.style.color = '#000'; }
                let errNotice = lastCloudSyncError ? `<div style="color:#f87171; font-size:0.85em; margin-top:6px;">Notice: ${lastCloudSyncError}</div>` : '';
                if (detail) detail.innerHTML = `Currently running from local browser cache for shop key <strong>${shopSyncKey}</strong>. Click <strong>Reconnect Server Now</strong> to sync with PHP backend.${errNotice}`;
            }

            if (modal) modal.style.display = 'flex';
        }

        function cacheStateLocally() {
            try {
                localStorage.setItem('l_pass', appPass);
                localStorage.setItem('l_settings', JSON.stringify(settings));
                localStorage.setItem('l_inv', JSON.stringify(inventory));
                localStorage.setItem('l_sales', JSON.stringify(sales));
                localStorage.setItem('l_exp', JSON.stringify(expenses));
                localStorage.setItem('l_cust', JSON.stringify(customers));
                localStorage.setItem('l_sup', JSON.stringify(suppliers));
                localStorage.setItem('l_quote', JSON.stringify(quotations));
                localStorage.setItem('l_cat', JSON.stringify(categories));
                localStorage.setItem('l_deleted', JSON.stringify(deletedItems));
                localStorage.setItem('l_creditnotes', JSON.stringify(creditNotes));
                localStorage.setItem('l_audit', JSON.stringify(auditLogs));
                localStorage.setItem('l_held_bills', JSON.stringify(heldBills));
                localStorage.setItem('l_coupons', JSON.stringify(coupons));
            } catch (e) {}
        }

        function applyServerState(d, rev = null, mergeWithLocal = false) {
            if (!d || typeof d !== 'object') return;

            const mergeArrays = (localArr, remoteArr, keyField = 'id') => {
                let combined = Array.isArray(localArr) ? [...localArr] : [];
                if (Array.isArray(remoteArr)) {
                    remoteArr.forEach(rItem => {
                        if (!rItem) return;
                        let match = combined.findIndex(l => String(l[keyField]) === String(rItem[keyField]));
                        if (match === -1) combined.push(rItem);
                        else combined[match] = rItem;
                    });
                }
                return combined;
            };

            let remoteDeleted = (d.deletedItems || []).map(String);
            if (mergeWithLocal) {
                deletedItems = [...new Set([...deletedItems.map(String), ...remoteDeleted])];
                inventory = mergeArrays(inventory, d.inventory || []).filter(x => !deletedItems.includes(String(x.id)));
                sales = mergeArrays(sales, d.sales || []).filter(x => !deletedItems.includes(String(x.id)));
                expenses = mergeArrays(expenses, d.expenses || []).filter(x => !deletedItems.includes(String(x.id)));
                customers = mergeArrays(customers, d.customers || []).filter(x => !deletedItems.includes(String(x.id)));
                suppliers = mergeArrays(suppliers, d.suppliers || []).filter(x => !deletedItems.includes(String(x.id)));
                quotations = mergeArrays(quotations, d.quotations || []).filter(x => !deletedItems.includes(String(x.id)));
                if (d.creditNotes) creditNotes = mergeArrays(creditNotes, d.creditNotes);
                if (d.auditLogs) auditLogs = mergeArrays(auditLogs, d.auditLogs);
                if (d.heldBills) heldBills = mergeArrays(heldBills, d.heldBills);
                if (d.coupons) coupons = mergeArrays(coupons, d.coupons, 'code');
                (d.categories || []).forEach(cat => { if (!categories.includes(cat)) categories.push(cat); });
            } else {
                deletedItems = remoteDeleted;
                inventory = Array.isArray(d.inventory) ? d.inventory : [];
                sales = Array.isArray(d.sales) ? d.sales : [];
                expenses = Array.isArray(d.expenses) ? d.expenses : [];
                customers = Array.isArray(d.customers) && d.customers.length ? d.customers : [{id:1, name:'Walk-in', phone:'--', spent:0, due:0, points:0}];
                suppliers = Array.isArray(d.suppliers) ? d.suppliers : [];
                quotations = Array.isArray(d.quotations) ? d.quotations : [];
                categories = Array.isArray(d.categories) && d.categories.length ? d.categories : ['General'];
                if (Array.isArray(d.creditNotes)) creditNotes = d.creditNotes;
                if (Array.isArray(d.auditLogs)) auditLogs = d.auditLogs;
                if (Array.isArray(d.heldBills)) heldBills = d.heldBills;
                if (Array.isArray(d.coupons)) coupons = d.coupons;
            }

            if (d.settings && typeof d.settings === 'object') {
                settings = { ...settings, ...d.settings };
            }
            if (rev !== null && !isNaN(Number(rev))) {
                serverRevision = Number(rev);
            }

            applyTheme();
            cacheStateLocally();

            try { refreshDisplays(); } catch (dispErr) { console.error('Display refresh error:', dispErr); }
            try { if (typeof updateCharts === 'function') updateCharts(); } catch (e) {}
            let curProfileId = document.getElementById('customerProfileModal')?.getAttribute('data-active-cust');
            if (curProfileId && document.getElementById('customerProfileModal')?.style.display === 'flex') {
                try { openCustomerProfile(curProfileId); } catch (e) {}
            }
        }

        async function pullFromBackend(mergeWithLocal = false) {
            if (!isBackendAuthenticated) return false;
            const resp = await fetch(buildApiUrl('sync.php', { key: shopSyncKey }), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });

            if (resp.status === 401) {
                isBackendAuthenticated = false;
                throw new Error('Session expired. Please unlock again with your PIN.');
            }
            const res = await resp.json();
            if (!resp.ok || !res.ok) {
                throw new Error(res.error || 'Failed to sync with PHP backend.');
            }
            if (res.dbDriver) activeDbDriver = res.dbDriver;
            applyServerState(res.data, res.revision, mergeWithLocal);
            lastCloudSyncError = '';
            updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
            return true;
        }

        async function pushToBackend(forceOverwrite = false) {
            if (!isBackendAuthenticated) return false;
            if (isSavingRemote) {
                pendingRemoteSave = true;
                return false;
            }

            isSavingRemote = true;
            try {
                const payload = {
                    settings, inventory, sales, expenses, customers, suppliers,
                    quotations, categories, deletedItems, creditNotes, auditLogs,
                    heldBills, coupons
                };
                if (forceOverwrite) {
                    payload.pass = appPass;
                }

                const resp = await fetch(buildApiUrl('sync.php', { key: shopSyncKey }), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        key: shopSyncKey,
                        clientRevision: serverRevision,
                        forceOverwrite: forceOverwrite,
                        data: payload
                    })
                });

                if (resp.status === 401) {
                    isBackendAuthenticated = false;
                    throw new Error('Authentication required');
                }
                const res = await resp.json();
                if (!resp.ok || !res.ok) {
                    throw new Error(res.error || 'Server save failed');
                }
                if (res.dbDriver) activeDbDriver = res.dbDriver;
                if (res.revision) serverRevision = Number(res.revision);
                lastCloudSyncError = '';
                updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
                return true;
            } catch (e) {
                console.warn('Backend save error:', e);
                lastCloudSyncError = e.message || String(e);
                updateCloudStatusUI(false, 'Offline Cached');
                return false;
            } finally {
                isSavingRemote = false;
                if (pendingRemoteSave) {
                    pendingRemoteSave = false;
                    pushToBackend(false);
                }
            }
        }

        function stopLiveSync() {
            if (liveSyncTimer) {
                clearInterval(liveSyncTimer);
                liveSyncTimer = null;
            }
        }

        async function startLiveSync(forcePull = false) {
            stopLiveSync();
            if (!isBackendAuthenticated) return;

            if (forcePull) {
                try {
                    await pullFromBackend(false);
                } catch (e) {
                    lastCloudSyncError = e.message || String(e);
                    updateCloudStatusUI(false, 'Offline Cached');
                }
            }

            liveSyncTimer = setInterval(async () => {
                if (!isBackendAuthenticated || isSavingRemote) return;
                if (document.getElementById('main-app')?.style.display === 'none') return;
                try {
                    const resp = await fetch(buildApiUrl('sync.php', { action: 'version', key: shopSyncKey }), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!resp.ok) return;
                    const meta = await resp.json();
                    if (meta.ok) {
                        if (meta.dbDriver) activeDbDriver = meta.dbDriver;
                        if (Number(meta.revision) > Number(serverRevision)) {
                            await pullFromBackend(false);
                        } else {
                            updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
                        }
                    }
                } catch (e) {
                    lastCloudSyncError = e.message || String(e);
                    updateCloudStatusUI(false, 'Offline Cached');
                }
            }, 5000);
        }

        async function reconnectCloudLive(showFeedback = false) {
            try {
                let syncEl = document.getElementById('sync-text');
                if (syncEl) { syncEl.innerText = `Connecting (${shopSyncKey})...`; syncEl.style.color = '#ffc107'; }

                const healthResp = await fetch(buildApiUrl('health.php', { key: shopSyncKey }), { credentials: 'same-origin' });
                const health = await healthResp.json();
                if (!healthResp.ok || !health.ok) {
                    throw new Error(health.error || 'Server health check failed');
                }
                if (health.dbDriver) activeDbDriver = health.dbDriver;

                if (isBackendAuthenticated) {
                    await pushToBackend(false);
                    await startLiveSync(true);
                }
                updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
                if (showFeedback) alert(`PHP Server Reconnected Successfully! 🟢\n\nEngine: ${activeDbDriver.toUpperCase()}\nShop Key: ${shopSyncKey}`);
                closeModals();
            } catch (e) {
                lastCloudSyncError = e.message || String(e);
                updateCloudStatusUI(false, 'Offline Cached');
                if (showFeedback) alert('Could not connect to PHP Server: ' + (e.message || e));
            }
        }

        // Initialize local cache on script startup & probe backend health
        loadLocalData();
        (async function checkBackendOnBoot() {
            const loginStatus = document.getElementById('login-status');
            try {
                const resp = await fetch(buildApiUrl('auth.php', { action: 'status', key: shopSyncKey }), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                const res = await resp.json();
                if (resp.ok && res.ok) {
                    if (res.dbDriver) activeDbDriver = res.dbDriver;
                    if (res.meta && res.meta.revision) serverRevision = Number(res.meta.revision);
                    if (loginStatus) {
                        loginStatus.innerText = `🟢 Server Ready (${activeDbDriver.toUpperCase()} • ${shopSyncKey}). Enter PIN.`;
                    }
                    updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
                }
            } catch (e) {
                if (loginStatus) loginStatus.innerText = '🟡 Offline Mode (Local Cache). Enter PIN.';
                updateCloudStatusUI(false, 'Offline Cached');
            }
        })();

        // LOGIN WITH PHP BACKEND + OFFLINE FALLBACK
        async function handleLogin() {
            const pass = (document.getElementById('passInput')?.value || '').trim();
            const loginStatus = document.getElementById('login-status');
            const loginBtn = document.getElementById('loginBtn');
            if (!pass) {
                if (loginStatus) loginStatus.innerHTML = `<span style="color:#ef4444; font-weight:bold;">Please enter Admin or Staff PIN.</span>`;
                return;
            }

            if (loginBtn) loginBtn.disabled = true;
            try {
                const resp = await fetch(buildApiUrl('auth.php', { action: 'login', key: shopSyncKey }), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ key: shopSyncKey, pin: pass })
                });
                const res = await resp.json();

                if (resp.status === 401) {
                    if (loginStatus) loginStatus.innerHTML = `<span style="color:#ef4444; font-weight:bold;">❌ Incorrect PIN. Please try again.</span>`;
                    return;
                }
                if (!resp.ok || !res.ok) {
                    throw new Error(res.error || 'Login failed');
                }

                isBackendAuthenticated = true;
                userRole = res.role || 'admin';
                currentStaffName = res.staffName || 'Admin';
                if (res.dbDriver) activeDbDriver = res.dbDriver;
                if (userRole === 'admin') appPass = pass;

                const remoteHasData = res.data && ((res.data.inventory && res.data.inventory.length > 0) || (res.data.sales && res.data.sales.length > 0));
                const localHasData = (inventory && inventory.length > 0) || (sales && sales.length > 0);
                if (!remoteHasData && localHasData && Number(res.revision || 1) === 1) {
                    serverRevision = Number(res.revision || 1);
                    await pushToBackend(false);
                } else if (res.data) {
                    applyServerState(res.data, res.revision, false);
                }

                document.getElementById('login-screen').style.display = 'none';
                document.getElementById('main-app').style.display = 'flex';
                initApp();
                updateCloudStatusUI(true, `Live Connected (${shopSyncKey})`);
                startLiveSync(false);
            } catch (err) {
                loadLocalData();
                let matchedStaff = (settings.staffList || []).find(s => String(s.pin).trim() === pass);
                if (pass === appPass || pass === '1234' || pass.toLowerCase() === 'admin') {
                    isBackendAuthenticated = false;
                    userRole = 'admin';
                    currentStaffName = 'Admin';
                    document.getElementById('login-screen').style.display = 'none';
                    document.getElementById('main-app').style.display = 'flex';
                    initApp();
                    updateCloudStatusUI(false, 'Offline Cached');
                } else if (matchedStaff) {
                    isBackendAuthenticated = false;
                    userRole = 'staff';
                    currentStaffName = matchedStaff.name;
                    document.getElementById('login-screen').style.display = 'none';
                    document.getElementById('main-app').style.display = 'flex';
                    initApp();
                    updateCloudStatusUI(false, 'Offline Cached');
                } else {
                    if (loginStatus) {
                        loginStatus.innerHTML = `<span style="color:#ef4444; font-weight:bold;">❌ Incorrect PIN. Enter 1234 to unlock.</span>`;
                    } else {
                        alert('Incorrect PIN! (Default: 1234)');
                    }
                }
            } finally {
                if (loginBtn) loginBtn.disabled = false;
            }
        }

        async function verifyAdminPin(pin) {
            if (!pin) return false;
            if (isBackendAuthenticated) {
                try {
                    const resp = await fetch(buildApiUrl('auth.php', { action: 'verify_admin', key: shopSyncKey }), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ key: shopSyncKey, pin })
                    });
                    const res = await resp.json();
                    if (resp.ok) return Boolean(res.ok);
                } catch (e) {}
            }
            return pin === appPass;
        }

        async function updatePassword() {
            const newPassEl = document.getElementById('new-pass');
            const newPass = (newPassEl?.value || '').trim();
            if (newPass.length < 4) {
                return alert('Please enter an admin password of at least 4 characters.');
            }
            if (isBackendAuthenticated) {
                try {
                    const resp = await fetch(buildApiUrl('auth.php', { action: 'update_password', key: shopSyncKey }), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ key: shopSyncKey, newPassword: newPass })
                    });
                    const res = await resp.json();
                    if (!resp.ok || !res.ok) {
                        return alert(res.error || 'Failed to update admin password.');
                    }
                } catch (e) {
                    return alert('Network error while updating password: ' + (e.message || e));
                }
            }
            appPass = newPass;
            localStorage.setItem('l_pass', appPass);
            if (newPassEl) newPassEl.value = '';
            logAudit('SETTINGS', 'Updated Admin password');
            alert('✅ Admin password updated successfully!');
        }

        function lockScreen() {
            stopLiveSync();
            closeMobileSidebar();
            isBackendAuthenticated = false;
            fetch(buildApiUrl('auth.php', { action: 'logout' }), { method: 'POST', credentials: 'same-origin' }).catch(() => {});
            document.getElementById('login-screen').style.display = 'flex';
            document.getElementById('main-app').style.display = 'none';
            document.getElementById('passInput').value = '';
        }

        function signOut() {
            stopLiveSync();
            isBackendAuthenticated = false;
            fetch(buildApiUrl('auth.php', { action: 'logout' }), { method: 'POST', credentials: 'same-origin' })
                .finally(() => location.reload());
        }

        async function saveToStorage(forceOverwrite = false) {
            cacheStateLocally();
            if (isBackendAuthenticated) {
                await pushToBackend(forceOverwrite);
            } else {
                updateCloudStatusUI(false, 'Offline Cached');
            }
        }

        async function forceCloudRefresh() {
            if (!isBackendAuthenticated) {
                return alert('Please unlock the system with your PIN first to sync with the PHP backend.');
            }
            try {
                await pullFromBackend(true);
                await pushToBackend(false);
                initApp();
                alert('Server Sync Successful! All records are up to date.');
            } catch (e) {
                console.error('Manual sync failed:', e);
                lastCloudSyncError = e.message || String(e);
                updateCloudStatusUI(false, 'Offline Cached');
                alert('Server Sync Failed: ' + (e.message || e));
            }
        }

        function handleLogoUpload(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onloadend = () => { 
                    settings.profilePic = reader.result; 
                    if(document.getElementById('sidebar-img')) document.getElementById('sidebar-img').src = reader.result;
                };
                reader.readAsDataURL(file);
            }
        }

        function initApp() {
            document.getElementById('brand-name').innerText = settings.name;
            document.getElementById('brand-city').innerText = settings.city;
            document.getElementById('logged-staff-name').innerText = currentStaffName;
            let mobTopTitle = document.getElementById('mobile-topbar-title');
            if (mobTopTitle) mobTopTitle.innerText = settings.name || 'Billing Hub';
            document.getElementById('set-name').value = settings.name;
            document.getElementById('set-city').value = settings.city;
            document.getElementById('set-gst').value = settings.gst || '';
            document.getElementById('set-phone').value = settings.phone || '';
            document.getElementById('set-address').value = settings.address || '';
            document.getElementById('set-email').value = settings.email || '';
            document.getElementById('set-printer').value = settings.printerSize || 'A4';
            document.getElementById('set-lang').value = settings.receiptLanguage || 'EN';
            document.getElementById('set-upi-id').value = settings.upiId || '';
            document.getElementById('set-instagram').value = settings.instagram || '';
            document.getElementById('set-print-method').value = settings.printMethod || 'browser';
            if(settings.profilePic && document.getElementById('sidebar-img')) document.getElementById('sidebar-img').src = settings.profilePic;

            if (document.getElementById('set-gst-inv-enable')) {
                document.getElementById('set-gst-inv-enable').checked = settings.enableGstInvoiceNo !== false;
                document.getElementById('set-gst-inv-prefix').value = settings.gstInvoicePrefix || 'INV';
                document.getElementById('set-gst-inv-fy').value = settings.gstInvoiceFy || 'AUTO';
                document.getElementById('set-gst-inv-sep').value = settings.gstInvoiceSep || '/';
                document.getElementById('set-gst-inv-seq').value = settings.gstInvoiceSeq || 1;
                document.getElementById('set-inv-title').value = settings.invoiceTitle || 'TAX INVOICE';
                document.getElementById('set-inv-theme').value = settings.invoiceTheme || 'classic';
                document.getElementById('set-inv-color').value = settings.invoiceAccentColor || '#007bff';
                document.getElementById('set-inv-show-logo').checked = settings.showLogo !== false;
                document.getElementById('set-inv-show-address').checked = settings.showAddress !== false;
                document.getElementById('set-inv-show-gst').checked = settings.showGst !== false;
                document.getElementById('set-inv-show-qr').checked = settings.showQr !== false;
                document.getElementById('set-inv-show-staff').checked = settings.showStaff !== false;
                document.getElementById('set-inv-show-due').checked = settings.showCustomerDue !== false;
                document.getElementById('set-inv-show-terms').checked = settings.showTerms !== false;
                document.getElementById('set-inv-show-footer').checked = settings.showFooter !== false;
                if (settings.termsAndConditions) document.getElementById('set-inv-terms').value = settings.termsAndConditions;
                if (settings.footerGreeting) document.getElementById('set-inv-footer').value = settings.footerGreeting;
                document.getElementById('set-google-review-url').value = settings.googleReviewUrl || '';
                document.getElementById('set-auto-review-wa').checked = settings.autoIncludeReviewWa !== false;
                updateGstInvoicePreview();
            }

            if (document.getElementById('set-staff-hide-cost')) {
                document.getElementById('set-staff-hide-cost').checked = settings.staffHideCost === true;
                document.getElementById('set-staff-disallow-del').checked = settings.staffDisallowDel !== false;
                document.getElementById('set-staff-hide-suppliers').checked = settings.staffHideSuppliers !== false;
                document.getElementById('set-staff-disallow-price-edit').checked = settings.staffDisallowPriceEdit === true;
                document.getElementById('set-staff-max-disc').value = settings.staffMaxDisc !== undefined ? settings.staffMaxDisc : 10;
            }

            renderTaxDropdown(); renderStaffList(); renderPairingQRCode();
            applyStaffPermissions();
            
            const adminTabs = ['nav-dashboard', 'nav-expenses', 'nav-settings', 'nav-suppliers', 'nav-quotations', 'nav-resellers', 'nav-reseller-orders', 'nav-reports'];
            adminTabs.forEach(id => { if(document.getElementById(id)) document.getElementById(id).style.display = userRole === 'admin' ? 'flex' : 'none'; });
            ['mob-nav-dashboard', 'mob-nav-suppliers'].forEach(id => {
                if (document.getElementById(id)) document.getElementById(id).style.display = userRole === 'admin' ? 'flex' : 'none';
            });
            
            updateHeldBillsBadge();
            renderPosCouponChips();
            renderCouponsList();
            if (userRole === 'staff') switchTab('pos'); else refreshDisplays();
        }

        function renderStaffList() {
            const container = document.getElementById('staffListContainer');
            if(!container) return;
            let list = settings.staffList || [];
            if(list.length === 0) { container.innerHTML = '<small style="color:var(--text-muted)">No additional staff members added yet.</small>'; return; }
            container.innerHTML = list.map((s, idx) => `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border-color);">
                    <span><b>${s.name}</b> (PIN: ****)</span>
                    <button class="btn btn-danger" style="padding:2px 8px; font-size:0.75em;" onclick="removeStaffMember(${idx})">✕</button>
                </div>
            `).join('');
        }
        function addNewStaffMember() {
            let name = document.getElementById('newStaffName').value.trim();
            let pin = document.getElementById('newStaffPin').value.trim();
            if(!name || pin.length < 4) return alert("Enter valid name and at least 4-digit PIN.");
            if(!settings.staffList) settings.staffList = [];
            settings.staffList.push({ name, pin });
            document.getElementById('newStaffName').value = '';
            document.getElementById('newStaffPin').value = '';
            saveToStorage(); renderStaffList(); alert(`Staff ${name} added!`);
        }
        function removeStaffMember(idx) {
            settings.staffList.splice(idx, 1);
            saveToStorage(); renderStaffList();
        }

        function renderTaxDropdown() {
            const dd = document.getElementById('tax-dropdown');
            let rates = [...new Set([0, 5, 10, 18, ...(settings.customTaxRates || [])])].sort((a,b)=>a-b);
            dd.innerHTML = rates.map(r => `<option value="${r}">${r===0?'0% (No Tax)':r+'%'}</option>`).join('') + '<option value="custom">Add Manual Tax...</option>';
            dd.value = (settings.taxRate || 0).toString();
            handleTaxDropdown();
        }
        function handleTaxDropdown() {
            let val = document.getElementById('tax-dropdown').value;
            let manual = document.getElementById('set-tax-rate');
            let saveBtn = document.getElementById('btn-save-tax');
            let delBtn = document.getElementById('btn-delete-tax');
            if (val === 'custom') { 
                manual.style.display = 'block'; saveBtn.style.display = 'block'; if (delBtn) delBtn.style.display = 'none'; manual.value = ''; manual.focus(); 
            } else { 
                manual.style.display = 'none'; saveBtn.style.display = 'none'; manual.value = val;
                let numVal = parseFloat(val);
                if (delBtn) delBtn.style.display = (settings.customTaxRates && settings.customTaxRates.includes(numVal)) ? 'block' : 'none';
            }
        }
        function saveCustomTaxRate() {
            let val = parseFloat(document.getElementById('set-tax-rate').value);
            if (isNaN(val) || val < 0) return alert("Invalid tax %");
            if (!settings.customTaxRates) settings.customTaxRates = [];
            if (!settings.customTaxRates.includes(val)) settings.customTaxRates.push(val);
            saveToStorage(); renderTaxDropdown(); document.getElementById('tax-dropdown').value = val.toString(); handleTaxDropdown();
        }
        function deleteCustomTaxRate() {
            let val = parseFloat(document.getElementById('tax-dropdown').value);
            if (!isNaN(val) && settings.customTaxRates && settings.customTaxRates.includes(val)) {
                if (confirm(`Delete custom tax rate of ${val}%?`)) {
                    settings.customTaxRates = settings.customTaxRates.filter(r => r !== val);
                    settings.taxRate = 0;
                    saveToStorage(); renderTaxDropdown();
                }
            }
        }

        function openMobileSidebar() {
            let sb = document.querySelector('.sidebar');
            let bd = document.getElementById('mobile-sidebar-backdrop');
            if (sb) sb.classList.add('mobile-open');
            if (bd) bd.classList.add('active');
        }
        function closeMobileSidebar() {
            let sb = document.querySelector('.sidebar');
            let bd = document.getElementById('mobile-sidebar-backdrop');
            if (sb) sb.classList.remove('mobile-open');
            if (bd) bd.classList.remove('active');
        }
        function toggleMobileSidebar() {
            let sb = document.querySelector('.sidebar');
            if (sb && sb.classList.contains('mobile-open')) closeMobileSidebar();
            else openMobileSidebar();
        }

        function switchTab(t) {
            closeMobileSidebar();
            document.querySelectorAll('.view-section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.nav-links li').forEach(l => l.classList.remove('active'));
            let targetView = document.getElementById(t + '-view');
            if (targetView) targetView.classList.add('active');
            if (document.getElementById('nav-' + t)) document.getElementById('nav-' + t).classList.add('active');
            if (t === 'reports') document.getElementById('nav-settings').classList.add('active');
            document.querySelectorAll('#mobileBottomNav button').forEach(b => b.classList.remove('active'));
            let mobBtn = document.getElementById('mob-nav-' + t);
            if (mobBtn) mobBtn.classList.add('active');
            let mainEl = document.querySelector('.main-content');
            if (mainEl) mainEl.scrollTop = 0;
            refreshDisplays();
            if (t === 'reports') generateReport();
        }

        function updateDropdowns() {
            const catSelect = document.getElementById('pCat');
            const posCatFilter = document.getElementById('posCategoryFilter');
            const invCatFilter = document.getElementById('filterInventoryCategory');
            const invSupFilter = document.getElementById('filterInventorySupplier');
            
            let currPosCat = posCatFilter ? posCatFilter.value : 'All';
            let currInvCat = invCatFilter ? invCatFilter.value : 'All';
            let currInvSup = invSupFilter ? invSupFilter.value : 'All';

            catSelect.innerHTML = categories.map(c => `<option value="${c}">${c}</option>`).join('');
            if (posCatFilter) posCatFilter.innerHTML = '<option value="All">All Categories</option>' + categories.map(c => `<option value="${c}">${c}</option>`).join('');
            if (invCatFilter) invCatFilter.innerHTML = '<option value="All">All Categories</option>' + categories.map(c => `<option value="${c}">${c}</option>`).join('');
            
            if (invSupFilter) {
                invSupFilter.innerHTML = '<option value="All">All Suppliers</option>' + suppliers.map(s => `<option value="${s.name}">${s.name}</option>`).join('');
            }

            if (currPosCat && posCatFilter) posCatFilter.value = currPosCat;
            if (currInvCat && invCatFilter && Array.from(invCatFilter.options).some(o => o.value === currInvCat)) invCatFilter.value = currInvCat;
            if (currInvSup && invSupFilter && Array.from(invSupFilter.options).some(o => o.value === currInvSup)) invSupFilter.value = currInvSup;

            const supSelect = document.getElementById('pSupplier');
            supSelect.innerHTML = '<option value="None">None</option>' + suppliers.map(s => `<option value="${s.name}">${s.name}</option>`).join('');
            document.getElementById('catListArea').innerHTML = categories.map(c => `<div style="display:flex; justify-content:space-between; padding:4px 0;"><span>${c}</span>${c!=='General'?`<span style="color:red; cursor:pointer;" onclick="deleteCategory('${c}')">✕</span>`:''}</div>`).join('');
        }

        function refreshDisplays() {
            updateDropdowns();
            let now = new Date();
            let activeSales = sales.filter(s => !s.returned);
            let daySales = activeSales.filter(s => isSameDay(s.timestamp || s.isoDate || s.date, now)).reduce((a, b) => a + (parseFloat(b.total) || 0), 0);
            let dayExp = expenses.filter(e => isSameDay(e.timestamp || e.isoDate || e.date, now)).reduce((a, b) => a + (parseFloat(b.amt) || 0), 0);
            window.currentDaySales = daySales; window.currentDayExp = dayExp;

            document.getElementById('dash-sales').innerText = "₹" + activeSales.reduce((a, b) => a + (parseFloat(b.total) || 0), 0).toFixed(2);
            document.getElementById('today-sales').innerText = "₹" + daySales.toFixed(2);
            document.getElementById('today-expenses').innerText = "₹" + dayExp.toFixed(2);
            document.getElementById('dash-cust-count').innerText = customers.length;

            let curMonth = now.getMonth(), curYear = now.getFullYear();
            let mSales = activeSales.filter(s => isSameMonthYear(s.timestamp || s.isoDate || s.date, curMonth, curYear)).reduce((a, b) => a + (parseFloat(b.total) || 0), 0);
            let ySales = activeSales.filter(s => isSameYear(s.timestamp || s.isoDate || s.date, curYear)).reduce((a, b) => a + (parseFloat(b.total) || 0), 0);
            document.getElementById('month-sales').innerText = "₹" + mSales.toFixed(2);
            document.getElementById('year-sales').innerText = "₹" + ySales.toFixed(2);

            let todayMonthDay = (new Date().getMonth() + 1).toString().padStart(2,'0') + '-' + new Date().getDate().toString().padStart(2,'0');
            let celebrationHTML = "";
            customers.forEach(c => {
                if (c.dob && c.dob.slice(5) === todayMonthDay) celebrationHTML += `🎂 <b>${c.name}</b> (Birthday Today!) <a href="https://wa.me/${(c.phone||'').replace(/\D/g,'')}?text=${encodeURIComponent('Happy Birthday '+c.name+'! Wishing you joy & success from '+settings.name+'! Enjoy 10% off today!')}" target="_blank" class="btn btn-green" style="padding:2px 6px; font-size:0.75em; text-decoration:none;">📱 Send Wish</a> | `;
                if (c.anniversary && c.anniversary.slice(5) === todayMonthDay) celebrationHTML += `💍 <b>${c.name}</b> (Anniversary Today!) <a href="https://wa.me/${(c.phone||'').replace(/\D/g,'')}?text=${encodeURIComponent('Happy Anniversary '+c.name+'! Best wishes from '+settings.name+'!')}" target="_blank" class="btn btn-green" style="padding:2px 6px; font-size:0.75em; text-decoration:none;">📱 Send Wish</a> | `;
            });
            if(celebrationHTML) { document.getElementById('celebration-banner').style.display = 'flex'; document.getElementById('celebration-list').innerHTML = celebrationHTML.slice(0, -2); }
            else { document.getElementById('celebration-banner').style.display = 'none'; }

            let lowItems = inventory.filter(i => i.stock <= 5);
            if(lowItems.length > 0) {
                document.getElementById('low-stock-banner').style.display = 'flex';
                document.getElementById('low-stock-list').innerHTML = lowItems.map(i => `${i.name} (<b>${i.stock} left</b>)`).join(', ');
            } else {
                document.getElementById('low-stock-banner').style.display = 'none';
            }

            if(userRole === 'admin') updateCharts();

            updateHeldBillsBadge();
            renderPosCouponChips();
            // POS PRODUCTS GRID
            const q = document.getElementById('posSearch').value.toLowerCase();
            const catFilter = document.getElementById('posCategoryFilter').value;
            const pGrid = document.getElementById('posProductList'); pGrid.innerHTML = '';
            inventory.forEach(i => {
                let matchCat = catFilter === 'All' || i.category === catFilter;
                if(matchCat && (i.name.toLowerCase().includes(q) || (i.barcode && i.barcode.toLowerCase().includes(q)))) {
                    let imgHTML = '';
                    if (posShowImages) {
                        if (i.image) {
                            imgHTML = `<img src="${i.image}" class="pos-card-img" alt="${i.name}">`;
                        } else {
                            imgHTML = `<div class="pos-card-placeholder"><i class="fa fa-tag"></i>&nbsp;${(i.name||'').slice(0, 2).toUpperCase()}</div>`;
                        }
                    }
                    pGrid.innerHTML += `<div class="product-card" onclick='addToCart(${JSON.stringify(i)})'>${imgHTML}<span style="font-size:0.7em; color:var(--text-muted);">${i.category||'General'}</span><h4>${i.name}</h4><p style="margin-top:5px; font-weight:bold;">₹${i.price}/${i.unit||'pc'}</p></div>`;
                }
            });

            // -----------------------------------------------------------------
            // ENHANCED INVENTORY DISPLAY WITH MULTI-CRITERIA SEARCH & FILTER
            // -----------------------------------------------------------------
            let invSearch = (document.getElementById('searchInventory')?.value || '').toLowerCase().trim();
            let invCat = document.getElementById('filterInventoryCategory')?.value || 'All';
            let invSup = document.getElementById('filterInventorySupplier')?.value || 'All';
            let invStock = document.getElementById('filterInventoryStock')?.value || 'All';

            let filteredInventory = inventory.filter(i => {
                let matchesSearch = !invSearch || 
                    (i.name && i.name.toLowerCase().includes(invSearch)) ||
                    (i.barcode && i.barcode.toLowerCase().includes(invSearch)) ||
                    (i.brand && i.brand.toLowerCase().includes(invSearch)) ||
                    (i.supplier && i.supplier.toLowerCase().includes(invSearch)) ||
                    (i.category && i.category.toLowerCase().includes(invSearch));

                let matchesCat = invCat === 'All' || i.category === invCat;
                let matchesSup = invSup === 'All' || i.supplier === invSup;
                
                let matchesStock = true;
                if (invStock === 'in') matchesStock = i.stock > 0;
                else if (invStock === 'low') matchesStock = i.stock > 0 && i.stock <= 5;
                else if (invStock === 'out') matchesStock = i.stock <= 0;

                return matchesSearch && matchesCat && matchesSup && matchesStock;
            });

            const badge = document.getElementById('inv-count-badge');
            if (badge) badge.innerText = `Showing ${filteredInventory.length} of ${inventory.length} products`;

            document.getElementById('inventoryTableBody').innerHTML = filteredInventory.map(i => {
                let btns = `<button class="btn btn-gray" style="padding: 4px 8px; font-size:0.8em;" onclick="printBarcodeLabel('${i.id}')">🖨️ Barcode</button><button class="btn btn-gray" style="padding: 4px 8px; font-size:0.8em; margin:0 3px;" onclick="openBarcodeSheetModal('${i.id}')" title="Print Barcode Stickers">🏷️ Stickers</button>`;
                if(userRole === 'admin') btns += `<button class="btn btn-gray" style="color:var(--primary); padding: 4px 8px; font-size:0.8em; margin:0 4px;" onclick="editProduct('${i.id}')">Edit</button><button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteItem('inv', '${i.id}')">Del</button>`;
                return `<tr class="${i.stock <= 0 ? 'low-stock' : ''}">
                    <td><b>${i.name}</b><br><small style="color:var(--text-muted);">${i.brand||''} ${i.barcode ? '| ' + i.barcode : ''}</small></td>
                    <td>${i.category||'General'}</td><td>${i.supplier||'--'}</td>
                    <td><small style="color:var(--text-muted);">Buy: <span class="cost-price-data">₹${i.purchasePrice||0}</span><span class="cost-price-masked" style="display:none; font-weight:bold; color:#94a3b8;">***</span></small><br><b>Sell: ₹${i.price}</b></td>
                    <td><b style="${i.stock <= 0 ? 'color:red;' : (i.stock <= 5 ? 'color:#d97706;' : '')}">${i.stock} ${i.unit||'pcs'}</b></td>
                    <td>${btns}</td>
                </tr>`;
            }).join('');

            // EXPENSES TABLE
            document.getElementById('expenseTableBody').innerHTML = expenses.slice().reverse().map(e => `
                <tr>
                    <td>${e.date}</td><td><span style="background:var(--border-color); padding:2px 6px; border-radius:4px; font-size:0.8em;">${e.cat||'Other'}</span></td>
                    <td>${e.desc}</td><td>₹${e.amt}</td>
                    <td>${e.receipt ? `<button class="btn btn-blue" style="padding:2px 6px; font-size:0.75em;" onclick="viewReceipt('${e.id}')">📸 View</button>` : '--'}</td>
                    <td>${userRole==='admin'?`<button class="btn btn-gray" style="color:red; padding:2px 6px;" onclick="deleteItem('exp', '${e.id}')">Del</button>`:''}</td>
                </tr>
            `).join('');

            // -----------------------------------------------------------------
            // ENHANCED SUPPLIERS DISPLAY (PURCHASES, PAYMENTS & BALANCE LEFT)
            // -----------------------------------------------------------------
            let supSearch = (document.getElementById('searchSuppliers')?.value || '').toLowerCase().trim();
            let filteredSuppliers = suppliers.filter(s => 
                (s.name && s.name.toLowerCase().includes(supSearch)) || 
                (s.company && s.company.toLowerCase().includes(supSearch)) ||
                (s.phone && s.phone.includes(supSearch))
            );

            // Compute overall metrics
            let totalSupBought = suppliers.reduce((sum, s) => sum + (parseFloat(s.totalBought) || 0), 0);
            let totalSupPaid = suppliers.reduce((sum, s) => sum + (parseFloat(s.totalPaid) || 0), 0);
            let totalSupDue = suppliers.reduce((sum, s) => sum + (parseFloat(s.due) || 0), 0);

            if (document.getElementById('sup-metric-bought')) document.getElementById('sup-metric-bought').innerText = '₹' + totalSupBought.toFixed(2);
            if (document.getElementById('sup-metric-paid')) document.getElementById('sup-metric-paid').innerText = '₹' + totalSupPaid.toFixed(2);
            if (document.getElementById('sup-metric-due')) document.getElementById('sup-metric-due').innerText = '₹' + totalSupDue.toFixed(2);

            if (document.getElementById('supplierTableBody')) {
                document.getElementById('supplierTableBody').innerHTML = filteredSuppliers.map(s => {
                    let sBought = parseFloat(s.totalBought) || 0;
                    let sPaid = parseFloat(s.totalPaid) || 0;
                    let sOpen = parseFloat(s.openingBalance) || 0;
                    let dueVal = s.due !== undefined ? (parseFloat(s.due) || 0) : (sBought - sPaid + sOpen);
                    let balanceBadge = '';
                    if (dueVal > 0) {
                        balanceBadge = `<span style="color:red; font-weight:bold;">Due: ₹${dueVal.toFixed(2)}</span><br><small style="color:var(--text-muted);">To Pay</small>`;
                    } else if (dueVal < 0) {
                        balanceBadge = `<span style="color:green; font-weight:bold;">Adv: ₹${Math.abs(dueVal).toFixed(2)}</span><br><small style="color:var(--text-muted);">Advance Paid</small>`;
                    } else {
                        balanceBadge = `<span style="color:var(--text-muted); font-weight:bold;">₹0.00 Settled</span>`;
                    }
                    
                    let btns = `<div style="display:flex; gap:4px; flex-wrap:wrap;">`;
                    btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openSupplierPurchaseModal('${s.id}')">📥 + Purchase</button>`;
                    btns += `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="openSupplierPaymentModal('${s.id}')">₹ Pay</button>`;
                    btns += `<button class="btn btn-dark" style="padding: 4px 8px; font-size:0.8em;" onclick="openSupplierLedgerModal('${s.id}')">📜 Statement</button>`;
                    btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="editSupplier('${s.id}')">✏️ Edit</button>`;
                    if (userRole === 'admin') {
                        btns += `<button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteItem('sup', '${s.id}')">🗑️</button>`;
                    }
                    btns += `</div>`;

                    return `<tr>
                        <td><b>${s.name}</b><br><small style="color:var(--text-muted);">${s.company||'--'}</small></td>
                        <td>📱 ${s.phone}<br><small>WA: ${s.wa||'--'}</small></td>
                        <td><b style="color:var(--primary);">₹${sBought.toFixed(2)}</b></td>
                        <td><b style="color:var(--success);">₹${sPaid.toFixed(2)}</b></td>
                        <td>${balanceBadge}</td>
                        <td>${btns}</td>
                    </tr>`;
                }).join('');
            }

            // CUSTOMERS TABLE - LIVE DYNAMIC ORDER VALUE & DUE CALCULATION
            let cSearch = (document.getElementById('searchCustomersTable')?.value || '').toLowerCase();
            let cType = document.getElementById('filterCustomerTableType')?.value || 'All';
            let filteredCust = customers.filter(c => (c.name.toLowerCase().includes(cSearch) || (c.phone && c.phone.includes(cSearch))) && (cType === 'All' ? true : (c.type || 'Customer') === cType));
            
            document.getElementById('customerTableBody').innerHTML = filteredCust.map(c => {
                let dates = `${c.dob ? '🎂 ' + c.dob : ''} ${c.anniversary ? '💍 ' + c.anniversary : ''}`.trim() || '--';
                
                // Bulletproof live match customer sales
                let custSales = sales.filter(s => isCustomerSaleMatch(s, c));
                let computedSpent = custSales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);
                let computedDue = custSales.reduce((sum, s) => sum + (parseFloat(s.due) || 0), 0);
                let liveSpent = Math.max(computedSpent, parseFloat(c.spent) || 0);
                let liveDue = Math.max(computedDue, parseFloat(c.due) || 0);
                c.spent = liveSpent;
                c.due = liveDue;

                let btns = (liveDue > 0) ? `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="openCustomerPaymentModal('${c.id}')">₹ Pay Due</button>` : '';
                if(userRole === 'admin' && String(c.id) !== '1') {
                    btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="editCustomer('${c.id}')">Edit</button><button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteItem('cust', '${c.id}')">Del</button>`;
                }
                let extraBtns = `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="openCustomerProfile('${c.id}')" title="Purchase History">📜 History</button><button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="requestGoogleReview(null, '${c.id}')" title="Ask Review">⭐ Review</button>`;
                
                return `<tr>
                    <td onclick="openCustomerProfile('${c.id}')" style="cursor:pointer; color:var(--primary);"><b><i class="fa fa-user-circle"></i> ${c.name}</b></td>
                    <td>${c.phone || '--'}</td>
                    <td><small>${dates}</small></td>
                    <td><b>${c.points||0}</b></td>
                    <td><b>₹${liveSpent.toFixed(2)}</b><br><small style="color:var(--text-muted); font-weight:600;">${custSales.length} order${custSales.length === 1 ? '' : 's'}</small></td>
                    <td style="color:${liveDue > 0 ? 'red' : 'var(--success)'}; font-weight:bold;">₹${liveDue.toFixed(2)}</td>
                    <td>${extraBtns}${btns}</td>
                </tr>`;
            }).join('');

            // RESELLERS DIRECTORY TABLE - LIVE DYNAMIC ORDER VALUE & DUE CALCULATION
            let rSearch = (document.getElementById('searchResellersTable')?.value || '').toLowerCase();
            document.getElementById('resellerTableBody').innerHTML = customers.filter(c => c.type === 'Reseller' && (c.name.toLowerCase().includes(rSearch) || (c.phone && c.phone.includes(rSearch)))).map(c => {
                let rSales = sales.filter(s => isCustomerSaleMatch(s, c));
                let computedSpent = rSales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);
                let computedDue = rSales.reduce((sum, s) => sum + (parseFloat(s.due) || 0), 0);
                let rSpent = Math.max(computedSpent, parseFloat(c.spent) || 0);
                let rDue = Math.max(computedDue, parseFloat(c.due) || 0);
                c.spent = rSpent;
                c.due = rDue;

                let btns = (rDue > 0) ? `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="openCustomerPaymentModal('${c.id}')">₹ Pay Due</button>` : '';
                if(userRole === 'admin') btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="editCustomer('${c.id}')">Edit</button><button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteItem('cust', '${c.id}')">Del</button>`;
                let extraBtns = `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em; margin-right:4px;" onclick="openCustomerProfile('${c.id}')" title="Purchase History">📜 History</button>`;
                return `<tr>
                    <td onclick="openCustomerProfile('${c.id}')" style="cursor:pointer; color:var(--primary);"><b><i class="fa fa-handshake"></i> ${c.name}</b></td>
                    <td>${c.phone || '--'}</td>
                    <td><b>₹${rSpent.toFixed(2)}</b><br><small style="color:var(--text-muted); font-weight:600;">${rSales.length} order${rSales.length === 1 ? '' : 's'}</small></td>
                    <td style="color:${rDue > 0 ? 'red' : 'var(--success)'}; font-weight:bold;">₹${rDue.toFixed(2)}</td>
                    <td>${extraBtns}${btns}</td>
                </tr>`;
            }).join('');

            // JOB CARDS
            let jSearch = (document.getElementById('searchJobs')?.value || '').toLowerCase();
            let jobSales = sales.filter(s => s.isJobCard && !s.returned && (s.id.toLowerCase().includes(jSearch) || s.cust.toLowerCase().includes(jSearch) || (s.jobDevice && s.jobDevice.toLowerCase().includes(jSearch))));
            
            if (document.getElementById('jobCardTableBody')) {
                document.getElementById('jobCardTableBody').innerHTML = jobSales.slice().reverse().map(s => {
                    let status = s.orderStatus || 'Designing';
                    let nextStatus = status === 'Designing' ? 'Printing' : (status === 'Printing' ? 'Ready' : (status === 'Ready' ? 'Delivered' : ''));
                    let statusColor = status === 'Delivered' ? 'var(--success)' : (status === 'Ready' ? 'var(--warning)' : 'var(--primary)');
                    
                    let btns = `<div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">`;
                    if (nextStatus) {
                        btns += `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="updateOrderStatus('${s.id}', '${nextStatus}')">Mark ${nextStatus}</button>`;
                    }
                    if (status === 'Ready') {
                        btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openReadyNotifyModal('${s.id}')">📱 Notify</button>`;
                    }
                    btns += `<button class="btn btn-gray" style="padding: 4px 8px; font-size:0.8em;" onclick="viewPastBill('${s.id}')">👁️ View</button>`;
                    if(userRole === 'admin') {
                        btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="editSale('${s.id}')">✏️ Edit</button>`;
                        btns += `<button class="btn btn-danger" style="padding: 4px 8px; font-size:0.8em;" onclick="deleteSale('${s.id}')">🗑️ Del</button>`;
                    }
                    btns += `</div>`;
                    
                    let artworkThumb = s.jobArtwork 
                        ? `<img src="${s.jobArtwork}" class="jc-artwork-thumb" onclick="viewArtworkModal('${s.id}')" title="Click to view & download artwork" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color); cursor:pointer;">` 
                        : `<span style="color:var(--text-muted); font-size:0.8em; font-style:italic;">None</span>`;
                    return `<tr>
                        <td><b>JC-${s.id.slice(-4)}</b></td>
                        <td>${s.jobExpDate ? new Date(s.jobExpDate).toLocaleDateString() : '--'}</td>
                        <td>${s.cust}<br><small>📱 ${s.phone || '--'}</small></td>
                        <td><b>${s.jobDevice}</b></td>
                        <td align="center">${artworkThumb}</td>
                        <td><small>${s.jobNotes || '--'}</small></td>
                        <td><span style="background:var(--border-color); color:${statusColor}; padding:2px 6px; border-radius:4px; font-weight:bold;">${status}</span></td>
                        <td>₹${s.total.toFixed(2)}</td>
                        <td style="color:red; font-weight:bold;">₹${s.due||0}</td>
                        <td>${btns}</td>
                    </tr>`;
                }).join('');
            }

            // -----------------------------------------------------------------
            // 7. CUSTOMER ORDERS (RETAIL ONLY - STRICTLY EXCLUDES RESELLERS)
            // -----------------------------------------------------------------
            let oSearch = (document.getElementById('searchOrders')?.value || '').toLowerCase().trim();
            let oStatus = document.getElementById('filterOrderStatus')?.value || 'All';

            let filteredCustomerOrders = sales.filter(s => {
                if (s.isJobCard || s.returned) return false;
                
                // Identify if this order belongs to a Reseller
                let custObj = customers.find(x => x.name.trim().toLowerCase() === s.cust.trim().toLowerCase());
                let isReseller = (custObj && custObj.type === 'Reseller') || s.isResellerOrder === true;
                
                // EXCLUDE RESELLER ORDERS FROM REGULAR ORDERS VIEW
                if (isReseller) return false;

                let matchesSearch = !oSearch || s.id.toLowerCase().includes(oSearch) || s.cust.toLowerCase().includes(oSearch) || (s.phone && s.phone.includes(oSearch)) || (s.date && s.date.toLowerCase().includes(oSearch));
                let status = s.orderStatus || 'Pending';
                let matchesStatus = oStatus === 'All' || status === oStatus;

                return matchesSearch && matchesStatus;
            });

            if (document.getElementById('orderTableBody')) {
                document.getElementById('orderTableBody').innerHTML = filteredCustomerOrders.slice().reverse().map(s => {
                    let adv = s.advancePaid !== undefined ? s.advancePaid : (s.total - (s.due || 0));
                    let status = s.orderStatus || 'Pending';
                    let statusColor = status === 'Delivered' ? 'var(--success)' : (status === 'Ready' ? '#e67e22' : 'var(--danger)');
                    let nextStatus = status === 'Pending' ? 'Ready' : (status === 'Ready' ? 'Delivered' : '');
                    
                    let btns = `<div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">`;
                    if (nextStatus) btns += `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="updateOrderStatus('${s.id}', '${nextStatus}')">Mark ${nextStatus}</button>`;
                    if (status === 'Ready') btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openReadyNotifyModal('${s.id}')">📱 Notify</button>`;
                    btns += `<button class="btn btn-gray" style="padding: 4px 8px; font-size:0.8em;" onclick="viewPastBill('${s.id}')">👁️</button>`;
                    btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="requestGoogleReview('${s.id}')" title="Request Review">⭐</button>`;
                    btns += `</div>`;
                    
                    let itemNames = s.items ? s.items.map(i => i.name).join(', ') : '--';
                    return `<tr><td>#${s.id}</td><td>${s.date.split(',')[0]}</td><td>${s.cust}<br><small>📱 ${s.phone || '--'}</small></td><td><span style="font-size:0.85em;">${itemNames}</span></td><td><span style="color:${statusColor}; font-weight:bold;">${status}</span></td><td>₹${s.total.toFixed(2)}</td><td>₹${adv.toFixed(2)}</td><td style="color:red; font-weight:bold;">₹${s.due||0}</td><td>${btns}</td></tr>`;
                }).join('');
            }

            // -----------------------------------------------------------------
            // 7B. DEDICATED RESELLER ORDERS VIEW
            // -----------------------------------------------------------------
            let roSearch = (document.getElementById('searchResellerOrders')?.value || '').toLowerCase().trim();
            let roStatus = document.getElementById('filterResellerOrderStatus')?.value || 'All';

            let filteredResellerOrders = sales.filter(s => {
                if (s.isJobCard || s.returned) return false;
                
                let custObj = customers.find(x => x.name.trim().toLowerCase() === s.cust.trim().toLowerCase());
                let isReseller = (custObj && custObj.type === 'Reseller') || s.isResellerOrder === true;

                // ONLY INCLUDE RESELLER ORDERS
                if (!isReseller) return false;

                let matchesSearch = !roSearch || s.id.toLowerCase().includes(roSearch) || s.cust.toLowerCase().includes(roSearch) || (s.phone && s.phone.includes(roSearch));
                let status = s.orderStatus || 'Pending';
                let matchesStatus = roStatus === 'All' || status === roStatus;

                return matchesSearch && matchesStatus;
            });

            // Reseller Order Metrics
            let roTotalSales = filteredResellerOrders.reduce((sum, s) => sum + (s.total || 0), 0);
            let roActiveCount = filteredResellerOrders.filter(s => (s.orderStatus || 'Pending') !== 'Delivered').length;
            let roTotalDue = filteredResellerOrders.reduce((sum, s) => sum + (s.due || 0), 0);

            if (document.getElementById('ro-tot-sales')) document.getElementById('ro-tot-sales').innerText = '₹' + roTotalSales.toFixed(2);
            if (document.getElementById('ro-active-count')) document.getElementById('ro-active-count').innerText = roActiveCount;
            if (document.getElementById('ro-tot-due')) document.getElementById('ro-tot-due').innerText = '₹' + roTotalDue.toFixed(2);

            if (document.getElementById('resellerOrderTableBody')) {
                document.getElementById('resellerOrderTableBody').innerHTML = filteredResellerOrders.slice().reverse().map(s => {
                    let adv = s.advancePaid !== undefined ? s.advancePaid : (s.total - (s.due || 0));
                    let status = s.orderStatus || 'Pending';
                    let statusColor = status === 'Delivered' ? 'var(--success)' : (status === 'Ready' ? '#e67e22' : 'var(--danger)');
                    let nextStatus = status === 'Pending' ? 'Ready' : (status === 'Ready' ? 'Delivered' : '');
                    
                    let btns = `<div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">`;
                    if (nextStatus) btns += `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="updateOrderStatus('${s.id}', '${nextStatus}')">Mark ${nextStatus}</button>`;
                    if (status === 'Ready') btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openReadyNotifyModal('${s.id}')">📱 Notify</button>`;
                    btns += `<button class="btn btn-gray" style="padding: 4px 8px; font-size:0.8em;" onclick="viewPastBill('${s.id}')">👁️</button>`;
                    btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="requestGoogleReview('${s.id}')" title="Request Review">⭐</button>`;
                    if (s.due > 0) btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openBillPaymentModal('${s.id}')">₹ Pay</button>`;
                    btns += `</div>`;
                    
                    let itemNames = s.items ? s.items.map(i => i.name).join(', ') : '--';
                    return `<tr>
                        <td><b>#${s.id}</b></td>
                        <td>${s.date.split(',')[0]}</td>
                        <td><b>${s.cust}</b><br><small>📱 ${s.phone || '--'}</small></td>
                        <td><span style="font-size:0.85em;">${itemNames}</span></td>
                        <td><span style="color:${statusColor}; font-weight:bold; background:var(--border-color); padding:2px 6px; border-radius:4px;">${status}</span></td>
                        <td>₹${s.total.toFixed(2)}</td>
                        <td>₹${adv.toFixed(2)}</td>
                        <td style="color:red; font-weight:bold;">₹${s.due||0}</td>
                        <td>${btns}</td>
                    </tr>`;
                }).join('');
            }

            // SALES HISTORY
            let hSearch = (document.getElementById('searchHistory')?.value || '').toLowerCase();
            let hType = document.getElementById('filterHistoryType')?.value || 'All';

            let filteredHistory = sales.filter(s => {
                let matchesSearch = s.id.toLowerCase().includes(hSearch) || s.cust.toLowerCase().includes(hSearch);
                let custObj = customers.find(x => x.name === s.cust);
                let custType = custObj ? (custObj.type || 'Customer') : 'Customer';
                let matchesType = hType === 'All' ? true : custType === hType;
                return matchesSearch && matchesType;
            });

            document.getElementById('historyTableBody').innerHTML = filteredHistory.slice().reverse().map(s => {
                let btns = `<div style="display:flex; gap:4px; flex-wrap:wrap;">`;
                btns += `<button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="viewPastBill('${s.id}')">👁️</button>`;
                btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="requestGoogleReview('${s.id}')" title="Request Review">⭐</button>`;
                
                if (s.returned) {
                    btns += `<span style="color:red; font-weight:bold; font-size:0.8em; margin: 0 5px;">[RETURNED]</span>`;
                } else {
                    if (userRole === 'admin') btns += `<button class="btn btn-danger" style="padding: 4px 8px; font-size:0.8em;" onclick="openPartialReturnModal('${s.id}')">🔄 Return</button>`;
                    if (s.due > 0) btns += `<button class="btn btn-green" style="padding: 4px 8px; font-size:0.8em;" onclick="openBillPaymentModal('${s.id}')">₹ Pay</button>`;
                }

                if (userRole === 'admin') {
                    btns += `<button class="btn btn-warning" style="padding: 4px 8px; font-size:0.8em;" onclick="editSale('${s.id}')">✏️ Edit</button>`;
                    btns += `<button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteSale('${s.id}')">🗑️ Del</button>`;
                }
                btns += `</div>`;
                
                return `<tr><td>#${s.id}</td><td>${s.date.split(',')[0]}</td><td>${s.cust}</td><td>${s.items.map(i=>i.name+' (x'+i.qty+')').join(', ')}</td><td>₹${s.total.toFixed(2)}</td><td style="color:red">₹${s.due||0}</td><td><small>${s.cashier || 'Admin'}</small></td><td>${btns}</td></tr>`;
            }).join('');

            // QUOTATIONS TABLE
            if (document.getElementById('quotationTableBody')) {
                document.getElementById('quotationTableBody').innerHTML = quotations.slice().reverse().map(q => `
                    <tr>
                        <td><b>${q.id}</b></td>
                        <td>${q.date}</td>
                        <td>${q.cust}</td>
                        <td>${q.tax}%</td>
                        <td><b>₹${q.total.toFixed(2)}</b></td>
                        <td>
                            <div style="display:flex; gap:5px;">
                                <button class="btn btn-blue" style="padding: 4px 8px; font-size:0.8em;" onclick="loadQuotationToCart('${q.id}')">🛒 Bill / Edit</button>
                                <button class="btn btn-gray" style="color:red; padding: 4px 8px; font-size:0.8em;" onclick="deleteItem('quote', '${q.id}')">🗑️</button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            filterCustomerDropdown();
            saveToStorage();
            applyStaffPermissions();
        }

        // ----------------------------------------------------
        // 5. DAILY PROFIT & BALANCES MODULE (FIXED & FULLY FUNCTIONAL)
        // ----------------------------------------------------
        let activeProfitDate = null;
        let activeProfitTab = 'day';

        function switchProfitTab(tab) {
            activeProfitTab = tab;
            let btnDay = document.getElementById('btn-pm-tab-day');
            let btnAnalytics = document.getElementById('btn-pm-tab-analytics');
            let viewDay = document.getElementById('pm-view-day');
            let viewAnalytics = document.getElementById('pm-view-analytics');

            if (tab === 'day') {
                if (btnDay) btnDay.classList.add('active');
                if (btnAnalytics) btnAnalytics.classList.remove('active');
                if (viewDay) viewDay.style.display = 'block';
                if (viewAnalytics) viewAnalytics.style.display = 'none';
                if (activeProfitDate) renderProfitForSelectedDate(activeProfitDate);
            } else {
                if (btnDay) btnDay.classList.remove('active');
                if (btnAnalytics) btnAnalytics.classList.add('active');
                if (viewDay) viewDay.style.display = 'none';
                if (viewAnalytics) viewAnalytics.style.display = 'block';
                renderDateWiseAnalytics();
            }
        }

        function setProfitDateQuick(which) {
            let d = new Date();
            if (which === 'yesterday') {
                d.setDate(d.getDate() - 1);
            }
            let isoStr = getIsoDateString(d);
            let picker = document.getElementById('pm-date-picker');
            if (picker) picker.value = isoStr;
            renderProfitForSelectedDate(isoStr);
        }

        function openProfitModal(targetDateIso = null) {
            let initialDate = targetDateIso ? parseDateSafe(targetDateIso) : new Date();
            let isoStr = getIsoDateString(initialDate);
            activeProfitDate = isoStr;

            let picker = document.getElementById('pm-date-picker');
            if (picker) picker.value = isoStr;

            // Initialize custom range default dates
            let rFrom = document.getElementById('pm-range-from');
            let rTo = document.getElementById('pm-range-to');
            if (rFrom && !rFrom.value) {
                let monthAgo = new Date();
                monthAgo.setDate(monthAgo.getDate() - 29);
                rFrom.value = getIsoDateString(monthAgo);
            }
            if (rTo && !rTo.value) {
                rTo.value = getIsoDateString(new Date());
            }

            switchProfitTab(targetDateIso ? 'day' : activeProfitTab);
            renderProfitForSelectedDate(isoStr);
            document.getElementById('profitModal').style.display = 'flex';
        }

        function renderProfitForSelectedDate(isoDateStr) {
            if (!isoDateStr) isoDateStr = getIsoDateString(new Date());
            activeProfitDate = isoDateStr;
            window.currentProfitDateStr = isoDateStr;

            let targetDate = parseDateSafe(isoDateStr) || new Date();
            let isToday = isSameDay(targetDate, new Date());
            let dateTitle = targetDate.toLocaleDateString('en-IN', { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' });
            
            let displayEl = document.getElementById('pm-date-display');
            if (displayEl) {
                displayEl.innerHTML = (isToday ? '🌟 Today: ' : '📅 ') + dateTitle;
            }

            // Filter sales for the selected date
            let targetSales = sales.filter(s => !s.returned && isSameDay(s.timestamp || s.isoDate || s.date, targetDate));
            let totSales = targetSales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);

            // Filter expenses for the selected date
            let targetExpenses = expenses.filter(e => isSameDay(e.timestamp || e.isoDate || e.date, targetDate));
            let totExp = targetExpenses.reduce((sum, e) => sum + (parseFloat(e.amt) || 0), 0);

            // Stock valuation (at cost)
            let stockValuation = inventory.reduce((sum, i) => sum + ((parseFloat(i.purchasePrice) || 0) * (parseFloat(i.stock) || 0)), 0);

            let cogs = 0;
            let discounts = 0;
            let shipping = 0;
            let cashCollected = 0;
            let upiCollected = 0;
            let cardCollected = 0;
            let duesCreated = 0;

            targetSales.forEach(s => {
                shipping += (parseFloat(s.shipping) || 0);
                discounts += (parseFloat(s.discount) || 0);
                duesCreated += (parseFloat(s.due) || 0);

                let collected = s.advancePaid !== undefined ? (parseFloat(s.advancePaid) || 0) : ((parseFloat(s.total) || 0) - (parseFloat(s.due) || 0));
                let payMode = s.payMode || 'Cash';
                if (payMode === 'Split') {
                    cashCollected += (parseFloat(s.splitCash) || 0);
                    upiCollected += (parseFloat(s.splitUpi) || 0);
                } else if (payMode === 'UPI') {
                    upiCollected += collected;
                } else if (payMode === 'Card') {
                    cardCollected += collected;
                } else {
                    cashCollected += collected;
                }

                (s.items || []).forEach(item => {
                    let invItem = inventory.find(x => String(x.id) === String(item.id) || x.name === item.name);
                    let buyPrice = (invItem && invItem.purchasePrice !== undefined) ? (parseFloat(invItem.purchasePrice) || 0) : (parseFloat(item.purchasePrice) || 0);
                    cogs += (buyPrice * (parseFloat(item.qty) || 1));
                });
            });

            // Returns on this date
            let returnedOnDate = sales.filter(s => s.returned && isSameDay(s.timestamp || s.isoDate || s.date, targetDate));
            let totReturns = returnedOnDate.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);

            let grossMargin = totSales - cogs;
            let netProfit = grossMargin - totExp;

            // Set metrics into modal
            document.getElementById('pm-open-stock').innerText = '₹ ' + stockValuation.toFixed(2);
            document.getElementById('pm-tot-sales').innerText = '₹ ' + totSales.toFixed(2);
            document.getElementById('pm-cogs').innerText = '₹ ' + cogs.toFixed(2);
            document.getElementById('pm-gross-margin').innerText = '₹ ' + grossMargin.toFixed(2);
            document.getElementById('pm-sell-disc').innerText = '₹ ' + discounts.toFixed(2);
            document.getElementById('pm-tot-exp').innerText = '₹ ' + totExp.toFixed(2);
            document.getElementById('pm-sell-shipping').innerText = '₹ ' + shipping.toFixed(2);
            document.getElementById('pm-sell-ret').innerText = '₹ ' + totReturns.toFixed(2);
            document.getElementById('pm-today-dues').innerText = '₹ ' + duesCreated.toFixed(2);

            document.getElementById('pm-cash-in').innerText = '₹ ' + cashCollected.toFixed(2);
            document.getElementById('pm-upi-in').innerText = '₹ ' + upiCollected.toFixed(2);
            document.getElementById('pm-card-in').innerText = '₹ ' + cardCollected.toFixed(2);

            let netProfitEl = document.getElementById('pm-net-profit');
            netProfitEl.innerText = '₹ ' + netProfit.toFixed(2);
            netProfitEl.style.color = netProfit >= 0 ? 'var(--success)' : 'var(--danger)';

            // Load saved opening balance for this specific date
            let savedOpening = parseFloat(localStorage.getItem('opening_cash_' + isoDateStr));
            if (isNaN(savedOpening)) {
                savedOpening = isToday ? (settings.openingDrawerCash || 0) : 0;
            }
            document.getElementById('pm-opening').value = savedOpening;

            window.todayCashSales = cashCollected;
            window.todayCashExp = totExp;

            calculateClosingBalance();

            // Populate Orders List for this date
            let billsListEl = document.getElementById('pm-day-bills-list');
            let billsCountEl = document.getElementById('pm-day-bills-count');
            let billsSumEl = document.getElementById('pm-day-bills-sum');
            if (billsCountEl) billsCountEl.innerText = targetSales.length;
            if (billsSumEl) billsSumEl.innerText = '₹' + totSales.toFixed(2);

            if (billsListEl) {
                if (targetSales.length === 0) {
                    billsListEl.innerHTML = '<div style="color:var(--text-muted); padding:8px 0;">No sales recorded on this date.</div>';
                } else {
                    billsListEl.innerHTML = targetSales.slice().reverse().map(s => `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border-color);">
                            <div>
                                <b>#${s.id}</b> - ${s.cust}
                                <small style="display:block; color:var(--text-muted); font-size:0.8em;">${s.payMode || 'Cash'} ${s.due > 0 ? '| Due: ₹' + s.due.toFixed(2) : ''}</small>
                            </div>
                            <div style="text-align:right;">
                                <b>₹${(parseFloat(s.total) || 0).toFixed(2)}</b>
                                <button class="btn btn-blue" style="padding:1px 6px; font-size:0.75em; display:block; margin-top:2px;" onclick="viewPastBill('${s.id}')">View</button>
                            </div>
                        </div>
                    `).join('');
                }
            }

            // Populate Expenses List for this date
            let expListEl = document.getElementById('pm-day-exp-list');
            let expCountEl = document.getElementById('pm-day-exp-count');
            let expSumEl = document.getElementById('pm-day-exp-sum');
            if (expCountEl) expCountEl.innerText = targetExpenses.length;
            if (expSumEl) expSumEl.innerText = '₹' + totExp.toFixed(2);

            if (expListEl) {
                if (targetExpenses.length === 0) {
                    expListEl.innerHTML = '<div style="color:var(--text-muted); padding:8px 0;">No expenses logged on this date.</div>';
                } else {
                    expListEl.innerHTML = targetExpenses.map(e => `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border-color);">
                            <div>
                                <b>${e.cat || 'Expense'}</b>: ${e.desc || '--'}
                            </div>
                            <b style="color:var(--danger);">₹${(parseFloat(e.amt) || 0).toFixed(2)}</b>
                        </div>
                    `).join('');
                }
            }
        }

        function calculateClosingBalance() {
            let opening = parseFloat(document.getElementById('pm-opening')?.value) || 0;
            let dateStr = window.currentProfitDateStr || getIsoDateString(new Date());
            localStorage.setItem('opening_cash_' + dateStr, opening);
            if (isSameDay(dateStr, new Date())) {
                settings.openingDrawerCash = opening;
            }
            let cashSales = window.todayCashSales || 0;
            let cashExp = window.todayCashExp || 0;
            let expectedDrawerCash = opening + cashSales - cashExp;
            let drawerEl = document.getElementById('pm-closing-drawer');
            if (drawerEl) drawerEl.innerText = '₹ ' + expectedDrawerCash.toFixed(2);
        }

        function handleProfitRangeChange() {
            let val = document.getElementById('pm-range-select').value;
            let customDiv = document.getElementById('pm-custom-range-inputs');
            if (customDiv) {
                customDiv.style.display = (val === 'custom') ? 'flex' : 'none';
            }
            if (val !== 'custom') {
                renderDateWiseAnalytics();
            }
        }

        function getDateRangeBounds(rangeKey) {
            let now = new Date();
            let endDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
            let startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 0, 0, 0);

            if (rangeKey === '7days') {
                startDate.setDate(startDate.getDate() - 6);
            } else if (rangeKey === '15days') {
                startDate.setDate(startDate.getDate() - 14);
            } else if (rangeKey === '30days') {
                startDate.setDate(startDate.getDate() - 29);
            } else if (rangeKey === 'thisMonth') {
                startDate = new Date(now.getFullYear(), now.getMonth(), 1);
            } else if (rangeKey === 'lastMonth') {
                startDate = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                endDate = new Date(now.getFullYear(), now.getMonth(), 0, 23, 59, 59);
            } else if (rangeKey === 'custom') {
                let fromVal = document.getElementById('pm-range-from')?.value;
                let toVal = document.getElementById('pm-range-to')?.value;
                if (fromVal) startDate = parseDateSafe(fromVal);
                if (toVal) {
                    let d = parseDateSafe(toVal);
                    if (d) endDate = new Date(d.getFullYear(), d.getMonth(), d.getDate(), 23, 59, 59);
                }
            }
            return { startDate, endDate };
        }

        function renderDateWiseAnalytics() {
            let rangeKey = document.getElementById('pm-range-select')?.value || '30days';
            let { startDate, endDate } = getDateRangeBounds(rangeKey);
            if (!startDate || !endDate) return;

            // Generate calendar dates backwards from endDate to startDate
            let daysList = [];
            let curr = new Date(endDate.getFullYear(), endDate.getMonth(), endDate.getDate());
            let startFloor = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate());

            while (curr >= startFloor) {
                daysList.push(new Date(curr));
                curr.setDate(curr.getDate() - 1);
            }

            let grandSales = 0, grandCogs = 0, grandExp = 0, grandProfit = 0, grandBills = 0, grandCash = 0, grandUpi = 0;
            let rowsHTML = '';

            daysList.forEach(dayDate => {
                let daySales = sales.filter(s => !s.returned && isSameDay(s.timestamp || s.isoDate || s.date, dayDate));
                let dayExpenses = expenses.filter(e => isSameDay(e.timestamp || e.isoDate || e.date, dayDate));

                let sTotal = daySales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);
                let eTotal = dayExpenses.reduce((sum, e) => sum + (parseFloat(e.amt) || 0), 0);
                let cogs = 0;
                let cashIn = 0;
                let upiIn = 0;

                daySales.forEach(s => {
                    let collected = s.advancePaid !== undefined ? (parseFloat(s.advancePaid) || 0) : ((parseFloat(s.total) || 0) - (parseFloat(s.due) || 0));
                    let payMode = s.payMode || 'Cash';
                    if (payMode === 'Split') {
                        cashIn += (parseFloat(s.splitCash) || 0);
                        upiIn += (parseFloat(s.splitUpi) || 0);
                    } else if (payMode === 'UPI') {
                        upiIn += collected;
                    } else {
                        cashIn += collected;
                    }

                    (s.items || []).forEach(item => {
                        let invItem = inventory.find(x => String(x.id) === String(item.id) || x.name === item.name);
                        let buyPrice = (invItem && invItem.purchasePrice !== undefined) ? (parseFloat(invItem.purchasePrice) || 0) : (parseFloat(item.purchasePrice) || 0);
                        cogs += (buyPrice * (parseFloat(item.qty) || 1));
                    });
                });

                let grossMargin = sTotal - cogs;
                let netProfit = grossMargin - eTotal;
                let marginPct = sTotal > 0 ? ((netProfit / sTotal) * 100).toFixed(1) : '0.0';

                grandSales += sTotal;
                grandCogs += cogs;
                grandExp += eTotal;
                grandProfit += netProfit;
                grandBills += daySales.length;
                grandCash += cashIn;
                grandUpi += upiIn;

                let isoStr = getIsoDateString(dayDate);
                let dateLabel = dayDate.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
                let dayOfWeek = dayDate.toLocaleDateString('en-IN', { weekday: 'short' });
                let profitBadge = netProfit >= 0 ? 
                    `<span style="color:var(--success); font-weight:bold;">₹${netProfit.toFixed(2)}</span>` : 
                    `<span style="color:var(--danger); font-weight:bold;">₹${netProfit.toFixed(2)}</span>`;

                rowsHTML += `
                    <tr style="${daySales.length > 0 || dayExpenses.length > 0 ? '' : 'opacity:0.6;'}">
                        <td><b>${dateLabel}</b> <small style="color:var(--text-muted);">(${dayOfWeek})</small></td>
                        <td>${daySales.length}</td>
                        <td><b>₹${sTotal.toFixed(2)}</b></td>
                        <td style="color:#6366f1;">₹${cogs.toFixed(2)}</td>
                        <td style="color:var(--success);">₹${grossMargin.toFixed(2)}</td>
                        <td style="color:var(--danger);">₹${eTotal.toFixed(2)}</td>
                        <td>${profitBadge}</td>
                        <td><small style="font-weight:bold; color:${parseFloat(marginPct) >= 0 ? 'var(--success)' : 'var(--danger)'};">${marginPct}%</small></td>
                        <td><small>💵 ₹${cashIn.toFixed(0)} | 📱 ₹${upiIn.toFixed(0)}</small></td>
                        <td>
                            <button type="button" class="btn btn-blue" style="padding:2px 8px; font-size:0.75em;" onclick="openProfitModal('${isoStr}')">👁️ Day P/L</button>
                        </td>
                    </tr>
                `;
            });

            let tbody = document.getElementById('pm-analytics-tbody');
            if (tbody) tbody.innerHTML = rowsHTML || '<tr><td colspan="10" style="text-align:center; padding:15px;">No records for the selected date range.</td></tr>';

            // Summary cards
            if (document.getElementById('pma-tot-sales')) document.getElementById('pma-tot-sales').innerText = '₹' + grandSales.toFixed(2);
            if (document.getElementById('pma-tot-cogs')) document.getElementById('pma-tot-cogs').innerText = '₹' + grandCogs.toFixed(2);
            if (document.getElementById('pma-tot-exp')) document.getElementById('pma-tot-exp').innerText = '₹' + grandExp.toFixed(2);
            let pmaProfitEl = document.getElementById('pma-net-profit');
            if (pmaProfitEl) {
                pmaProfitEl.innerText = '₹' + grandProfit.toFixed(2);
                pmaProfitEl.style.color = grandProfit >= 0 ? 'var(--success)' : 'var(--danger)';
            }

            // Footer row
            let tfoot = document.getElementById('pm-analytics-tfoot');
            let grandMarginPct = grandSales > 0 ? ((grandProfit / grandSales) * 100).toFixed(1) : '0.0';
            if (tfoot) {
                tfoot.innerHTML = `
                    <tr>
                        <td>TOTALS</td>
                        <td>${grandBills}</td>
                        <td>₹${grandSales.toFixed(2)}</td>
                        <td style="color:#6366f1;">₹${grandCogs.toFixed(2)}</td>
                        <td style="color:var(--success);">₹${(grandSales - grandCogs).toFixed(2)}</td>
                        <td style="color:var(--danger);">₹${grandExp.toFixed(2)}</td>
                        <td style="color:${grandProfit >= 0 ? 'var(--success)' : 'var(--danger)'};">₹${grandProfit.toFixed(2)}</td>
                        <td>${grandMarginPct}%</td>
                        <td><small>💵 ₹${grandCash.toFixed(0)} | 📱 ₹${grandUpi.toFixed(0)}</small></td>
                        <td></td>
                    </tr>
                `;
            }
        }

        function exportDateWiseProfitCSV() {
            let rangeKey = document.getElementById('pm-range-select')?.value || '30days';
            let { startDate, endDate } = getDateRangeBounds(rangeKey);
            if (!startDate || !endDate) return alert("Select a valid date range.");

            let daysList = [];
            let curr = new Date(endDate.getFullYear(), endDate.getMonth(), endDate.getDate());
            let startFloor = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate());
            while (curr >= startFloor) {
                daysList.push(new Date(curr));
                curr.setDate(curr.getDate() - 1);
            }

            let rows = [["Date", "Day", "Bills_Count", "Gross_Sales", "COGS", "Gross_Margin", "Expenses", "Net_Profit", "Margin_Pct", "Cash_Collected", "UPI_Collected"]];

            daysList.forEach(dayDate => {
                let daySales = sales.filter(s => !s.returned && isSameDay(s.timestamp || s.isoDate || s.date, dayDate));
                let dayExpenses = expenses.filter(e => isSameDay(e.timestamp || e.isoDate || e.date, dayDate));

                let sTotal = daySales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);
                let eTotal = dayExpenses.reduce((sum, e) => sum + (parseFloat(e.amt) || 0), 0);
                let cogs = 0, cashIn = 0, upiIn = 0;

                daySales.forEach(s => {
                    let collected = s.advancePaid !== undefined ? (parseFloat(s.advancePaid) || 0) : ((parseFloat(s.total) || 0) - (parseFloat(s.due) || 0));
                    let payMode = s.payMode || 'Cash';
                    if (payMode === 'Split') {
                        cashIn += (parseFloat(s.splitCash) || 0);
                        upiIn += (parseFloat(s.splitUpi) || 0);
                    } else if (payMode === 'UPI') {
                        upiIn += collected;
                    } else {
                        cashIn += collected;
                    }

                    (s.items || []).forEach(item => {
                        let invItem = inventory.find(x => String(x.id) === String(item.id) || x.name === item.name);
                        let buyPrice = (invItem && invItem.purchasePrice !== undefined) ? (parseFloat(invItem.purchasePrice) || 0) : (parseFloat(item.purchasePrice) || 0);
                        cogs += (buyPrice * (parseFloat(item.qty) || 1));
                    });
                });

                let grossMargin = sTotal - cogs;
                let netProfit = grossMargin - eTotal;
                let marginPct = sTotal > 0 ? ((netProfit / sTotal) * 100).toFixed(1) : '0.0';

                let dateLabel = dayDate.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
                let dayOfWeek = dayDate.toLocaleDateString('en-IN', { weekday: 'short' });

                rows.push([`"${dateLabel}"`, `"${dayOfWeek}"`, daySales.length, sTotal.toFixed(2), cogs.toFixed(2), grossMargin.toFixed(2), eTotal.toFixed(2), netProfit.toFixed(2), `"${marginPct}%"`, cashIn.toFixed(2), upiIn.toFixed(2)]);
            });

            let csvContent = rows.map(e => e.join(",")).join("\n");
            let blob = new Blob([csvContent], { type: 'text/csv' });
            let a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `Date_Wise_Profit_Analytics_${rangeKey}.csv`;
            a.click();
        }

        // ----------------------------------------------------
        // 3. SUPPLIER LEDGER, PURCHASE BILLS & PAYMENTS
        // ----------------------------------------------------
        function openSupplierModal() {
            editingSupplierId = null;
            document.getElementById('supplierModalTitle').innerText = 'Add New Supplier';
            document.getElementById('supName').value = '';
            document.getElementById('supCompany').value = '';
            document.getElementById('supMobile').value = '';
            document.getElementById('supWa').value = '';
            document.getElementById('supEmail').value = '';
            document.getElementById('supTax').value = '';
            document.getElementById('supAddress').value = '';
            document.getElementById('supState').value = '';
            document.getElementById('supTotalBought').value = '0';
            document.getElementById('supTotalPaid').value = '0';
            document.getElementById('supOpeningBalance').value = '0';
            document.getElementById('supTerms').value = 'Cash';
            document.getElementById('supNotes').value = '';
            calcSupplierBalancePreview();
            document.getElementById('supplierModal').style.display = 'flex';
        }

        function editSupplier(id) {
            let s = suppliers.find(x => String(x.id) === String(id));
            if(!s) return;
            editingSupplierId = s.id;
            document.getElementById('supplierModalTitle').innerText = 'Edit Supplier & Financials';
            document.getElementById('supName').value = s.name || '';
            document.getElementById('supCompany').value = s.company || '';
            document.getElementById('supMobile').value = s.phone || '';
            document.getElementById('supWa').value = s.wa || '';
            document.getElementById('supEmail').value = s.email || '';
            document.getElementById('supTax').value = s.tax || '';
            document.getElementById('supAddress').value = s.address || '';
            document.getElementById('supState').value = s.state || '';
            document.getElementById('supTotalBought').value = s.totalBought || 0;
            document.getElementById('supTotalPaid').value = s.totalPaid || 0;
            document.getElementById('supOpeningBalance').value = s.openingBalance || 0;
            document.getElementById('supTerms').value = s.terms || 'Cash';
            document.getElementById('supNotes').value = s.notes || '';
            calcSupplierBalancePreview();
            document.getElementById('supplierModal').style.display = 'flex';
        }

        function calcSupplierBalancePreview() {
            let bought = parseFloat(document.getElementById('supTotalBought').value) || 0;
            let paid = parseFloat(document.getElementById('supTotalPaid').value) || 0;
            let opening = parseFloat(document.getElementById('supOpeningBalance').value) || 0;
            let bal = (bought - paid) + opening;
            let preview = document.getElementById('supBalancePreview');
            if (bal > 0) {
                preview.innerText = `₹${bal.toFixed(2)} (Payable to Supplier)`;
                preview.style.color = 'var(--danger)';
            } else if (bal < 0) {
                preview.innerText = `₹${Math.abs(bal).toFixed(2)} (Advance Paid)`;
                preview.style.color = 'var(--success)';
            } else {
                preview.innerText = '₹0.00 (Settled)';
                preview.style.color = 'var(--text-main)';
            }
        }

        function saveSupplier() {
            let name = document.getElementById('supName').value.trim();
            let phone = document.getElementById('supMobile').value.trim();
            if (!name || !phone) return alert("Supplier Name and Mobile Number are required.");

            let totalBought = parseFloat(document.getElementById('supTotalBought').value) || 0;
            let totalPaid = parseFloat(document.getElementById('supTotalPaid').value) || 0;
            let openingBalance = parseFloat(document.getElementById('supOpeningBalance').value) || 0;
            let due = (totalBought - totalPaid) + openingBalance;

            let supData = {
                name: name,
                company: document.getElementById('supCompany').value.trim(),
                phone: phone,
                wa: document.getElementById('supWa').value.trim(),
                email: document.getElementById('supEmail').value.trim(),
                tax: document.getElementById('supTax').value.trim(),
                address: document.getElementById('supAddress').value.trim(),
                state: document.getElementById('supState').value.trim(),
                totalBought: totalBought,
                totalPaid: totalPaid,
                openingBalance: openingBalance,
                due: due,
                terms: document.getElementById('supTerms').value,
                notes: document.getElementById('supNotes').value.trim()
            };

            if (editingSupplierId) {
                let s = suppliers.find(x => String(x.id) === String(editingSupplierId));
                if(s) Object.assign(s, supData);
            } else {
                supData.id = Date.now().toString();
                supData.history = [];
                if (openingBalance !== 0) {
                    supData.history.push({
                        id: Date.now() + '_init',
                        date: new Date().toLocaleDateString(),
                        type: 'Opening',
                        ref: 'Initial Balance',
                        bought: openingBalance > 0 ? openingBalance : 0,
                        paid: openingBalance < 0 ? Math.abs(openingBalance) : 0,
                        balanceLeft: openingBalance
                    });
                }
                suppliers.push(supData);
            }

            saveToStorage();
            refreshDisplays();
            closeModals();
        }

        // LOG PURCHASE BILL FROM SUPPLIER
        function openSupplierPurchaseModal(supId = null) {
            const sel = document.getElementById('spBuy_supplierId');
            sel.innerHTML = suppliers.map(s => `<option value="${s.id}">${s.name} (${s.company || s.phone})</option>`).join('');
            if (supId) sel.value = supId;
            document.getElementById('spBuy_billAmount').value = '';
            document.getElementById('spBuy_billNo').value = '';
            document.getElementById('spBuy_paidNow').value = '0';
            document.getElementById('spBuy_desc').value = '';
            document.getElementById('supplierPurchaseModal').style.display = 'flex';
        }

        function saveSupplierPurchaseBill() {
            let supId = document.getElementById('spBuy_supplierId').value;
            let billAmount = parseFloat(document.getElementById('spBuy_billAmount').value) || 0;
            let paidNow = parseFloat(document.getElementById('spBuy_paidNow').value) || 0;
            let billNo = document.getElementById('spBuy_billNo').value.trim();
            let payMode = document.getElementById('spBuy_payMode').value;
            let desc = document.getElementById('spBuy_desc').value.trim();

            if (!supId) return alert("Please select a supplier.");
            if (billAmount <= 0) return alert("Please enter a valid bill amount.");
            if (paidNow < 0 || paidNow > billAmount) return alert("Paid amount cannot be negative or exceed bill total.");

            let s = suppliers.find(x => String(x.id) === String(supId));
            if (!s) return alert("Supplier not found.");

            s.totalBought = (parseFloat(s.totalBought) || 0) + billAmount;
            s.totalPaid = (parseFloat(s.totalPaid) || 0) + paidNow;
            s.due = (s.totalBought - s.totalPaid) + (parseFloat(s.openingBalance) || 0);

            if (!s.history || !Array.isArray(s.history)) s.history = [];
            s.history.push({
                id: Date.now().toString(),
                timestamp: Date.now(),
                date: new Date().toLocaleDateString(),
                type: 'Purchase',
                ref: billNo ? `Bill #${billNo}` : 'Direct Purchase',
                desc: desc || 'Inward goods purchase',
                bought: billAmount,
                paid: paidNow,
                balanceLeft: s.due
            });

            if (paidNow > 0) {
                expenses.push({
                    id: Date.now(),
                    timestamp: Date.now(),
                    cat: 'Raw Materials',
                    date: new Date().toLocaleDateString(),
                    desc: `Paid to ${s.name} for Bill ${billNo ? '#' + billNo : ''} (${payMode})`,
                    amt: paidNow
                });
            }

            saveToStorage();
            refreshDisplays();
            closeModals();
            alert(`✅ Purchase bill of ₹${billAmount.toFixed(2)} recorded for ${s.name}!\nNew Balance Left: ₹${s.due.toFixed(2)}`);
        }

        // LOG PAYMENT TO SUPPLIER
        let activePaymentSupplierId = null;
        function openSupplierPaymentModal(id) {
            let s = suppliers.find(x => String(x.id) === String(id) || (x.name && x.name === String(id)));
            if (!s) return alert("Supplier not found.");
            activePaymentSupplierId = s.id;
            let hiddenInput = document.getElementById('spId_payment');
            if (hiddenInput) hiddenInput.value = s.id;
            document.getElementById('spPay_supplierName').innerText = `${s.name} (${s.company || s.phone})`;
            let dueVal = s.due !== undefined ? (parseFloat(s.due) || 0) : ((parseFloat(s.totalBought) || 0) - (parseFloat(s.totalPaid) || 0) + (parseFloat(s.openingBalance) || 0));
            document.getElementById('spPay_currentDue').innerText = dueVal > 0 ? `₹${dueVal.toFixed(2)} (Payable)` : (dueVal < 0 ? `₹${Math.abs(dueVal).toFixed(2)} (Advance)` : `₹0.00`);
            document.getElementById('spAmountPaid').value = dueVal > 0 ? dueVal : '';
            document.getElementById('spPaymentNote').value = '';
            document.getElementById('supplierPaymentModal').style.display = 'flex';
        }

        function saveSupplierPayment() {
            try {
                let id = document.getElementById('spId_payment')?.value || activePaymentSupplierId;
                let amt = parseFloat(document.getElementById('spAmountPaid')?.value) || 0;
                let payMode = document.getElementById('spPaymentMode')?.value || 'Cash';
                let note = (document.getElementById('spPaymentNote')?.value || '').trim();

                if (amt <= 0) return alert("Please enter a valid payment amount greater than 0.");
                
                let s = suppliers.find(x => String(x.id) === String(id) || (x.name && x.name === String(id)));
                if (!s && activePaymentSupplierId) {
                    s = suppliers.find(x => String(x.id) === String(activePaymentSupplierId));
                }

                if (!s) {
                    return alert("Error: Supplier record could not be found. Please reopen the payment window.");
                }

                let curBought = parseFloat(s.totalBought) || 0;
                let curPaid = parseFloat(s.totalPaid) || 0;
                let openBal = parseFloat(s.openingBalance) || 0;

                s.totalPaid = curPaid + amt;
                s.due = curBought - s.totalPaid + openBal;

                if (!s.history || !Array.isArray(s.history)) s.history = [];
                s.history.push({
                    id: Date.now().toString(),
                    timestamp: Date.now(),
                    date: new Date().toLocaleDateString(),
                    type: 'Payment',
                    ref: payMode + (note ? ' - ' + note : ''),
                    bought: 0,
                    paid: amt,
                    balanceLeft: s.due
                });

                expenses.push({ 
                    id: Date.now(), 
                    timestamp: Date.now(),
                    cat: 'Raw Materials', 
                    date: new Date().toLocaleDateString(), 
                    desc: `Supplier Payment: ${s.name} (${payMode})`, 
                    amt: amt 
                });

                saveToStorage(); 
                refreshDisplays(); 
                closeModals(); 
                alert(`✅ Payment of ₹${amt.toFixed(2)} recorded for ${s.name}!\nRemaining Balance Left: ₹${s.due.toFixed(2)}`);
            } catch (err) {
                console.error("saveSupplierPayment error:", err);
                alert("Error recording payment: " + (err.message || err));
            }
        }

        // VIEW SUPPLIER STATEMENT / LEDGER
        function openSupplierLedgerModal(id) {
            let s = suppliers.find(x => String(x.id) === String(id));
            if (!s) return;
            activeLedgerSupId = s.id;

            document.getElementById('slModalTitle').innerText = `Statement: ${s.name}`;
            document.getElementById('slModalSubtitle').innerText = `${s.company ? s.company + ' | ' : ''}Phone: ${s.phone}`;
            document.getElementById('sl-tot-bought').innerText = '₹' + (s.totalBought || 0).toFixed(2);
            document.getElementById('sl-tot-paid').innerText = '₹' + (s.totalPaid || 0).toFixed(2);
            
            let dueVal = s.due !== undefined ? s.due : ((s.totalBought || 0) - (s.totalPaid || 0) + (s.openingBalance || 0));
            document.getElementById('sl-balance-left').innerText = (dueVal > 0 ? `₹${dueVal.toFixed(2)} (Due)` : (dueVal < 0 ? `₹${Math.abs(dueVal).toFixed(2)} (Adv)` : `₹0.00`));

            let history = s.history || [];
            if (history.length === 0) {
                document.getElementById('slLedgerBody').innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:15px;">No recorded transactions yet for this supplier.</td></tr>`;
            } else {
                document.getElementById('slLedgerBody').innerHTML = history.slice().reverse().map(h => `
                    <tr>
                        <td>${h.date}</td>
                        <td><span style="font-weight:bold; color:${h.type==='Purchase'?'var(--primary)':'var(--success)'};">${h.type}</span></td>
                        <td>${h.ref || h.desc || '--'}</td>
                        <td style="color:var(--primary);">${h.bought ? '₹' + Number(h.bought).toFixed(2) : '--'}</td>
                        <td style="color:var(--success); font-weight:bold;">${h.paid ? '₹' + Number(h.paid).toFixed(2) : '--'}</td>
                        <td style="font-weight:bold; color:${h.balanceLeft > 0 ? 'red' : 'green'};">₹${Number(h.balanceLeft || 0).toFixed(2)}</td>
                    </tr>
                `).join('');
            }

            document.getElementById('supplierLedgerModal').style.display = 'flex';
        }

        function sendSupplierStatementWA() {
            let s = suppliers.find(x => String(x.id) === String(activeLedgerSupId));
            if (!s) return;
            let phone = (s.wa || s.phone || '').replace(/\D/g, '');
            if (phone.length === 10) phone = '91' + phone;

            let msg = `🧾 *ACCOUNT STATEMENT - ${settings.name.toUpperCase()}*\n`;
            msg += `Supplier: *${s.name}*\n`;
            if (s.company) msg += `Company: ${s.company}\n`;
            msg += `Date: ${new Date().toLocaleDateString()}\n`;
            msg += `-----------------------------\n`;
            msg += `Total Purchases: ₹${(s.totalBought || 0).toFixed(2)}\n`;
            msg += `Total Amount Paid: ₹${(s.totalPaid || 0).toFixed(2)}\n`;
            msg += `*Balance Left / Due: ₹${(s.due || 0).toFixed(2)}*\n`;
            msg += `-----------------------------\n`;
            msg += `Thank you for your business!`;

            if (phone.length >= 10) {
                window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
            } else {
                alert("Supplier mobile number is missing or invalid.");
            }
        }

        // --- JOB CARDS LOGIC ---
        function openJobCardModal() {
            document.getElementById('jcCustomer').innerHTML = customers.map(c => `<option value="${c.id}">${c.name} ${c.phone !== '--' ? '- '+c.phone : ''}</option>`).join('');
            document.getElementById('jcExpDate').value = ''; document.getElementById('jcDevice').value = '';
            document.getElementById('jcTotal').value = ''; document.getElementById('jcNotes').value = '';
            document.getElementById('jcAdvance').value = ''; document.getElementById('jcDue').value = '';
            document.getElementById('jobCardModal').style.display = 'flex';
        }

        function calcJcDue() {
            let t = parseFloat(document.getElementById('jcTotal').value) || 0;
            let a = parseFloat(document.getElementById('jcAdvance').value) || 0;
            document.getElementById('jcDue').value = Math.max(0, t - a).toFixed(2);
        }

        function saveJobCard() {
            let cid = document.getElementById('jcCustomer').value;
            let c = customers.find(x => String(x.id) === String(cid));
            let expDate = document.getElementById('jcExpDate').value;
            let device = document.getElementById('jcDevice').value;
            let total = parseFloat(document.getElementById('jcTotal').value) || 0;
            let advance = parseFloat(document.getElementById('jcAdvance').value) || 0;
            let notes = document.getElementById('jcNotes').value;
            let due = Math.max(0, total - advance);

            if(!device || total <= 0) return alert("Please enter device and total price.");

            let saleId = (Date.now()).toString().slice(-6);
            let artUrl = (document.getElementById('jcArtworkUrl') ? document.getElementById('jcArtworkUrl').value.trim() : '');
            let finalArtwork = tempJobArtwork || artUrl || '';
            let nowJob = new Date();
            let newJob = {
                id: saleId,
                timestamp: nowJob.getTime(),
                isoDate: nowJob.toISOString(),
                isJobCard: true,
                jobDevice: device,
                jobExpDate: expDate,
                jobNotes: notes,
                jobArtwork: finalArtwork,
                date: nowJob.toLocaleString(),
                cust: c ? c.name : 'Customer',
                custId: c ? c.id : null,
                phone: c ? c.phone : '--',
                total: total,
                tax: 0,
                taxMode: 'EXCLUSIVE',
                due: due,
                advancePaid: advance,
                discount: 0,
                loyaltyUsed: 0,
                earnedPoints: Math.floor(total / 100),
                shipping: 0,
                payMode: 'Cash',
                items: [{ id: 'JC_ITEM', name: "Custom Job: " + device, qty: 1, price: total, unit: 'pcs' }],
                returned: false,
                orderStatus: 'Designing',
                cashier: currentStaffName
            };

            sales.push(newJob);
            if(c) { c.spent += total; c.due = (c.due || 0) + due; c.points = (c.points || 0) + newJob.earnedPoints; }

            saveToStorage(); refreshDisplays(); closeModals(); clearJobArtwork();
            generateReceiptHTML(newJob);
            setTimeout(() => { executePrint(); }, 350);
        }

        // TAX & REPORTS GENERATION
        function resetReportDates() {
            document.getElementById('repFromDate').value = '';
            document.getElementById('repToDate').value = '';
            generateReport();
        }
        function generateReport() {
            let from = document.getElementById('repFromDate').value;
            let to = document.getElementById('repToDate').value;
            
            let filteredSales = sales.filter(s => {
                if (s.returned) return false;
                let sDate = getIsoDateString(s.date);
                if (from && sDate && sDate < from) return false;
                if (to && sDate && sDate > to) return false;
                return true;
            });

            let filteredExpenses = expenses.filter(e => {
                let eDate = getIsoDateString(e.date);
                if (from && eDate && eDate < from) return false;
                if (to && eDate && eDate > to) return false;
                return true;
            });

            let totSales = filteredSales.reduce((a,b)=>a+b.total, 0);
            let totTax = filteredSales.reduce((a,b)=>a+(b.tax||0), 0);
            let totExp = filteredExpenses.reduce((a,b)=>a+b.amt, 0);

            document.getElementById('rep-total-sales').innerText = "₹" + totSales.toFixed(2);
            document.getElementById('rep-total-tax').innerText = "₹" + totTax.toFixed(2);
            document.getElementById('rep-total-exp').innerText = "₹" + totExp.toFixed(2);
            document.getElementById('rep-net-profit').innerText = "₹" + (totSales - totExp).toFixed(2);

            document.getElementById('reportTableBody').innerHTML = filteredSales.map(s => `
                <tr>
                    <td>#${s.id}</td><td>${s.date.split(',')[0]}</td><td>${s.cust}</td>
                    <td>₹${(s.total - (s.tax||0)).toFixed(2)}</td>
                    <td>₹${((s.tax||0)/2).toFixed(2)}</td><td>₹${((s.tax||0)/2).toFixed(2)}</td>
                    <td><b>₹${s.total.toFixed(2)}</b></td><td><small>${s.cashier || 'Admin'}</small></td>
                </tr>
            `).join('');
        }

        function exportReportsCSV(type) {
            let csv = "";
            if (type === 'sales') {
                csv = "Invoice_ID,Date,Customer,Phone,Taxable_Amount,CGST,SGST,Total_Amount,Cashier\n";
                sales.filter(s => !s.returned).forEach(s => {
                    let taxable = (s.total - (s.tax || 0)).toFixed(2);
                    let halfTax = ((s.tax || 0) / 2).toFixed(2);
                    csv += `"${s.id}","${s.date}","${s.cust}","${s.phone||''}","${taxable}","${halfTax}","${halfTax}","${s.total.toFixed(2)}","${s.cashier||'Admin'}"\n`;
                });
            } else {
                csv = "Date,Category,Description,Amount\n";
                expenses.forEach(e => {
                    csv += `"${e.date}","${e.cat||'Other'}","${e.desc}","${e.amt}"\n`;
                });
            }
            const blob = new Blob([csv], { type: 'text/csv' });
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `BillingHub_${type.toUpperCase()}_Report.csv`; a.click();
        }

        // CHARTS
        function updateCharts() {
            const sCtx = document.getElementById('salesChart'); const pCtx = document.getElementById('expensePieChart');
            if(!sCtx || !pCtx) return;
            let dates = [], sData = [], eData = [];
            for(let i=6; i>=0; i--) {
                let d = new Date(); d.setDate(d.getDate() - i); dates.push(d.toLocaleDateString('en-US', {weekday:'short'})); 
                sData.push(sales.filter(s => (s.timestamp || s.isoDate || s.date) && isSameDay(s.timestamp || s.isoDate || s.date, d) && !s.returned).reduce((a,b)=>a+(parseFloat(b.total)||0), 0));
                eData.push(expenses.filter(e => (e.timestamp || e.isoDate || e.date) && isSameDay(e.timestamp || e.isoDate || e.date, d)).reduce((a,b)=>a+(parseFloat(b.amt)||0), 0));
            }
            if(salesChartInstance) salesChartInstance.destroy();
            salesChartInstance = new Chart(sCtx, { type: 'line', data: { labels: dates, datasets: [{ label: 'Sales (₹)', data: sData, borderColor: '#007bff', backgroundColor:'rgba(0,123,255,0.1)', fill:true, tension:0.3 }, { label: 'Expenses (₹)', data: eData, borderColor: '#dc3545', backgroundColor:'rgba(220,53,69,0.1)', fill:true, tension:0.3 }] }, options: { responsive: true, maintainAspectRatio: false } });

            let catTotals = {}; expenses.forEach(e => { catTotals[e.cat||'Other'] = (catTotals[e.cat||'Other'] || 0) + (parseFloat(e.amt) || 0); });
            if(pieChartInstance) pieChartInstance.destroy();
            pieChartInstance = new Chart(pCtx, { type: 'doughnut', data: { labels: Object.keys(catTotals), datasets: [{ data: Object.values(catTotals), backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6c757d', '#17a2b8', '#6610f2'] }] }, options: { responsive: true, maintainAspectRatio: false } });
        }

        // BARCODE CAMERA
        function openCameraScanner() { document.getElementById('scannerModal').style.display = 'flex'; html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 250, height: 250} }, false); html5QrcodeScanner.render((code) => { handleBarcodeScan(code); closeScanner(); }, () => {}); }
        function closeScanner() { if(html5QrcodeScanner) html5QrcodeScanner.clear(); document.getElementById('scannerModal').style.display = 'none'; }
        function handleBarcodeScan(code) { const p = inventory.find(x => (x.barcode && x.barcode.toLowerCase() === code.toLowerCase()) || x.id.toString() === code); if (p) { addToCart(p); document.getElementById('posSearch').value = ''; refreshDisplays(); } else alert("Item not found"); }

        // PRODUCT & INVENTORY
        function openProductModal() {
            tempProductImg = '';
            let pPrev = document.getElementById('pImgPreview');
            if (pPrev) { pPrev.src = ''; pPrev.style.display = 'none'; }
            let pUrl = document.getElementById('pImageUrl');
            if (pUrl) pUrl.value = '';
            let pFile = document.getElementById('pImgFile');
            if (pFile) pFile.value = '';
            document.getElementById('productModal').style.display = 'flex';
        }
        function editProduct(id) {
            const p = inventory.find(x => String(x.id) === String(id)); if (!p) return;
            editingProductId = p.id;
            document.getElementById('pName').value = p.name; document.getElementById('pBarcode').value = p.barcode || '';
            document.getElementById('pPurchasePrice').value = p.purchasePrice || 0; document.getElementById('pPrice').value = p.price;
            document.getElementById('pResellerPrice').value = p.resellerPrice || p.price; document.getElementById('pStock').value = p.stock;
            document.getElementById('pCat').value = p.category || 'General'; document.getElementById('pSupplier').value = p.supplier || 'None';
            document.getElementById('pBrand').value = p.brand || ''; document.getElementById('pUnit').value = p.unit || 'pcs';
            document.getElementById('pWarranty').value = p.warranty || '';
            tempProductImg = p.image || '';
            let pPrev = document.getElementById('pImgPreview');
            if (pPrev) {
                if (p.image) { pPrev.src = p.image; pPrev.style.display = 'block'; }
                else { pPrev.src = ''; pPrev.style.display = 'none'; }
            }
            let pUrl = document.getElementById('pImageUrl');
            if (pUrl) pUrl.value = (p.image && !p.image.startsWith('data:')) ? p.image : '';
            document.getElementById('productModal').style.display = 'flex';
        }
        function saveProduct() {
            const name = document.getElementById('pName').value; const barcode = document.getElementById('pBarcode').value;
            const purchasePrice = parseFloat(document.getElementById('pPurchasePrice').value) || 0;
            const price = parseFloat(document.getElementById('pPrice').value) || 0;
            const resellerPrice = parseFloat(document.getElementById('pResellerPrice').value) || price;
            const stock = parseFloat(document.getElementById('pStock').value) || 0;
            const category = document.getElementById('pCat').value; const supplier = document.getElementById('pSupplier').value;
            const brand = document.getElementById('pBrand').value; const unit = document.getElementById('pUnit').value;
            const warranty = document.getElementById('pWarranty').value;
            const image = tempProductImg || document.getElementById('pImageUrl').value.trim() || '';
            if (editingProductId) {
                const p = inventory.find(x => String(x.id) === String(editingProductId));
                if (p) { Object.assign(p, { name, barcode, purchasePrice, price, resellerPrice, stock, category, supplier, brand, unit, warranty, image }); }
                logAudit('PRODUCT_SAVED', `Updated product ${name} (Stock: ${stock}, Price: ₹${price})`);
            } else {
                inventory.push({ id: Date.now().toString(), name, barcode, purchasePrice, price, resellerPrice, stock, category, supplier, brand, unit, warranty, image });
                logAudit('PRODUCT_SAVED', `Added new product ${name} (Stock: ${stock}, Price: ₹${price})`);
            }
            closeModals(); refreshDisplays();
        }

        // EXPENSE RECEIPT
        function handleReceiptUpload(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onloadend = () => { tempExpReceiptImg = reader.result; };
                reader.readAsDataURL(file);
            }
        }
        function openExpenseModal() { tempExpReceiptImg = ""; document.getElementById('expenseModal').style.display = 'flex'; }
        function saveExpense() {
            let cat = document.getElementById('eCat').value;
            let desc = document.getElementById('eDesc').value;
            let amt = parseFloat(document.getElementById('eAmt').value) || 0;
            if (amt <= 0) return alert("Enter valid amount");
            expenses.push({ id: Date.now(), cat, date: new Date().toLocaleDateString(), desc, amt, receipt: tempExpReceiptImg });
            closeModals(); refreshDisplays();
        }
        function viewReceipt(id) {
            let e = expenses.find(x => String(x.id) === String(id));
            if (e && e.receipt) {
                document.getElementById('receiptPreviewImg').src = e.receipt;
                document.getElementById('viewReceiptModal').style.display = 'flex';
            }
        }

        // PARTIAL RETURN
        function openPartialReturnModal(saleId) {
            let s = sales.find(x => x.id === saleId);
            if (!s) return;
            document.getElementById('returnSaleId').value = saleId;
            let container = document.getElementById('returnItemsContainer');
            container.innerHTML = s.items.map((i, idx) => `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid var(--border-color);">
                    <div>
                        <b>${i.name}</b> <br><small>Bought: ${i.qty} @ ₹${i.price}</small>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <label style="font-size:0.8em;">Return Qty:</label>
                        <input type="number" min="0" max="${i.qty}" value="0" step="1" class="return-qty-input" data-idx="${idx}" data-price="${i.price}" oninput="calcReturnTotal()" style="width:60px; padding:4px;">
                    </div>
                </div>
            `).join('');
            calcReturnTotal();
            document.getElementById('partialReturnModal').style.display = 'flex';
        }

        function calcReturnTotal() {
            let refund = 0;
            document.querySelectorAll('.return-qty-input').forEach(input => {
                let q = parseFloat(input.value) || 0;
                let p = parseFloat(input.getAttribute('data-price')) || 0;
                refund += (q * p);
            });
            document.getElementById('returnRefundTotal').innerText = "₹" + refund.toFixed(2);
        }

        function submitPartialReturn() {
            let saleId = document.getElementById('returnSaleId').value;
            let s = sales.find(x => x.id === saleId);
            if (!s) return;

            let totalRefund = 0;
            let hasReturns = false;

            document.querySelectorAll('.return-qty-input').forEach(input => {
                let q = parseFloat(input.value) || 0;
                let idx = parseInt(input.getAttribute('data-idx'));
                if (q > 0) {
                    hasReturns = true;
                    let item = s.items[idx];
                    let refundAmt = q * item.price;
                    totalRefund += refundAmt;

                    let invItem = inventory.find(x => String(x.id) === String(item.id));
                    if (invItem) invItem.stock += q;

                    item.qty -= q; 
                }
            });

            if (!hasReturns) return alert("Select at least 1 item to return.");

            let c = customers.find(x => x.name === s.cust);
            if (c) {
                c.spent -= totalRefund;
                if (s.due > 0) {
                    let dueDeduct = Math.min(s.due, totalRefund);
                    s.due -= dueDeduct;
                    c.due = Math.max(0, (c.due || 0) - dueDeduct);
                }
            }

            s.total -= totalRefund;
            s.items = s.items.filter(i => i.qty > 0);
            if (s.items.length === 0) s.returned = true;

            saveToStorage(); 
            closeModals(); 
            refreshDisplays(); 
            alert(`Returned ₹${totalRefund.toFixed(2)} worth of items successfully!`);
        }

        // CART & BILLING
        function addToCart(p) {
            let ex = cart.find(c => c.id === p.id);
            if ((ex ? ex.qty + 1 : 1) > p.stock) return alert(`Not enough stock! Only ${p.stock} available.`);
            let cid = document.getElementById('posCustomerSelect').value;
            let cust = customers.find(x => String(x.id) === String(cid));
            let activePrice = (cust && cust.type === 'Reseller' && p.resellerPrice) ? p.resellerPrice : p.price;
            if (ex) ex.qty++; else cart.push({ ...p, price: activePrice, qty: 1 });
            updateCart();
        }
        function updateCartPrices() {
            let cid = document.getElementById('posCustomerSelect').value;
            let isReseller = customers.find(x => String(x.id) === String(cid))?.type === 'Reseller';
            cart.forEach(item => {
                if(String(item.id).startsWith('quick_')) return;
                let inv = inventory.find(x => String(x.id) === String(item.id));
                if(inv) item.price = (isReseller && inv.resellerPrice) ? inv.resellerPrice : inv.price;
            });
            updateCart();
        }
        function removeFromCart(id) { cart = cart.filter(c => String(c.id) !== String(id)); updateCart(); }
        function decreaseQty(id) { let item = cart.find(c => String(c.id) === String(id)); if(item) { if(item.qty > 1) item.qty--; else cart = cart.filter(c => String(c.id) !== String(id)); updateCart(); } }
        function increaseQty(id) { let item = cart.find(c => String(c.id) === String(id)); if(item) { let inv = inventory.find(x => String(x.id) === String(item.id)); if(inv && item.qty + 1 > inv.stock) return alert("Low stock"); item.qty++; updateCart(); } }
        
        function updateCart() {
            let cid = document.getElementById('posCustomerSelect').value; let c = customers.find(x => String(x.id) === String(cid));
            document.getElementById('availPoints').innerText = c ? (c.points || 0) : 0;
            let subtotal = 0;
            document.getElementById('cartBody').innerHTML = cart.map(i => {
                subtotal += i.price * i.qty;
                return `<tr><td style="color:red; cursor:pointer;" onclick="removeFromCart('${i.id}')">✕</td><td>${i.name} <div style="display:inline-flex; align-items:center; gap:5px; margin-left:8px; background:var(--bg-body); padding:2px 4px; border-radius:4px; border:1px solid var(--border-color);"><span style="cursor:pointer; padding:0 6px; font-weight:bold; user-select:none;" onclick="decreaseQty('${i.id}')">-</span><span style="font-size:0.9em; font-weight:bold; min-width:15px; text-align:center;">${i.qty}</span><span style="cursor:pointer; padding:0 6px; font-weight:bold; user-select:none;" onclick="increaseQty('${i.id}')">+</span></div></td><td align="right">₹${(i.price*i.qty).toFixed(2)}</td></tr>`;
            }).join('');
            let discInput = parseFloat(document.getElementById('posDiscount').value) || 0;
            if (userRole === 'staff' && settings.staffMaxDisc !== undefined && settings.staffMaxDisc >= 0) {
                let discType = document.getElementById('posDiscountType').value;
                let discPct = discType === 'percent' ? discInput : (subtotal > 0 ? (discInput / subtotal) * 100 : 0);
                if (discPct > settings.staffMaxDisc) {
                    alert(`Staff discount limit is ${settings.staffMaxDisc}%. Capping discount to allowed limit.`);
                    if (discType === 'percent') {
                        discInput = settings.staffMaxDisc;
                        document.getElementById('posDiscount').value = settings.staffMaxDisc;
                    } else {
                        discInput = (subtotal * settings.staffMaxDisc) / 100;
                        document.getElementById('posDiscount').value = discInput.toFixed(2);
                    }
                }
            }
            let discount = document.getElementById('posDiscountType').value === 'percent' ? (subtotal * (discInput / 100)) : discInput;
            let loyaltyUsed = Math.min(parseFloat(document.getElementById('posLoyalty').value) || 0, c ? c.points||0 : 0);
            let taxRate = parseFloat(document.getElementById('posTax').value) || settings.taxRate || 0;
            let taxable = Math.max(0, subtotal - discount);
            let taxAmt = settings.taxMode === 'INCLUSIVE' ? taxable - (taxable / (1 + taxRate/100)) : taxable * (taxRate/100);
            let shipping = parseFloat(document.getElementById('posShipping').value) || 0;
            let grand = Math.max(0, taxable + (settings.taxMode==='INCLUSIVE'?0:taxAmt) + shipping - loyaltyUsed);
            document.getElementById('grandTotal').innerText = "₹" + grand.toFixed(2);
            let adv = document.getElementById('posAdvance').value !== "" ? (parseFloat(document.getElementById('posAdvance').value) || 0) : grand;
            document.getElementById('dueTotal').innerText = "₹" + Math.max(0, grand - adv).toFixed(2);
        }

        // COMPLETE SALE (AUTOMATICALLY TAGS RESELLER ORDERS)
        function completeSale(action = 'print') {
            if (cart.length === 0) return;
            let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹',''));
            let due = parseFloat(document.getElementById('dueTotal').innerText.replace('₹','')) || 0;
            let cid = document.getElementById('posCustomerSelect').value;
            let c = customers.find(x => String(x.id) === String(cid));
            let saleId = getNextInvoiceNumber();
            let payMode = document.getElementById('posPayMode').value;
            let splitCash = 0, splitUpi = 0;
            if (payMode === 'Split') {
                splitCash = parseFloat(document.getElementById('posSplitCash')?.value) || 0;
                splitUpi = parseFloat(document.getElementById('posSplitUpi')?.value) || 0;
                let paidNow = document.getElementById('posAdvance').value !== "" ? (parseFloat(document.getElementById('posAdvance').value) || 0) : total;
                if (Math.abs((splitCash + splitUpi) - paidNow) > 1) {
                    if (!confirm(`Split payment sum (₹${(splitCash + splitUpi).toFixed(2)}) does not match paid amount (₹${paidNow.toFixed(2)}). Continue anyway?`)) {
                        return;
                    }
                }
            }
            let isReseller = c && c.type === 'Reseller';
            
            let nowSale = new Date();
            let newSale = { 
                id: saleId, 
                timestamp: nowSale.getTime(),
                date: nowSale.toLocaleString(), 
                cust: c ? c.name : 'Walk-in', 
                custId: c ? c.id : null,
                phone: c ? c.phone : '--', 
                total, 
                due, 
                items: JSON.parse(JSON.stringify(cart)), 
                cashier: currentStaffName, 
                returned: false, 
                payMode: payMode,
                splitCash: payMode === 'Split' ? splitCash : 0,
                splitUpi: payMode === 'Split' ? splitUpi : 0,
                isResellerOrder: isReseller
            };

            if (currentAppliedCoupon) {
                newSale.couponCode = currentAppliedCoupon.code;
                currentAppliedCoupon.timesUsed = (currentAppliedCoupon.timesUsed || 0) + 1;
                logAudit('COUPON_USED', `Applied coupon ${currentAppliedCoupon.code} on Bill #${saleId}`);
            }
            sales.push(newSale);
            logAudit('BILL_CREATED', `Generated Bill #${saleId} for ₹${total.toFixed(2)} (${payMode}) to ${c ? c.name : 'Walk-in'}`);
            if(c) { c.spent = (parseFloat(c.spent) || 0) + total; c.due = (parseFloat(c.due) || 0) + due; }
            cart.forEach(ci => { let inv = inventory.find(x => String(x.id) === String(ci.id)); if(inv) inv.stock -= ci.qty; });
            
            // Instantly save to local storage and sync to Cloud
            saveToStorage();
            refreshDisplays();

            generateReceiptHTML(newSale);
            if(action === 'print') { setTimeout(() => { executePrint(); resetCart(); }, 350); }
            else { sendWhatsApp(saleId); resetCart(); }
        }

        function resetCart() { 
            cart = []; 
            document.getElementById('posDiscount').value = ''; 
            document.getElementById('posAdvance').value = ''; 
            removeAppliedCoupon(); 
            if (document.getElementById('posPayMode')) {
                document.getElementById('posPayMode').value = 'Cash';
                handlePayModeChange();
            }
            updateCart(); 
        }

        // PRINT TEMPLATE
        function generateReceiptHTML(s) {
            let pSize = settings.printerSize || 'A4';
            let printDate = s.date.split(',')[0];
            let subTotal = s.items.reduce((sum, item) => sum + (item.price * item.qty), 0);
            let discount = (subTotal - s.total) > 0 ? (subTotal - s.total) : 0; 
            let upiId = settings.upiId || "8726195000@ybl";
            let invTitle = settings.invoiceTitle || 'TAX INVOICE';
            let invColor = settings.invoiceAccentColor || '#007bff';
            let showLogo = settings.showLogo !== false;
            let showAddress = settings.showAddress !== false;
            let showGst = settings.showGst !== false;
            let showQr = settings.showQr !== false;
            let showStaff = settings.showStaff !== false;
            let showDue = settings.showCustomerDue !== false;
            let showTerms = settings.showTerms !== false;
            let showFooter = settings.showFooter !== false;
            let termsText = settings.termsAndConditions || '1. Goods once sold will not be returned without original receipt.\n2. Warranty claims as per manufacturer policy.\n3. Custom printed/laminated items cannot be cancelled once processed.\n4. Subject to local jurisdiction only.';
            let termsListHTML = termsText.split('\n').filter(t => t.trim()).map(t => `<li class="flex gap-1"><span class="text-green-700">✔</span> ${t.trim()}</li>`).join('');
            let footerGreeting = settings.footerGreeting || 'Thank you for your business! Have a great day! 🙏';

            if (pSize === '58mm' || pSize === '80mm') {
                let thermalWidth = pSize === '58mm' ? '58mm' : '80mm';
                let fontSize = pSize === '58mm' ? '11px' : '14px';
                
                let itemsHTML = s.items.map(item => `
                    <tr>
                        <td style="text-align:left; padding:2px 0;">${item.name}</td>
                        <td style="text-align:center; padding:2px 0;">${item.qty}</td>
                        <td style="text-align:right; padding:2px 0;">${(item.price * item.qty).toFixed(2)}</td>
                    </tr>
                `).join('');

                let thermalTermsHTML = showTerms ? `
                    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; margin-top: 5px;"></div>
                    <div style="font-size:9px; text-align:left; margin-bottom:5px;">
                        <b>Terms:</b> ${termsText.replace(/\n/g, ' ')}
                    </div>
                ` : '';

                document.getElementById('receipt-print-area').innerHTML = `
                <div style="width: ${thermalWidth}; margin: 0 auto; font-family: sans-serif; font-size: ${fontSize}; color: #000; background: #fff; padding: 2px; text-align:center;">
                    <div style="margin-bottom: 5px;">
                        <h2 style="margin: 0; font-size: 1.5em; font-weight:900;">${settings.name.toUpperCase()}</h2>
                        ${showAddress ? `<p style="margin: 2px 0;">${settings.city}</p><p style="margin: 2px 0;">Ph: ${settings.phone || ''}</p>` : ''}
                        ${(showGst && settings.gst) ? `<p style="margin: 2px 0;">GST: ${settings.gst}</p>` : ''}
                    </div>
                    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px;"></div>
                    <div style="text-align:center; font-weight:bold; margin-bottom:3px;">${invTitle}</div>
                    <div style="text-align:left;">
                        <p style="margin: 2px 0;">Bill No: #${s.id}</p>
                        <p style="margin: 2px 0;">Date: ${printDate}</p>
                        <p style="margin: 2px 0;">Cust: ${s.cust}</p>
                        ${showStaff ? `<p style="margin: 2px 0;">Cashier: ${s.cashier || 'Admin'}</p>` : ''}
                        ${s.payMode === 'Split' ? `<p style="margin: 2px 0; font-weight:bold;">Paid via: SPLIT (Cash ₹${(s.splitCash||0).toFixed(2)} + UPI ₹${(s.splitUpi||0).toFixed(2)})</p>` : `<p style="margin: 2px 0;">Paid via: ${s.payMode || 'Cash'}</p>`}
                    </div>
                    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; margin-top: 5px;"></div>
                    <table style="width: 100%; border-collapse: collapse; font-size: ${fontSize};">
                        <thead>
                            <tr>
                                <th style="text-align:left; border-bottom: 1px solid #000;">Item</th>
                                <th style="text-align:center; border-bottom: 1px solid #000;">Qty</th>
                                <th style="text-align:right; border-bottom: 1px solid #000;">Amt</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHTML}
                        </tbody>
                    </table>
                    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; margin-top: 5px;"></div>
                    <table style="width: 100%; font-size: ${fontSize};">
                        <tr><td style="text-align:left;">Subtotal:</td><td style="text-align:right;">${subTotal.toFixed(2)}</td></tr>
                        ${discount > 0 ? `<tr><td style="text-align:left;">Discount:</td><td style="text-align:right;">-${discount.toFixed(2)}</td></tr>` : ''}
                        ${(showDue && s.due > 0) ? `<tr><td style="text-align:left; color:red;">Due:</td><td style="text-align:right; color:red;">${s.due.toFixed(2)}</td></tr>` : ''}
                        <tr><td style="text-align:left; font-weight:bold; font-size:1.2em;">Total:</td><td style="text-align:right; font-weight:bold; font-size:1.2em;">${s.total.toFixed(2)}</td></tr>
                    </table>
                    ${thermalTermsHTML}
                    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; margin-top: 5px;"></div>
                    <div style="margin-top: 5px;">
                        ${showQr ? `
                        <p style="margin: 2px 0; font-weight:bold;">Pay via UPI</p>
                        <div id="bill-qrcode" style="display:flex; justify-content:center; margin: 5px 0;"></div>
                        ` : ''}
                        ${showFooter ? `<p style="margin: 5px 0 0 0; font-weight:bold;">${footerGreeting}</p>` : ''}
                    </div>
                </div>`;

                if (showQr) {
                    const upiPaymentString = `upi://pay?pa=${upiId}&pn=${encodeURIComponent(settings.name)}&am=${s.total}&cu=INR`;
                    document.getElementById("bill-qrcode").innerHTML = "";
                    new QRCode(document.getElementById("bill-qrcode"), {
                        text: upiPaymentString,
                        width: 100,
                        height: 100,
                        colorDark : "#000000",
                        colorLight : "#ffffff",
                        correctLevel : QRCode.CorrectLevel.L
                    });
                }
            } else {
                let itemsHTML = s.items.map((item, index) => `
                    <tr class="h-7 border-b border-gray-400 border-dotted">
                        <td class="border-x border-gray-400 text-center">${index + 1}</td>
                        <td class="border-x border-gray-400 px-2 font-semibold text-xs">${item.name}</td>
                        <td class="border-x border-gray-400 text-center">${item.qty}</td>
                        <td class="border-x border-gray-400 text-center">${item.price.toFixed(2)}</td>
                        <td class="border-x border-gray-400 text-center">${(item.price * item.qty).toFixed(2)}</td>
                    </tr>
                `).join('');

                for (let i = s.items.length; i < 5; i++) {
                    itemsHTML += `
                    <tr class="h-7 border-b border-gray-400 border-dotted">
                        <td class="border-x border-gray-400 text-center">${i + 1}</td>
                        <td class="border-x border-gray-400"></td>
                        <td class="border-x border-gray-400"></td>
                        <td class="border-x border-gray-400"></td>
                        <td class="border-x border-gray-400"></td>
                    </tr>`;
                }

                let profilePicSrc = settings.profilePic ? settings.profilePic : 'https://via.placeholder.com/150';
                let upiChecked = s.payMode === 'UPI' ? 'checked' : '';
                let cashChecked = s.payMode === 'Cash' ? 'checked' : '';
                let cardChecked = s.payMode === 'Card' ? 'checked' : '';
                let shopCity = settings.city ? settings.city + ', Sultanpur' : 'Sultanpur, Sultanpur';

                let logoBlock = showLogo ? `
                    <div class="w-32 h-32 flex items-center justify-center">
                        <img src="${profilePicSrc}" alt="Logo" class="w-full h-full object-contain" />
                    </div>
                ` : '';

                let qrBlock = showQr ? `
                    <div class="w-[25%] flex flex-col items-center justify-start mt-2">
                        <span class="text-green-700 font-bold text-xs mb-1">SCAN & PAY</span>
                        <div id="bill-qrcode" class="w-28 h-28 border-2 border-black flex items-center justify-center bg-white p-1"></div>
                        <span class="text-[10px] font-bold mt-1">UPI Accepted Here</span>
                    </div>
                ` : '';

                let termsBlock = showTerms ? `
                    <h4 class="text-orange-500 font-bold text-xs mt-4 mb-1">TERMS & CONDITIONS</h4>
                    <ul class="text-[9px] font-semibold space-y-1">
                        ${termsListHTML}
                    </ul>
                ` : '';

                document.getElementById('receipt-print-area').innerHTML = `
                <div class="w-full max-w-[800px] bg-white border border-gray-200 text-gray-800 font-sans shadow-lg print:shadow-none print:border-none print:m-0 print:p-0 mx-auto">
                    <div class="px-8 pt-6 pb-2 text-center relative">
                        <div class="flex justify-between items-center">
                            ${logoBlock}
                            <div class="flex-1">
                                <div class="inline-block px-4 py-1 rounded text-xs font-bold uppercase tracking-wider mb-2 text-white" style="background:${invColor};">${invTitle}</div>
                                <h1 class="text-6xl font-black text-orange-600 tracking-wide m-0 leading-none">${settings.name.toUpperCase()}</h1>
                                <div class="flex items-center justify-center gap-4 mt-2">
                                    <div class="h-1 w-16 bg-green-700"></div>
                                    <h2 class="text-5xl font-black text-green-700 m-0 leading-none">HUB</h2>
                                    <div class="h-1 w-16 bg-green-700"></div>
                                </div>
                                <p class="mt-3 text-sm italic font-semibold text-gray-700">
                                    Tera Style <span class="text-orange-500 px-1">◆</span> Teri Choice <span class="text-orange-500 px-1">◆</span> Lamination Hub Always Right
                                </p>
                            </div>
                        </div>
                    </div>

                    ${showAddress ? `
                    <div class="flex justify-between items-center border-y-2 border-gray-300 py-2 px-8 mx-4 text-sm font-semibold">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-location-dot text-[#d6336c] text-xl"></i>
                            <div class="leading-tight text-gray-800"><p>${shopCity}</p><p>Uttar Pradesh - 228151</p></div>
                        </div>
                        <div class="flex items-center gap-2 border-x-2 border-gray-300 px-6">
                            <i class="fa-solid fa-phone text-[#d6336c] text-xl"></i>
                            <span class="text-lg text-gray-800">${settings.phone || '8726195000'}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-brands fa-instagram text-[#d6336c] text-xl"></i>
                            <span class="text-gray-800">${settings.instagram || 'Lamination_Hub_2.0'}</span>
                        </div>
                    </div>` : ''}

                    <div class="mt-4 flex flex-col items-center">
                        <span class="bg-green-700 text-white px-6 py-1 rounded-full text-xs font-bold tracking-wider">OUR SERVICES & PRODUCTS</span>
                        <div class="flex justify-between w-full px-8 mt-4">
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-mobile-screen"></i></div><span class="text-[9px] font-semibold">Mobile Skin</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-laptop"></i></div><span class="text-[9px] font-semibold">Laptop Skin</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-camera"></i></div><span class="text-[9px] font-semibold">DSLR Skin</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-image"></i></div><span class="text-[9px] font-semibold">Photo Frame</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-mug-hot"></i></div><span class="text-[9px] font-semibold">Premium Mug</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-shirt"></i></div><span class="text-[9px] font-semibold">T-Shirt</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-key"></i></div><span class="text-[9px] font-semibold">Keychain</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-couch"></i></div><span class="text-[9px] font-semibold">Pillow</span></div>
                            <div class="flex flex-col items-center gap-1"><div class="w-10 h-10 border border-orange-300 rounded flex items-center justify-center bg-orange-50 text-orange-600 text-xl"><i class="fa-solid fa-id-card"></i></div><span class="text-[9px] font-semibold text-center leading-tight">PVC Card</span></div>
                        </div>
                    </div>

                    <div class="flex justify-between px-8 mt-6">
                        <div class="w-[60%] space-y-3 font-semibold text-sm">
                            <div class="flex items-center gap-2"><i class="fa-solid fa-user text-purple-700"></i><span class="w-24">Cust Name :</span><span class="border-b border-black flex-1 font-bold">${s.cust}</span></div>
                            <div class="flex items-center gap-2"><i class="fa-solid fa-location-arrow text-purple-700"></i><span class="w-24">Address :</span><span class="border-b border-black flex-1 font-bold">${s.phone || 'Sultanpur'}</span></div>
                            <div class="flex items-center gap-2"><i class="fa-solid fa-phone text-purple-700"></i><span class="w-24">Contact :</span><span class="border-b border-black flex-1 font-bold">${s.phone || '--'}</span></div>
                            ${showStaff ? `<div class="flex items-center gap-2"><i class="fa-solid fa-user-tag text-purple-700"></i><span class="w-24">Cashier :</span><span class="border-b border-black flex-1 font-bold">${s.cashier || 'Admin'}</span></div>` : ''}
                        </div>
                        <div class="w-[35%] space-y-3 font-semibold text-sm">
                            <div class="flex items-center gap-2"><i class="fa-solid fa-calendar text-purple-700"></i><span class="w-16">Date :</span><span class="border-b border-black flex-1 font-bold">${printDate}</span></div>
                            <div class="flex items-center gap-2"><i class="fa-solid fa-file-invoice text-purple-700"></i><span class="w-16">Bill No :</span><span class="border-b border-black flex-1 font-bold">#${s.id}</span></div>
                            ${(showGst && settings.gst) ? `<div class="flex items-center gap-2"><i class="fa-solid fa-percent text-purple-700"></i><span class="w-16">GSTIN :</span><span class="border-b border-black flex-1 font-bold">${settings.gst}</span></div>` : ''}
                        </div>
                    </div>

                    <div class="px-8 mt-6">
                        <table class="w-full text-sm font-semibold border-collapse border border-gray-400">
                            <thead>
                                <tr class="bg-gray-100 h-8 border-b border-gray-400 text-xs">
                                    <th class="border-x border-gray-400 w-12 text-center">SI No.</th>
                                    <th class="border-x border-gray-400 text-left px-2">Description Of Goods</th>
                                    <th class="border-x border-gray-400 w-16 text-center">Quantity</th>
                                    <th class="border-x border-gray-400 w-24 text-center">Price</th>
                                    <th class="border-x border-gray-400 w-24 text-center">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsHTML}
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-between px-8 mt-6">
                        <div class="w-[40%]">
                            <div class="space-y-1 text-xs font-semibold mb-4 w-32">
                                <div class="flex justify-between items-center"><span class="flex items-center gap-2">💵 CASH</span> <input type="checkbox" class="w-4 h-4" ${cashChecked}/></div>
                                <div class="flex justify-between items-center"><span class="flex items-center gap-2">📱 UPI</span> <input type="checkbox" class="w-4 h-4" ${upiChecked}/></div>
                                <div class="flex justify-between items-center"><span class="flex items-center gap-2">💳 CARD</span> <input type="checkbox" class="w-4 h-4" ${cardChecked}/></div>
                                ${s.payMode === 'Split' ? `
                                <div style="background:#fef3c7; border:1px solid #f59e0b; border-radius:4px; padding:4px 6px; margin-top:4px; font-size:10px; width:140px;">
                                    <div style="font-weight:bold; color:#b45309;">SPLIT PAYMENT</div>
                                    <div>💵 Cash: ₹${(s.splitCash || 0).toFixed(2)}</div>
                                    <div>📱 UPI: ₹${(s.splitUpi || 0).toFixed(2)}</div>
                                </div>` : ''}
                            </div>
                            ${termsBlock}
                        </div>

                        ${qrBlock}

                        <div class="w-[35%] flex flex-col justify-end pb-4">
                            <table class="w-full text-sm font-bold border border-gray-400">
                                <tbody>
                                    <tr class="border-b border-gray-400"><td class="py-2 px-2">SUB TOTAL</td><td class="py-2 px-2 border-l border-gray-400 w-24">₹ ${subTotal.toFixed(2)}</td></tr>
                                    <tr class="border-b border-gray-400"><td class="py-2 px-2">DISCOUNT</td><td class="py-2 px-2 border-l border-gray-400">₹ ${discount.toFixed(2)}</td></tr>
                                    ${showDue ? `<tr class="border-b border-gray-400"><td class="py-2 px-2 text-red-600">DUE BALANCE</td><td class="py-2 px-2 border-l border-gray-400 text-red-600">₹ ${(s.due || 0).toFixed(2)}</td></tr>` : ''}
                                    <tr class="bg-green-700 text-white"><td class="py-2 px-2">GRAND TOTAL</td><td class="py-2 px-2 border-l border-gray-400">₹ ${s.total.toFixed(2)}</td></tr>
                                </tbody>
                            </table>
                            ${showFooter ? `
                            <div class="text-center mt-3">
                                <div class="text-green-700 font-cursive text-3xl italic">Thank You!</div>
                                <div class="bg-black text-white text-xs font-bold py-1 px-4 mt-1 inline-block rounded-md">${footerGreeting}</div>
                            </div>` : ''}
                        </div>
                    </div>

                    <div class="bg-[#2A2A2A] text-white flex text-xs">
                        <div class="w-1/2 p-3"><span class="text-orange-500 font-bold italic text-sm">Deals in : </span><span class="italic">Mobile Skin, Laptop Skin, DSLR Skin, Customised Gifts, PVC Card Printing & More...</span></div>
                        <div class="w-1/2 bg-orange-600 p-3 text-right flex items-center justify-end" style="clip-path: polygon(10% 0, 100% 0, 100% 100%, 0% 100%);"><span class="font-bold tracking-wide text-sm leading-tight">YOUR STYLE, YOUR CHOICE <br/> WE MAKE IT PERFECT!</span></div>
                    </div>
                </div>`;

                if (showQr) {
                    const upiPaymentString = `upi://pay?pa=${upiId}&pn=${encodeURIComponent(settings.name)}&am=${s.total}&cu=INR`;
                    document.getElementById("bill-qrcode").innerHTML = "";
                    new QRCode(document.getElementById("bill-qrcode"), {
                        text: upiPaymentString,
                        width: 104,
                        height: 104,
                        colorDark : "#000000",
                        colorLight : "#ffffff",
                        correctLevel : QRCode.CorrectLevel.H
                    });
                }
            }
        }

        
        function sendWhatsApp(id) {
            let s = sales.find(x => x.id === id); 
            if(!s) return;
            let phone = (s.phone||'').replace(/\D/g,'');
            if(phone.length === 10) phone = '91' + phone;
            if(phone.length < 10) return alert("Customer phone number is missing or invalid.");

            let itemsText = s.items.map(i => `${i.name} (x${i.qty} ${i.unit||'pcs'}) - ₹${(i.price * i.qty).toFixed(2)}`).join('\n');
            let advance = s.advancePaid !== undefined ? s.advancePaid : (s.total - (s.due || 0));
            let subTotal = s.items.reduce((sum, item) => sum + (item.price * item.qty), 0);
            let discount = (subTotal - s.total) > 0 ? (subTotal - s.total) : 0; 

            let upiText = '';
            if (s.due > 0) {
                let upiId = settings.upiId || "8726195000@ybl";
                upiText = `\n💸 *Pay Pending ₹${s.due.toFixed(2)} via UPI:*\n${upiId}\n`;
            }

            let instaText = '';
            if (settings.instagram) {
                let cleanInsta = settings.instagram.replace('@', '');
                instaText = `\n📱 *Follow On Instagram:*\nhttps://instagram.com/${cleanInsta}`;
            }

            let reviewText = '';
            if (settings.autoIncludeReviewWa && settings.googleReviewUrl) {
                reviewText = `\n⭐ *Rate Us 5-Stars on Google:*\n${settings.googleReviewUrl}\n`;
            }

            let msg = `🧾 *${settings.name.toUpperCase()}*\n`;
            msg += `Invoice: #${s.id}\nDate: ${s.date}\nCustomer: ${s.cust}\n------------------------\n${itemsText}\n------------------------\n`;
            if (discount > 0) { msg += `Subtotal: ₹${subTotal.toFixed(2)}\nDiscount: -₹${discount.toFixed(2)}\n`; }
            msg += `Advance Paid: ₹${advance.toFixed(2)}\n`;
            if (s.due > 0) { msg += `Pending Amount: ₹${s.due.toFixed(2)}\n`; }
            let payModeText = s.payMode === 'Split' ? `Split (Cash ₹${(s.splitCash || 0).toFixed(2)} + UPI ₹${(s.splitUpi || 0).toFixed(2)})` : (s.payMode || 'Cash');
            msg += `Pay Mode: ${payModeText}\n*Grand Total: ₹${s.total.toFixed(2)}*\n${upiText}\nThank you for your business!${reviewText}${instaText}`;

            window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        // INWARD PURCHASE (SINGLE PRODUCT)
        function openPurchaseStockModal() {
            document.getElementById('psProductSearch').value = ''; filterPurchaseProducts();
            document.getElementById('psSupplier').innerHTML = '<option value="None">No Supplier (Logs to Expense)</option>' + suppliers.map(s=>`<option value="${s.id}">${s.name}</option>`).join('');
            document.getElementById('purchaseStockModal').style.display = 'flex';
        }
        function filterPurchaseProducts() {
            let q = (document.getElementById('psProductSearch')?.value || '').toLowerCase();
            document.getElementById('psProduct').innerHTML = '<option value="">-- Select Product --</option>' + inventory.filter(p=>p.name.toLowerCase().includes(q)).map(p=>`<option value="${p.id}">${p.name} (Stock: ${p.stock})</option>`).join('');
        }
        function loadPurchaseProductDetails() { let p = inventory.find(x => String(x.id) === document.getElementById('psProduct').value); if(p) document.getElementById('psPrice').value = p.purchasePrice||0; calcPurchaseTotal(); }
        function calcPurchaseTotal() { let q = parseFloat(document.getElementById('psQty').value)||0, p = parseFloat(document.getElementById('psPrice').value)||0; document.getElementById('psTotalStr').innerText = '₹' + (q*p).toFixed(2); }
        function savePurchaseStock() {
            let pid = document.getElementById('psProduct').value, q = parseFloat(document.getElementById('psQty').value)||0, p = parseFloat(document.getElementById('psPrice').value)||0, sid = document.getElementById('psSupplier').value;
            if(!pid || q === 0) return alert("Select product and valid quantity.");
            let prod = inventory.find(x => String(x.id) === pid);
            if(prod) { prod.stock += q; if (q > 0) prod.purchasePrice = p; }
            let total = q * p;
            
            if(sid !== "None") { 
                let s = suppliers.find(x => String(x.id) === sid); 
                if(s) { 
                    s.totalBought = (s.totalBought||0) + total; 
                    s.due = (s.due||0) + total; 
                    if (!s.history) s.history = [];
                    s.history.push({
                        id: Date.now().toString(),
                        date: new Date().toLocaleDateString(),
                        type: 'Purchase',
                        ref: `Bought: ${prod.name} x${q}`,
                        bought: total,
                        paid: 0,
                        balanceLeft: s.due
                    });
                } 
            } else if (total !== 0) { 
                let prefix = total > 0 ? 'Stock In' : 'Purchase Return';
                expenses.push({ id: Date.now(), cat: 'Raw Materials', date: new Date().toLocaleDateString(), desc: `${prefix}: ${prod.name} x${q}`, amt: total }); 
            }
            saveToStorage(); refreshDisplays(); closeModals(); alert("Stock updated!");
        }

        // CUSTOMERS & RESELLERS
        function openCustomerModal(src) { 
            custTrigger = src; 
            if (src !== 'edit') {
                editingCustomerId = null;
                document.getElementById('cName').value = '';
                document.getElementById('cPhone').value = '';
                document.getElementById('cDob').value = '';
                document.getElementById('cAnniversary').value = '';
                document.getElementById('cType').value = 'Customer';
            }
            document.getElementById('customerModal').style.display = 'flex'; 
        }

        function editCustomer(id) {
            let c = customers.find(x => String(x.id) === String(id)); 
            if(!c) return;
            editingCustomerId = c.id;
            document.getElementById('cName').value = c.name || ''; 
            document.getElementById('cPhone').value = (c.phone === '--') ? '' : (c.phone || '');
            document.getElementById('cDob').value = c.dob || ''; 
            document.getElementById('cAnniversary').value = c.anniversary || '';
            document.getElementById('cType').value = c.type || 'Customer';
            openCustomerModal('edit');
        }

        function saveCustomer() {
            let name = document.getElementById('cName').value.trim();
            let phone = document.getElementById('cPhone').value.trim();
            let dob = document.getElementById('cDob').value;
            let anniversary = document.getElementById('cAnniversary').value;
            let type = document.getElementById('cType').value;

            if (!name) return alert("Please enter customer name.");

            if (editingCustomerId) { 
                let c = customers.find(x => String(x.id) === String(editingCustomerId)); 
                if (c) {
                    let oldName = c.name;
                    Object.assign(c, { name, phone: phone || '--', dob, anniversary, type });
                    if (oldName !== name) {
                        sales.forEach(s => {
                            if (s.cust === oldName) s.cust = name;
                        });
                    }
                }
            } else { 
                customers.push({ 
                    id: Date.now().toString(), 
                    name, 
                    phone: phone || '--', 
                    dob, 
                    anniversary, 
                    type, 
                    spent: 0, 
                    due: 0, 
                    points: 0 
                }); 
            }
            saveToStorage();
            closeModals(); 
            refreshDisplays();
        }

        function filterCustomerDropdown() {
            let sel = document.getElementById('posCustomerSelect'); let cur = sel ? sel.value : null;
            let q = document.getElementById('custSearchInput').value.toLowerCase();
            let type = document.getElementById('posCustTypeFilter')?.value || 'All';
            sel.innerHTML = customers.filter(c => (c.name.toLowerCase().includes(q) || c.phone.includes(q)) && (type === 'All' ? true : (c.type || 'Customer') === type)).map(c => `<option value="${c.id}">${c.name}${c.type==='Reseller'?' (Reseller)':''}</option>`).join('');
            if (cur && Array.from(sel.options).some(o => o.value === cur)) sel.value = cur;
            updateCartPrices();
        }

        // ORDER STATUS NOTIFY
        function updateOrderStatus(id, newStatus) {
            let s = sales.find(x => x.id === id);
            if (s) {
                if (newStatus === 'Delivered' && s.due > 0) {
                    document.getElementById('dpPendingAmount').innerText = s.due.toFixed(2);
                    document.getElementById('dpOrderId').value = id;
                    document.getElementById('deliveryPaymentPromptModal').style.display = 'flex';
                    return;
                }
                s.orderStatus = newStatus;
                saveToStorage(); refreshDisplays();
            }
        }
        function proceedToDeliveryPayment() { let id = document.getElementById('dpOrderId').value; let s = sales.find(x => x.id === id); if (s) { s.orderStatus = 'Delivered'; saveToStorage(); refreshDisplays(); } closeModals(); openBillPaymentModal(id); }
        function markDeliveredOnly() { let id = document.getElementById('dpOrderId').value; let s = sales.find(x => x.id === id); if (s) { s.orderStatus = 'Delivered'; saveToStorage(); refreshDisplays(); } closeModals(); }

        // notifySaleId initialized in DATA STATE at top
        function openReadyNotifyModal(id) {
            let s = sales.find(x => x.id === id); if (!s) return; notifySaleId = id;
            let itemStr = s.isJobCard ? s.jobDevice : `(#${s.id})`;
            let msg = `Hello ${s.cust},\n\nGood news! Your order ${itemStr} from ${settings.name} is now READY for pickup/delivery.\n\n`;
            if (s.due > 0) msg += `Please note there is a pending balance of ₹${s.due.toFixed(2)}.\n\n`;
            msg += `Thank you!`;
            document.getElementById('readyNotifyMsg').value = msg;
            document.getElementById('readyNotifyModal').style.display = 'flex';
        }
        function sendReadyNotify() {
            let s = sales.find(x => x.id === notifySaleId); if (!s) return;
            let msg = document.getElementById('readyNotifyMsg').value;
            let phone = (s.phone || "").replace(/\D/g,''); if(phone.length === 10) phone = "91" + phone;
            if(phone.length < 10) return alert("Customer phone missing.");
            window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
            closeModals();
        }

        // GENERAL UTILS
        function viewPastBill(id) {
            let s = sales.find(x => x.id === id);
            if (!s) return;
            
            let addr = settings.address ? `${settings.address}<br>` : '';
            let gst = settings.gst ? `GSTIN: ${settings.gst}<br>` : '';
            let insta = settings.instagram ? `Instagram: ${settings.instagram}<br>` : '';
            let jobDetails = s.isJobCard ? `Device: <b>${s.jobDevice}</b><br>Notes: ${s.jobNotes||'--'}<br>Exp: ${s.jobExpDate||'--'}<br>` : '';
            
            let html = `
                <div style="text-align:center;">
                    <h3 style="margin-bottom: 5px;">${settings.name}</h3>
                    <p style="font-size:0.85em; color:var(--text-muted); margin-top:0;">${addr}${gst}${insta}Ph: ${settings.phone||''}</p>
                    <hr style="border:0; border-top:1px solid var(--border-color); margin:10px 0;">
                    
                    <div style="text-align:left; font-size:0.9em; margin-bottom:15px;">
                        <b>${s.isJobCard ? 'JOB CARD' : 'INVOICE'} #${s.id}</b><br>
                        Date: ${s.date}<br>
                        Customer: ${s.cust}<br>
                        ${jobDetails}
                        Cashier: ${s.cashier || 'Admin'}
                    </div>
                    
                    <table style="width:100%; text-align:left; font-size:0.9em; margin-bottom:10px; border-collapse: collapse;">
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <th style="padding-bottom:5px;">Item</th>
                            <th style="padding-bottom:5px; text-align:right;">Amt</th>
                        </tr>
                        ${s.items.map(i => `
                        <tr>
                            <td style="padding:6px 0; border-bottom:1px solid #f1f1f1;">${i.name} x${i.qty}</td>
                            <td style="padding:6px 0; border-bottom:1px solid #f1f1f1; text-align:right;">₹${(i.price*i.qty).toFixed(2)}</td>
                        </tr>`).join('')}
                    </table>
                    
                    <div style="display:flex; justify-content:space-between; font-weight:bold; font-size:1.1em; padding-top:10px;">
                        <span>Total:</span>
                        <span style="color:var(--primary);">₹${s.total.toFixed(2)}</span>
                    </div>
                    ${s.due > 0 ? `
                    <div style="display:flex; justify-content:space-between; font-weight:bold; color:red; margin-top:5px;">
                        <span>Due:</span>
                        <span>₹${s.due.toFixed(2)}</span>
                    </div>` : ''}
                </div>
                
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button class="btn btn-green" style="flex:1;" onclick="sendWhatsApp('${s.id}')">📱 Send WA</button>
                    <button class="btn btn-blue" style="flex:1;" onclick="printPastBill('${s.id}')">🖨️ Print</button>
                </div>
                
                <button class="btn btn-gray" style="width:100%; margin-top:10px;" onclick="closeModals()">Close Receipt</button>
            `;
            
            document.getElementById('billDetailContent').innerHTML = html;
            document.getElementById('viewBillModal').style.display = 'flex';
        }

        function printPastBill(id) {
            let s = sales.find(x => String(x.id) === String(id));
            if (!s) return;
            generateReceiptHTML(s);
            setTimeout(() => { executePrint(); }, 350);
        }

        async function deleteSale(id, skipConfirm = false) {
            if (userRole === 'staff' && settings.staffDisallowDel !== false) {
                let p = prompt("Admin Authorization Required: Enter Admin PIN/Password to delete this bill:");
                if (!(await verifyAdminPin(p))) {
                    alert("Permission Denied: Staff cannot delete bills without Admin authorization.");
                    return false;
                }
            }
            if (!skipConfirm && !confirm("WARNING: This will completely delete the bill, return the items to your inventory stock, and reverse the customer's balances. Continue?")) return false;
            
            let sIndex = sales.findIndex(x => x.id === id);
            if (sIndex === -1) return false;
            let s = sales[sIndex];

            if (!s.returned && s.items && Array.isArray(s.items)) {
                s.items.forEach(item => {
                    let invItem = inventory.find(x => x.id == item.id);
                    if (invItem) invItem.stock += item.qty;
                });
                
                let c = customers.find(x => x.name === s.cust);
                if (c) {
                    c.spent = Math.max(0, (c.spent || 0) - s.total);
                    c.due = Math.max(0, (c.due || 0) - (s.due || 0));
                    if (s.earnedPoints) c.points = Math.max(0, (c.points || 0) - s.earnedPoints);
                }
            }

            deletedItems.push(id);
            sales.splice(sIndex, 1);
            
            if (!skipConfirm) {
                saveToStorage();
                refreshDisplays();
                alert("Sale deleted and stock reverted successfully.");
            }
            return s; 
        }

        async function editSale(id) {
            if (!confirm("Editing this bill will reverse it, load its items back into the POS cart, and DELETE the original record. You must complete the checkout again to save the changes. Continue?")) return;
            let s = await deleteSale(id, true);
            if (!s) return;

            cart = JSON.parse(JSON.stringify(s.items));
            let c = customers.find(x => x.name === s.cust);
            if (c) {
                let select = document.getElementById('posCustomerSelect');
                if(Array.from(select.options).some(o => o.value == c.id)) {
                    select.value = c.id;
                }
            }
            document.getElementById('posAdvance').value = s.advancePaid !== undefined ? s.advancePaid : (s.total - (s.due || 0));
            document.getElementById('posShipping').value = s.shipping || 0;
            saveToStorage(); 
            updateCart();
            switchTab('pos');
        }

        function openBroadcastModal() {
            document.getElementById('broadcastMsg').value = '';
            document.getElementById('broadcastLinksContainer').innerHTML = '';
            document.getElementById('broadcastModal').style.display = 'flex';
        }

        function autoGeneratePromo() {
            const templates = [
                `🎉 *Exclusive Offer from ${settings.name}!* 🎉\n\nHey there! We've just restocked our premium mobile and laptop skins. 📱💻\n\nShow this message to get *15% OFF* your next purchase! Valid this week only.\n\n📍 Visit us: ${settings.city}\n📞 Contact: ${settings.phone}\n\nThank you for choosing us! ✨`,
                `🔥 *Weekend Flash Sale at ${settings.name}!* 🔥\n\nUpgrade your device's look with our customized skins and gifts. Buy 2, Get 1 FREE on selected items! 🎁\n\nDrop by our store in ${settings.city} or reply to this message to book your order.\n\nSee you soon! 🚀`,
                `⭐ *Hello from ${settings.name}!* ⭐\n\nLooking for the perfect customized gift? We do Photo Mugs, Magic Pillows, T-Shirts, and PVC Cards! ☕👕\n\nEnjoy a special *Flat ₹50 OFF* on customized gifts above ₹500.\n\n📱 Order now or visit us in ${settings.city}!`
            ];
            document.getElementById('broadcastMsg').value = templates[Math.floor(Math.random() * templates.length)];
        }

        function generateBroadcastLinks() {
            let msg = document.getElementById('broadcastMsg').value.trim();
            if (!msg) return alert("Please enter a message to broadcast.");

            let linksHTML = customers.map(c => {
                if (!c.phone || c.phone === '--') return '';
                let phone = c.phone.replace(/\D/g, '');
                if (phone.length === 10) phone = '91' + phone; 
                let url = `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
                return `<div style="display:flex; justify-content:space-between; align-items:center; padding:8px; border-bottom:1px solid var(--border-color);">
                    <span><b>${c.name}</b> <small>(${c.phone})</small></span>
                    <a href="${url}" target="_blank" class="btn btn-green" style="text-decoration:none; padding:4px 8px; font-size:0.8em;">Send WA</a>
                </div>`;
            }).join('');

            document.getElementById('broadcastLinksContainer').innerHTML = linksHTML || '<p style="color:var(--text-muted); font-size:0.9em;">No valid customer phone numbers found.</p>';
        }

        function openCategoryModal() {
            document.getElementById('newCatName').value = '';
            document.getElementById('categoryModal').style.display = 'flex';
            updateDropdowns(); 
        }

        function addCategory() {
            let catName = document.getElementById('newCatName').value.trim();
            if (!catName) return alert("Please enter a category name.");
            let exists = categories.some(c => c.toLowerCase() === catName.toLowerCase());
            if (exists) return alert("This category already exists.");
            categories.push(catName);
            saveToStorage(); updateDropdowns();
            document.getElementById('newCatName').value = '';
        }

        function deleteCategory(catName) {
            if (catName === 'General') return alert("The 'General' category cannot be deleted.");
            if (!confirm(`Are you sure you want to delete the category: ${catName}?`)) return;
            categories = categories.filter(c => c !== catName);
            saveToStorage(); updateDropdowns();
        }

        function openBulkModal() {
            let container = document.getElementById('bulkItemsContainer');
            if (inventory.length === 0) {
                container.innerHTML = '<p style="text-align:center; color:var(--text-muted); padding:20px;">Inventory is empty. Add products first.</p>';
            } else {
                container.innerHTML = inventory.map(i => `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-bottom:1px solid var(--border-color);">
                        <div style="flex:2; padding-right:10px;">
                            <b>${i.name}</b><br>
                            <small style="color:var(--text-muted);">Current Stock: ${i.stock} | Sell: ₹${i.price}</small>
                        </div>
                        <div style="flex:1.5; display:flex; gap:8px;">
                            <input type="number" id="bulk_stock_${i.id}" value="${i.stock}" style="width:100%; padding:6px; border-radius:6px; border:1px solid var(--border-color);" title="Update Stock">
                            <input type="number" id="bulk_price_${i.id}" value="${i.price}" style="width:100%; padding:6px; border-radius:6px; border:1px solid var(--border-color);" title="Update Price">
                        </div>
                    </div>
                `).join('');
            }
            document.getElementById('bulkModal').style.display = 'flex';
        }

        function saveBulkStock() {
            let updatedCount = 0;
            inventory.forEach(i => {
                let stockInput = document.getElementById(`bulk_stock_${i.id}`);
                let priceInput = document.getElementById(`bulk_price_${i.id}`);
                if (stockInput && priceInput) {
                    i.stock = parseFloat(stockInput.value) || 0;
                    i.price = parseFloat(priceInput.value) || 0;
                    updatedCount++;
                }
            });
            if (updatedCount > 0) {
                saveToStorage(); refreshDisplays(); closeModals(); alert("Bulk stock and prices updated successfully!");
            }
        }

        function printBarcodeLabel(id) {
            let item = inventory.find(x => String(x.id) === String(id));
            if (!item) return;
            let barcodeVal = item.barcode || item.id.toString(); 
            let printWin = window.open('', '', 'width=400,height=400');
            printWin.document.write(`
                <html>
                <head>
                    <title>Print Barcode - ${item.name}</title>
                    <style>
                        @page { margin: 0; size: 50mm 25mm; } 
                        body { margin: 0; padding: 2px; font-family: sans-serif; text-align: center; background: white; color: black; }
                        .label-box { width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box; }
                        .shop-name { font-size: 9px; font-weight: bold; margin-bottom: 2px; text-transform: uppercase; }
                        .item-name { font-size: 10px; font-weight: bold; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 95%; }
                        .item-price { font-size: 12px; font-weight: 900; margin-bottom: 2px; }
                        #qr-container { display: flex; justify-content: center; margin-bottom: 2px; }
                        .qr-code-val { font-size: 8px; font-family: monospace; }
                    </style>
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
                </head>
                <body>
                    <div class="label-box">
                        <div class="shop-name">${settings.name || 'Store'}</div>
                        <div class="item-name">${item.name}</div>
                        <div class="item-price">Rs. ${item.price.toFixed(2)}</div>
                        <div id="qr-container"></div>
                        <div class="qr-code-val">${barcodeVal}</div>
                    </div>
                    <script>
                        new QRCode(document.getElementById("qr-container"), {
                            text: "${barcodeVal}",
                            width: 60,
                            height: 60,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.L
                        });
                        setTimeout(() => { window.print(); window.close(); }, 500);
                    <\/script>
                </body>
                </html>
            `);
            printWin.document.close();
        }

        function saveQuotation() {
            if (cart.length === 0) return alert("Cannot save an empty quotation! Add items first.");
            let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹','')) || 0;
            let tax = parseFloat(document.getElementById('posTax').value) || settings.taxRate || 0;
            let cid = document.getElementById('posCustomerSelect').value;
            let c = customers.find(x => String(x.id) === String(cid));
            let qId = "QT-" + (Date.now()).toString().slice(-6);
            
            quotations.push({
                id: qId,
                date: new Date().toLocaleDateString(),
                cust: c ? c.name : 'Walk-in',
                phone: c ? c.phone : '--',
                items: JSON.parse(JSON.stringify(cart)),
                tax: tax,
                total: total
            });
            saveToStorage(); resetCart(); refreshDisplays(); alert("Quotation saved successfully!");
        }

        function loadQuotationToCart(qId) {
            let q = quotations.find(x => x.id === qId);
            if(!q) return;
            if(cart.length > 0) {
                if(!confirm("Loading this quotation will clear your current cart. Continue?")) return;
            }
            cart = JSON.parse(JSON.stringify(q.items));
            let c = customers.find(x => x.name === q.cust);
            if(c) {
                let select = document.getElementById('posCustomerSelect');
                if(Array.from(select.options).some(o => o.value == c.id)) select.value = c.id;
            }
            document.getElementById('posTax').value = q.tax || '';
            document.getElementById('posAdvance').value = '';
            document.getElementById('posShipping').value = '';
            document.getElementById('posDiscount').value = '';
            updateCart();
            switchTab('pos');
        }

        function openBillPaymentModal(saleId) {
            let s = sales.find(x => x.id === saleId);
            if (!s) return;
            document.getElementById('bpBillId').value = saleId;
            document.getElementById('bpCurrentDue').innerText = s.due.toFixed(2);
            document.getElementById('bpAmount').value = '';
            document.getElementById('billPaymentModal').style.display = 'flex';
        }

        function saveBillPayment() {
            let id = document.getElementById('bpBillId').value;
            let amt = parseFloat(document.getElementById('bpAmount').value) || 0;
            let s = sales.find(x => x.id === id);
            
            if (!s) return alert("Bill not found.");
            if (amt <= 0) return alert("Enter a valid payment amount.");
            if (amt > s.due) return alert("Payment cannot exceed the current due amount.");

            s.due -= amt;
            s.advancePaid = (s.advancePaid || 0) + amt; 
            let c = customers.find(x => x.name === s.cust);
            if (c) c.due = Math.max(0, (c.due || 0) - amt);

            saveToStorage(); refreshDisplays(); closeModals();
        }

        function openCustomerPaymentModal(custId) {
            let c = customers.find(x => String(x.id) === String(custId));
            if (!c) return;
            document.getElementById('cpCustId').value = custId;
            document.getElementById('cpCurrentDue').innerText = (c.due || 0).toFixed(2);
            document.getElementById('cpAmount').value = '';
            document.getElementById('customerPaymentModal').style.display = 'flex';
        }

        function saveCustomerPayment() {
            let id = document.getElementById('cpCustId').value;
            let amt = parseFloat(document.getElementById('cpAmount').value) || 0;
            let c = customers.find(x => String(x.id) === String(id));
            if (!c) return alert("Customer not found.");
            if (amt <= 0) return alert("Enter a valid payment amount.");

            c.due = Math.max(0, (c.due || 0) - amt);
            let pendingSales = sales.filter(s => s.cust === c.name && !s.returned && s.due > 0).sort((a,b) => new Date(a.date) - new Date(b.date));
            
            let remainingPayment = amt;
            for (let i = 0; i < pendingSales.length; i++) {
                let s = pendingSales[i];
                if (remainingPayment <= 0) break;
                if (remainingPayment >= s.due) {
                    remainingPayment -= s.due;
                    s.advancePaid = (s.advancePaid || 0) + s.due;
                    s.due = 0;
                } else {
                    s.due -= remainingPayment;
                    s.advancePaid = (s.advancePaid || 0) + remainingPayment;
                    remainingPayment = 0;
                }
            }
            saveToStorage(); refreshDisplays(); closeModals();
        }

        function closeModals() { editingProductId = null; editingCustomerId = null; editingSupplierId = null; activeLedgerSupId = null; document.querySelectorAll('.modal-bg').forEach(m => m.style.display = 'none'); closeScanner(); }
        
        async function deleteItem(t, id) { 
            if (userRole === 'staff' && settings.staffDisallowDel !== false) {
                let p = prompt("Admin Authorization Required: Enter Admin PIN/Password to delete:");
                if (!(await verifyAdminPin(p))) {
                    alert("Permission Denied: Staff cannot delete records without Admin authorization.");
                    return;
                }
            }
            if(confirm("Delete item permanently?")) { 
                deletedItems.push(id); 
                if(t==='inv') inventory = inventory.filter(i=>String(i.id)!==String(id)); 
                if(t==='exp') expenses = expenses.filter(e=>String(e.id)!==String(id)); 
                if(t==='cust') customers = customers.filter(c=>String(c.id)!==String(id)); 
                if(t==='sup') suppliers = suppliers.filter(s=>String(s.id)!==String(id));
                if(t==='quote') quotations = quotations.filter(q=>String(q.id)!==String(id)); 
                saveToStorage(); refreshDisplays(); 
            } 
        }

        function saveShopSettings() {
            settings.name = document.getElementById('set-name').value; settings.city = document.getElementById('set-city').value;
            settings.gst = document.getElementById('set-gst').value; settings.phone = document.getElementById('set-phone').value;
            settings.address = document.getElementById('set-address').value; settings.email = document.getElementById('set-email').value;
            settings.printerSize = document.getElementById('set-printer').value; settings.receiptLanguage = document.getElementById('set-lang').value;
            settings.upiId = document.getElementById('set-upi-id').value; settings.instagram = document.getElementById('set-instagram').value;
            settings.printMethod = document.getElementById('set-print-method').value;

            if (document.getElementById('set-gst-inv-enable')) {
                settings.enableGstInvoiceNo = document.getElementById('set-gst-inv-enable').checked;
                settings.gstInvoicePrefix = document.getElementById('set-gst-inv-prefix').value.trim() || 'INV';
                settings.gstInvoiceFy = document.getElementById('set-gst-inv-fy').value;
                settings.gstInvoiceSep = document.getElementById('set-gst-inv-sep').value;
                settings.gstInvoiceSeq = parseInt(document.getElementById('set-gst-inv-seq').value) || 1;
                settings.invoiceTitle = document.getElementById('set-inv-title').value.trim() || 'TAX INVOICE';
                settings.invoiceTheme = document.getElementById('set-inv-theme').value;
                settings.invoiceAccentColor = document.getElementById('set-inv-color').value || '#007bff';
                settings.showLogo = document.getElementById('set-inv-show-logo').checked;
                settings.showAddress = document.getElementById('set-inv-show-address').checked;
                settings.showGst = document.getElementById('set-inv-show-gst').checked;
                settings.showQr = document.getElementById('set-inv-show-qr').checked;
                settings.showStaff = document.getElementById('set-inv-show-staff').checked;
                settings.showCustomerDue = document.getElementById('set-inv-show-due').checked;
                settings.showTerms = document.getElementById('set-inv-show-terms').checked;
                settings.showFooter = document.getElementById('set-inv-show-footer').checked;
                settings.termsAndConditions = document.getElementById('set-inv-terms').value;
                settings.footerGreeting = document.getElementById('set-inv-footer').value;
                settings.googleReviewUrl = document.getElementById('set-google-review-url').value.trim();
                settings.autoIncludeReviewWa = document.getElementById('set-auto-review-wa').checked;
            }

            if (document.getElementById('set-staff-hide-cost')) {
                settings.staffHideCost = document.getElementById('set-staff-hide-cost').checked;
                settings.staffDisallowDel = document.getElementById('set-staff-disallow-del').checked;
                settings.staffHideSuppliers = document.getElementById('set-staff-hide-suppliers').checked;
                settings.staffDisallowPriceEdit = document.getElementById('set-staff-disallow-price-edit').checked;
                settings.staffMaxDisc = parseFloat(document.getElementById('set-staff-max-disc').value) || 0;
            }

            logAudit('SETTINGS', 'Updated business profile & staff permissions');
            saveToStorage(); alert("Settings saved successfully!"); initApp();
        }
        function exportData() { const b = new Blob([JSON.stringify({ pass: appPass, settings, inventory, sales, expenses, customers, suppliers, quotations, categories, deletedItems, creditNotes, auditLogs, heldBills, coupons })], { type: 'application/json' }); const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'Backup.json'; a.click(); }
        function importData(e) { const r = new FileReader(); r.onload = async function(ev) { try { const d = JSON.parse(ev.target.result); appPass = d.pass || appPass; settings = d.settings || settings; inventory = d.inventory || []; sales = d.sales || []; expenses = d.expenses || []; customers = d.customers || []; suppliers = d.suppliers || []; quotations = d.quotations || []; categories = d.categories || []; deletedItems = d.deletedItems || []; if (Array.isArray(d.creditNotes)) creditNotes = d.creditNotes; if (Array.isArray(d.auditLogs)) auditLogs = d.auditLogs; if (Array.isArray(d.heldBills)) heldBills = d.heldBills; if (Array.isArray(d.coupons)) coupons = d.coupons; await saveToStorage(true); alert("Restored!"); location.reload(); } catch(err){ alert("Invalid file"); } }; r.readAsText(e.target.files[0]); }
        function toggleCalc() { let c = document.getElementById('calc-container'); c.style.display = c.style.display === 'none' ? 'block' : 'none'; }
        function calcInput(v) { document.getElementById('calc-display').value += v; }
        function calcClear() { document.getElementById('calc-display').value = ''; }
        function calcEval() { try { document.getElementById('calc-display').value = eval(document.getElementById('calc-display').value); } catch(e){ document.getElementById('calc-display').value = 'Error'; } }
    
        // ====================================================
        // === 11 FEATURES JAVASCRIPT LOGIC & ENHANCEMENTS ===
        // ====================================================

        // State variables (creditNotes, auditLogs, currentReportSubTab, posShowImages, tempProductImg, activeCreditNoteId) initialized in DATA STATE at top

        // 1. GST INVOICE NUMBERING
        function getIndianFiscalYear() {
            let now = new Date();
            let year = now.getFullYear();
            let month = now.getMonth(); // 0-based: 0 = Jan, 2 = Mar, 3 = Apr
            if (month >= 3) { // April onwards
                let nextYr = (year + 1).toString().slice(-2);
                return `${year}-${nextYr}`;
            } else {
                let prevYr = year - 1;
                let curYr = year.toString().slice(-2);
                return `${prevYr}-${curYr}`;
            }
        }

        function getNextInvoiceNumber() {
            if (!settings.enableGstInvoiceNo) {
                return (Date.now()).toString().slice(-6);
            }
            let prefix = settings.gstInvoicePrefix || 'INV';
            let fyMode = settings.gstInvoiceFy || 'AUTO';
            let sep = settings.gstInvoiceSep || '/';
            let seq = parseInt(settings.gstInvoiceSeq) || 1;
            let paddedSeq = seq.toString().padStart(4, '0');

            let fyPart = '';
            if (fyMode === 'AUTO') {
                fyPart = getIndianFiscalYear() + sep;
            } else if (fyMode === 'SHORT') {
                let fullFy = getIndianFiscalYear();
                let parts = fullFy.split('-');
                let shortFy = parts[0].slice(-2) + parts[1];
                fyPart = shortFy + sep;
            }

            let invNumber = `${prefix}${sep}${fyPart}${paddedSeq}`;
            settings.gstInvoiceSeq = seq + 1;
            saveToStorage();
            updateGstInvoicePreview();
            return invNumber;
        }

        function updateGstInvoicePreview() {
            let el = document.getElementById('gst-inv-preview');
            if (!el) return;
            let prefix = document.getElementById('set-gst-inv-prefix')?.value.trim() || 'INV';
            let fyMode = document.getElementById('set-gst-inv-fy')?.value || 'AUTO';
            let sep = document.getElementById('set-gst-inv-sep')?.value || '/';
            let seq = parseInt(document.getElementById('set-gst-inv-seq')?.value) || 1;
            let paddedSeq = seq.toString().padStart(4, '0');

            let fyPart = '';
            if (fyMode === 'AUTO') {
                fyPart = getIndianFiscalYear() + sep;
            } else if (fyMode === 'SHORT') {
                let fullFy = getIndianFiscalYear();
                let parts = fullFy.split('-');
                let shortFy = parts[0].slice(-2) + parts[1];
                fyPart = shortFy + sep;
            }
            el.innerText = `${prefix}${sep}${fyPart}${paddedSeq}`;
        }

        // 2. AUDIT TRAIL / ACTIVITY LOGGING
        function logAudit(action, details, staff = currentStaffName) {
            let now = new Date();
            let entry = {
                id: 'LOG-' + Date.now().toString().slice(-6) + Math.floor(Math.random()*100),
                timestamp: now.toISOString(),
                dateStr: now.toLocaleDateString(),
                timeStr: now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
                staff: staff || 'Admin',
                action: action,
                details: details
            };
            auditLogs.unshift(entry);
            if (auditLogs.length > 600) auditLogs.pop();
            saveToStorage();
        }

        function renderAuditLogs() {
            let filterAction = document.getElementById('auditActionFilter')?.value || 'All';
            let q = (document.getElementById('auditSearchInput')?.value || '').toLowerCase();
            let tbody = document.getElementById('auditTableBody');
            if (!tbody) return;

            let filtered = auditLogs.filter(l => {
                let matchAction = (filterAction === 'All') || (l.action === filterAction) || (l.action && l.action.startsWith(filterAction));
                let matchQ = !q || (l.staff && l.staff.toLowerCase().includes(q)) || 
                             (l.details && l.details.toLowerCase().includes(q)) || 
                             (l.action && l.action.toLowerCase().includes(q));
                return matchAction && matchQ;
            });

            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" style="text-align:center; padding:20px; color:var(--text-muted);">No activity logs match the criteria.</td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map(l => {
                let badgeClass = 'audit-badge-system';
                if (l.action.includes('SALE') || l.action.includes('BILL')) badgeClass = 'audit-badge-sale';
                else if (l.action.includes('CREDIT') || l.action.includes('RETURN')) badgeClass = 'audit-badge-return';
                else if (l.action.includes('STOCK') || l.action.includes('PROD')) badgeClass = 'audit-badge-stock';
                else if (l.action.includes('EXP')) badgeClass = 'audit-badge-expense';
                else if (l.action.includes('SUP')) badgeClass = 'audit-badge-supplier';
                else if (l.action.includes('SETTING')) badgeClass = 'audit-badge-settings';

                return `
                    <tr>
                        <td><small style="color:var(--text-muted);">${l.dateStr} ${l.timeStr}</small></td>
                        <td><b>${l.staff}</b></td>
                        <td><span class="audit-badge ${badgeClass}">${l.action}</span></td>
                        <td>${l.details}</td>
                    </tr>
                `;
            }).join('');
        }

        function exportAuditLogCSV() {
            if (auditLogs.length === 0) return alert("No audit logs to export.");
            let rows = [["Timestamp", "Staff", "Action", "Details"]];
            auditLogs.forEach(l => {
                rows.push([`"${l.dateStr} ${l.timeStr}"`, `"${l.staff}"`, `"${l.action}"`, `"${(l.details||'').replace(/"/g, '""')}"`]);
            });
            let csvContent = rows.map(e => e.join(",")).join("\n");
            let blob = new Blob([csvContent], { type: 'text/csv' });
            let a = document.createElement('a'); a.href = URL.createObjectURL(blob);
            a.download = `Audit_Log_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
        }

        function clearAuditLogs() {
            if (userRole !== 'admin') return alert("Only Admin can clear audit logs.");
            if (!confirm("Are you sure you want to permanently clear the audit log history?")) return;
            auditLogs = [];
            saveToStorage();
            renderAuditLogs();
            alert("Audit logs cleared.");
        }

        // 3. PRODUCT IMAGES & POS VIEW
        function togglePosImages() {
            posShowImages = !posShowImages;
            settings.posShowImages = posShowImages;
            let btn = document.getElementById('btnTogglePosImg');
            if (btn) btn.innerText = posShowImages ? '🖼️ Images: ON' : '🖼️ Images: OFF';
            saveToStorage();
            refreshDisplays();
        }

        function handleProductImageUpload(e) {
            let file = e.target.files[0];
            if (!file) return;
            let reader = new FileReader();
            reader.onload = function(evt) {
                let img = new Image();
                img.onload = function() {
                    let canvas = document.createElement('canvas');
                    let maxDim = 320;
                    let w = img.width, h = img.height;
                    if (w > h) { if (w > maxDim) { h = Math.round(h * maxDim / w); w = maxDim; } }
                    else { if (h > maxDim) { w = Math.round(w * maxDim / h); h = maxDim; } }
                    canvas.width = w; canvas.height = h;
                    let ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, w, h);
                    tempProductImg = canvas.toDataURL('image/jpeg', 0.82);
                    let prev = document.getElementById('pImgPreview');
                    if (prev) { prev.src = tempProductImg; prev.style.display = 'block'; }
                    document.getElementById('pImageUrl').value = '';
                };
                img.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }

        function removeProductImagePreview() {
            tempProductImg = '';
            let prev = document.getElementById('pImgPreview');
            if (prev) { prev.src = ''; prev.style.display = 'none'; }
            let elUrl = document.getElementById('pImageUrl');
            if (elUrl) elUrl.value = '';
            let elFile = document.getElementById('pImgFile');
            if (elFile) elFile.value = '';
        }

        // 4. CUSTOMER PURCHASE HISTORY & PROFILE
        function openCustomerProfile(custId, custName = null) {
            let c = customers.find(x => String(x.id) === String(custId));
            if (!c && custName) c = customers.find(x => x.name.toLowerCase() === custName.toLowerCase());
            if (!c) return alert("Customer not found.");

            document.getElementById('cp-modal-name').innerText = c.name;
            let meta = `Phone: ${c.phone || '--'} | Type: ${c.type || 'Customer'}`;
            if (c.dob) meta += ` | 🎂 ${c.dob}`;
            if (c.anniversary) meta += ` | 💍 ${c.anniversary}`;
            document.getElementById('cp-modal-meta').innerText = meta;

            document.getElementById('customerProfileModal').setAttribute('data-active-cust', c.id);
            let custSales = sales.filter(s => isCustomerSaleMatch(s, c));
            let totalOrders = custSales.length;
            let computedSpent = custSales.reduce((sum, s) => sum + (parseFloat(s.total) || 0), 0);
            let totalSpent = Math.max(computedSpent, parseFloat(c.spent) || 0);
            let computedDue = custSales.reduce((sum, s) => sum + (parseFloat(s.due) || 0), 0);
            let totalDue = Math.max(computedDue, parseFloat(c.due) || 0);

            document.getElementById('cp-stat-orders').innerText = totalOrders;
            document.getElementById('cp-stat-spent').innerText = '₹' + totalSpent.toFixed(2);
            document.getElementById('cp-stat-due').innerText = '₹' + (c.due || 0).toFixed(2);
            document.getElementById('cp-stat-points').innerText = c.points || 0;

            // Setup Action Buttons
            document.getElementById('cp-btn-wa').onclick = () => {
                let cleanPhone = (c.phone || '').replace(/\D/g, '');
                if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                if (cleanPhone.length < 10) return alert("Customer phone number is missing or invalid.");
                let msg = `Hello ${c.name}, greetings from ${settings.name}!`;
                window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
            };

            document.getElementById('cp-btn-pay').onclick = () => {
                closeModals();
                openCustomerPaymentModal(c.id);
            };

            document.getElementById('cp-btn-festive').onclick = () => {
                closeModals();
                openFestivalGreetingModal(c.id);
            };

            document.getElementById('cp-btn-review').onclick = () => {
                requestGoogleReview(null, c.id);
            };

            // Orders Table
            let tbody = document.getElementById('cp-orders-tbody');
            if (custSales.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:15px; color:var(--text-muted);">No orders found for this customer.</td></tr>`;
            } else {
                tbody.innerHTML = custSales.slice().reverse().map(s => {
                    let itemsSummary = (s.items || []).map(i => `${i.name} (x${i.qty})`).join(', ');
                    if (itemsSummary.length > 35) itemsSummary = itemsSummary.slice(0, 32) + '...';
                    let dueBadge = s.due > 0 ? `<span style="color:red; font-weight:bold;">₹${s.due.toFixed(2)}</span>` : `<span style="color:green;">Paid</span>`;
                    return `
                        <tr>
                            <td><b>#${s.id}</b></td>
                            <td><small>${(s.date||'').split(',')[0]}</small></td>
                            <td title="${(s.items||[]).map(i=>i.name+' x'+i.qty).join(', ')}">${itemsSummary}</td>
                            <td><b>₹${(s.total||0).toFixed(2)}</b></td>
                            <td>${dueBadge}</td>
                            <td><small>${s.payMode || 'Cash'}</small></td>
                            <td>
                                <button class="btn btn-blue" style="padding:2px 6px; font-size:0.75em;" onclick="viewPastBill('${s.id}')">View</button>
                                <button class="btn btn-dark" style="padding:2px 6px; font-size:0.75em;" onclick="printPastBill('${s.id}')">Print</button>
                                <button class="btn btn-green" style="padding:2px 6px; font-size:0.75em;" onclick="sendWhatsApp('${s.id}')">WA</button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            document.getElementById('customerProfileModal').style.display = 'flex';
        }

        // 5. CREDIT NOTE & RETURN MEMO
        function submitPartialReturn() {
            let saleId = document.getElementById('returnSaleId').value;
            let s = sales.find(x => x.id === saleId);
            if (!s) return alert("Original bill not found.");

            let totalRefund = 0;
            let returnedItems = [];

            document.querySelectorAll('.return-qty-input').forEach(input => {
                let q = parseFloat(input.value) || 0;
                let idx = parseInt(input.getAttribute('data-idx'));
                if (q > 0) {
                    let item = s.items[idx];
                    let refundAmt = q * item.price;
                    totalRefund += refundAmt;

                    let invItem = inventory.find(x => String(x.id) === String(item.id));
                    if (invItem) invItem.stock += q;

                    item.qty -= q;
                    returnedItems.push({
                        id: item.id,
                        name: item.name,
                        qty: q,
                        price: item.price,
                        total: refundAmt
                    });
                }
            });

            if (returnedItems.length === 0) return alert("Please specify at least 1 item quantity to return.");

            let returnReason = document.getElementById('returnReason')?.value || 'Customer Return';
            let settlementMode = document.getElementById('returnSettlementMode')?.value || 'Cash Refund';

            let c = customers.find(x => x.name === s.cust || String(x.id) === String(s.custId));
            if (c) {
                c.spent = Math.max(0, (c.spent || 0) - totalRefund);
                if (settlementMode.includes('Due') || settlementMode.includes('Credit')) {
                    if (s.due > 0) {
                        let dueDeduct = Math.min(s.due, totalRefund);
                        s.due -= dueDeduct;
                        c.due = Math.max(0, (c.due || 0) - dueDeduct);
                    }
                }
            }

            s.total -= totalRefund;
            s.items = s.items.filter(i => i.qty > 0);
            if (s.items.length === 0) s.returned = true;

            // Generate Sequential Credit Note
            let cnSeq = parseInt(settings.creditNoteSeq) || 1;
            let cnId = "CN-" + (new Date().getFullYear()) + "-" + cnSeq.toString().padStart(4, '0');
            settings.creditNoteSeq = cnSeq + 1;

            let cnRecord = {
                id: cnId,
                date: new Date().toLocaleString(),
                saleId: saleId,
                cust: s.cust,
                custId: s.custId || null,
                phone: s.phone || '--',
                items: returnedItems,
                totalRefund: totalRefund,
                reason: returnReason,
                settlementMode: settlementMode,
                cashier: currentStaffName
            };

            creditNotes.unshift(cnRecord);
            logAudit('CREDIT_NOTE', `Issued Credit Note ${cnId} on Bill #${saleId} for ₹${totalRefund.toFixed(2)} to ${s.cust} (${settlementMode})`);

            saveToStorage();
            closeModals();
            refreshDisplays();

            // Open Credit Note Print Modal
            printCreditNote(cnId);
        }

        function printCreditNote(cnId) {
            let cn = creditNotes.find(x => x.id === cnId);
            if (!cn) return alert("Credit Note not found.");
            activeCreditNoteId = cnId;

            let itemsListHTML = cn.items.map(i => `
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span>${i.name} (x${i.qty})</span>
                    <span>₹${i.total.toFixed(2)}</span>
                </div>
            `).join('');

            let previewHTML = `
                <div style="text-align:center; font-weight:bold; font-size:14px; margin-bottom:6px;">${settings.name.toUpperCase()}</div>
                <div style="text-align:center; font-size:11px; margin-bottom:8px;">${settings.city} | Ph: ${settings.phone || ''}</div>
                <div style="text-align:center; border:1px solid #000; padding:3px; font-weight:bold; margin-bottom:8px;">CREDIT NOTE / RETURN MEMO</div>
                <div><b>Credit Note #:</b> ${cn.id}</div>
                <div><b>Orig Bill #:</b> #${cn.saleId}</div>
                <div><b>Date:</b> ${cn.date}</div>
                <div><b>Customer:</b> ${cn.cust}</div>
                <div><b>Reason:</b> ${cn.reason}</div>
                <div style="border-top:1px dashed #000; margin:6px 0;"></div>
                <div style="font-weight:bold; margin-bottom:4px;">Returned Items:</div>
                ${itemsListHTML}
                <div style="border-top:1px dashed #000; margin:6px 0;"></div>
                <div style="display:flex; justify-content:space-between; font-weight:bold; font-size:13px;">
                    <span>TOTAL REFUND:</span>
                    <span>₹${cn.totalRefund.toFixed(2)}</span>
                </div>
                <div style="margin-top:4px;"><b>Settlement:</b> ${cn.settlementMode}</div>
                <div style="margin-top:4px; font-size:10px;">Processed by: ${cn.cashier || 'Admin'}</div>
                <div style="border-top:1px dashed #000; margin:6px 0;"></div>
                <div style="text-align:center; font-size:10px; margin-top:6px;">This is a system generated credit document.</div>
            `;

            let elPreview = document.getElementById('cn-print-preview');
            if (elPreview) elPreview.innerHTML = previewHTML;
            document.getElementById('creditNotePrintModal').style.display = 'flex';
        }

        function executeCreditNotePrint() {
            let cnPreview = document.getElementById('cn-print-preview');
            if (!cnPreview) return;
            let printWin = window.open('', '_blank', 'width=450,height=600');
            printWin.document.write(`
                <html>
                <head><title>Credit Note</title>
                <style>body { font-family: monospace; font-size: 12px; margin: 15px; color: #000; }</style>
                </head>
                <body>
                    ${cnPreview.innerHTML}
                    <script>
                        setTimeout(() => { window.print(); window.close(); }, 400);
                    <\/script>
                </body>
                </html>
            `);
            printWin.document.close();
        }

        function sendActiveCreditNoteWA() {
            if (!activeCreditNoteId) return;
            let cn = creditNotes.find(x => x.id === activeCreditNoteId);
            if (!cn) return;
            let cleanPhone = (cn.phone || '').replace(/\D/g, '');
            if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
            if (cleanPhone.length < 10) return alert("Customer phone number is invalid or missing.");

            let itemsSummary = cn.items.map(i => `${i.name} (x${i.qty}) - ₹${i.total.toFixed(2)}`).join('\n');
            let msg = `🧾 *CREDIT NOTE / RETURN MEMO*\n*${settings.name.toUpperCase()}*\n`;
            msg += `Credit Note #: ${cn.id}\nAgainst Bill #: #${cn.saleId}\nDate: ${cn.date}\nCustomer: ${cn.cust}\n`;
            msg += `------------------------\n${itemsSummary}\n------------------------\n`;
            msg += `*Total Refund / Credit: ₹${cn.totalRefund.toFixed(2)}*\n`;
            msg += `Settlement: ${cn.settlementMode}\nReason: ${cn.reason}\nThank you! 🙏`;

            window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        function openCreditNotesList() {
            renderCreditNotesList();
            document.getElementById('creditNotesListModal').style.display = 'flex';
        }

        function renderCreditNotesList() {
            let q = (document.getElementById('cnSearchInput')?.value || '').toLowerCase();
            let tbody = document.getElementById('cnListTableBody');
            if (!tbody) return;

            let filtered = creditNotes.filter(cn => {
                return !q || (cn.id && cn.id.toLowerCase().includes(q)) || 
                             (cn.cust && cn.cust.toLowerCase().includes(q)) || 
                             (cn.saleId && cn.saleId.toLowerCase().includes(q));
            });

            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:20px; color:var(--text-muted);">No credit notes recorded yet.</td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map(cn => `
                <tr>
                    <td><b>${cn.id}</b></td>
                    <td><small>${(cn.date||'').split(',')[0]}</small></td>
                    <td>#${cn.saleId}</td>
                    <td><b>${cn.cust}</b></td>
                    <td style="color:var(--danger); font-weight:bold;">₹${(cn.totalRefund||0).toFixed(2)}</td>
                    <td><small>${cn.settlementMode}</small></td>
                    <td><small>${cn.reason}</small></td>
                    <td>
                        <button class="btn btn-blue" style="padding:2px 6px; font-size:0.75em;" onclick="printCreditNote('${cn.id}')">Reprint</button>
                    </td>
                </tr>
            `).join('');
        }

        // 6. REPORTS SUBNAV & ANALYTICS
        function switchReportSubTab(tab) {
            currentReportSubTab = tab;
            document.querySelectorAll('.subnav-tab').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.rep-panel').forEach(p => p.style.display = 'none');

            let btn = document.getElementById('tab-rep-' + tab);
            if (btn) btn.classList.add('active');
            let panel = document.getElementById('rep-panel-' + tab);
            if (panel) panel.style.display = 'block';

            if (tab === 'tax') generateReport();
            else if (tab === 'top') renderTopSellingProducts();
            else if (tab === 'comp') renderSalesComparison();
            else if (tab === 'dead') renderDeadStockReport();
            else if (tab === 'audit') renderAuditLogs();
        }

        // TOP SELLING PRODUCTS
        function renderTopSellingProducts() {
            let period = document.getElementById('topSellingPeriod')?.value || '30days';
            let now = new Date();
            let activeSales = sales.filter(s => !s.returned);

            let filteredSales = activeSales.filter(s => {
                if (!s.date) return false;
                if (period === 'today') return isSameDay(s.date, now);
                let sDate = parseDateSafe(s.date);
                if (!sDate) return false;
                if (period === '7days') return (now - sDate) <= (7 * 86400000);
                if (period === '30days') return (now - sDate) <= (30 * 86400000);
                if (period === 'thisMonth') return sDate.getMonth() === now.getMonth() && sDate.getFullYear() === now.getFullYear();
                return true; // all
            });

            let prodMap = {};
            let totalUnitsAll = 0;
            let totalRevAll = 0;
            let totalProfitAll = 0;

            filteredSales.forEach(s => {
                (s.items || []).forEach(item => {
                    let pid = item.id || item.name;
                    if (!prodMap[pid]) {
                        let invMatch = inventory.find(x => String(x.id) === String(item.id) || x.name === item.name);
                        let cost = invMatch ? (invMatch.purchasePrice || 0) : 0;
                        prodMap[pid] = {
                            id: pid,
                            name: item.name,
                            category: invMatch ? (invMatch.category || 'General') : 'General',
                            unitsSold: 0,
                            revenue: 0,
                            costPrice: cost
                        };
                    }
                    let q = parseFloat(item.qty) || 0;
                    let r = q * (parseFloat(item.price) || 0);
                    prodMap[pid].unitsSold += q;
                    prodMap[pid].revenue += r;
                    totalUnitsAll += q;
                    totalRevAll += r;
                });
            });

            let list = Object.values(prodMap).sort((a, b) => b.unitsSold - a.unitsSold);

            list.forEach(p => {
                p.totalCost = p.unitsSold * p.costPrice;
                p.profit = p.revenue - p.totalCost;
                totalProfitAll += p.profit;
            });

            document.getElementById('top-units-count').innerText = totalUnitsAll;
            document.getElementById('top-revenue-amt').innerText = '₹' + totalRevAll.toFixed(2);
            document.getElementById('top-profit-amt').innerText = '₹' + totalProfitAll.toFixed(2);
            document.getElementById('top-star-prod').innerText = list.length > 0 ? `${list[0].name} (${list[0].unitsSold} pcs)` : '--';

            let tbody = document.getElementById('topSellingTableBody');
            if (!tbody) return;

            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:25px; color:var(--text-muted);">No product sales recorded in the selected timeframe.</td></tr>`;
                return;
            }

            tbody.innerHTML = list.map((p, idx) => {
                let rank = idx + 1;
                let medalBadge = `<span class="rank-medal">${rank}</span>`;
                if (rank === 1) medalBadge = `<span class="rank-medal rank-1">🥇 1</span>`;
                else if (rank === 2) medalBadge = `<span class="rank-medal rank-2">🥈 2</span>`;
                else if (rank === 3) medalBadge = `<span class="rank-medal rank-3">🥉 3</span>`;

                let marginPct = p.revenue > 0 ? ((p.profit / p.revenue) * 100).toFixed(1) + '%' : '0%';
                let sharePct = totalRevAll > 0 ? ((p.revenue / totalRevAll) * 100).toFixed(1) : 0;

                return `
                    <tr>
                        <td style="text-align:center;">${medalBadge}</td>
                        <td><b>${p.name}</b></td>
                        <td><small style="color:var(--text-muted);">${p.category}</small></td>
                        <td><b>${p.unitsSold}</b></td>
                        <td><b>₹${p.revenue.toFixed(2)}</b></td>
                        <td style="color:var(--success); font-weight:bold;">₹${p.profit.toFixed(2)}</td>
                        <td><span style="font-size:0.85em; font-weight:bold;">${marginPct}</span></td>
                        <td style="width:140px;">
                            <div style="background:var(--bg-body); border-radius:10px; height:8px; overflow:hidden; width:100%;">
                                <div style="background:var(--primary); height:100%; width:${sharePct}%;"></div>
                            </div>
                            <small style="font-size:0.75em; color:var(--text-muted);">${sharePct}% of sales</small>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function exportTopSellingCSV() {
            let period = document.getElementById('topSellingPeriod')?.value || '30days';
            let activeSales = sales.filter(s => !s.returned);
            let prodMap = {};
            activeSales.forEach(s => {
                (s.items || []).forEach(item => {
                    let pid = item.id || item.name;
                    if (!prodMap[pid]) {
                        let invMatch = inventory.find(x => String(x.id) === String(item.id) || x.name === item.name);
                        prodMap[pid] = { name: item.name, category: invMatch?.category || 'General', units: 0, revenue: 0, cost: invMatch?.purchasePrice || 0 };
                    }
                    let q = parseFloat(item.qty) || 0;
                    prodMap[pid].units += q;
                    prodMap[pid].revenue += q * (parseFloat(item.price) || 0);
                });
            });
            let list = Object.values(prodMap).sort((a,b) => b.units - a.units);
            let rows = [["Rank", "Product Name", "Category", "Units Sold", "Revenue", "Estimated Profit", "Margin %"]];
            list.forEach((p, idx) => {
                let profit = p.revenue - (p.units * p.cost);
                let margin = p.revenue > 0 ? ((profit / p.revenue) * 100).toFixed(1) + '%' : '0%';
                rows.push([idx + 1, `"${p.name.replace(/"/g, '""')}"`, `"${p.category}"`, p.units, p.revenue.toFixed(2), profit.toFixed(2), `"${margin}"`]);
            });
            let csvContent = rows.map(e => e.join(",")).join("\n");
            let blob = new Blob([csvContent], { type: 'text/csv' });
            let a = document.createElement('a'); a.href = URL.createObjectURL(blob);
            a.download = `Top_Selling_Products_${period}.csv`;
            a.click();
        }

        // SALES COMPARISON
        function renderSalesComparison() {
            let now = new Date();
            let curYear = now.getFullYear();
            let curMonth = now.getMonth();
            let activeSales = sales.filter(s => !s.returned);

            // Month over Month
            let thisMonthSales = 0, thisMonthOrders = 0;
            let lastMonthSales = 0, lastMonthOrders = 0;
            let lastMonthIndex = curMonth === 0 ? 11 : curMonth - 1;
            let lastMonthYear = curMonth === 0 ? curYear - 1 : curYear;

            activeSales.forEach(s => {
                let d = new Date(s.date);
                if (isNaN(d)) return;
                if (d.getFullYear() === curYear && d.getMonth() === curMonth) {
                    thisMonthSales += s.total;
                    thisMonthOrders++;
                } else if (d.getFullYear() === lastMonthYear && d.getMonth() === lastMonthIndex) {
                    lastMonthSales += s.total;
                    lastMonthOrders++;
                }
            });

            document.getElementById('comp-this-month').innerText = '₹' + thisMonthSales.toFixed(2);
            document.getElementById('comp-last-month').innerText = '₹' + lastMonthSales.toFixed(2);
            document.getElementById('comp-this-orders').innerText = thisMonthOrders;
            let thisMonthAOV = thisMonthOrders > 0 ? (thisMonthSales / thisMonthOrders) : 0;
            document.getElementById('comp-this-aov').innerText = '₹' + thisMonthAOV.toFixed(2);

            let momGrowth = lastMonthSales > 0 ? (((thisMonthSales - lastMonthSales) / lastMonthSales) * 100) : 0;
            let momBadge = document.getElementById('comp-mom-badge');
            if (momBadge) {
                if (lastMonthSales === 0) { momBadge.className = 'growth-badge-neutral'; momBadge.innerText = 'New Baseline'; }
                else if (momGrowth >= 0) { momBadge.className = 'growth-badge-up'; momBadge.innerText = `+${momGrowth.toFixed(1)}% 📈`; }
                else { momBadge.className = 'growth-badge-down'; momBadge.innerText = `${momGrowth.toFixed(1)}% 📉`; }
            }

            // Week over Week (Last 7 Days vs Prior 7 Days)
            let sevenDaysAgo = new Date(now.getTime() - (7 * 86400000));
            let fourteenDaysAgo = new Date(now.getTime() - (14 * 86400000));
            let thisWeekSales = 0, thisWeekOrders = 0;
            let lastWeekSales = 0;

            activeSales.forEach(s => {
                let d = new Date(s.date);
                if (isNaN(d)) return;
                if (d >= sevenDaysAgo && d <= now) {
                    thisWeekSales += s.total;
                    thisWeekOrders++;
                } else if (d >= fourteenDaysAgo && d < sevenDaysAgo) {
                    lastWeekSales += s.total;
                }
            });

            document.getElementById('comp-this-week').innerText = '₹' + thisWeekSales.toFixed(2);
            document.getElementById('comp-last-week').innerText = '₹' + lastWeekSales.toFixed(2);
            document.getElementById('comp-week-orders').innerText = thisWeekOrders;

            let wowGrowth = lastWeekSales > 0 ? (((thisWeekSales - lastWeekSales) / lastWeekSales) * 100) : 0;
            let wowBadge = document.getElementById('comp-wow-badge');
            if (wowBadge) {
                if (lastWeekSales === 0) { wowBadge.className = 'growth-badge-neutral'; wowBadge.innerText = 'New Baseline'; }
                else if (wowGrowth >= 0) { wowBadge.className = 'growth-badge-up'; wowBadge.innerText = `+${wowGrowth.toFixed(1)}% 📈`; }
                else { wowBadge.className = 'growth-badge-down'; wowBadge.innerText = `${wowGrowth.toFixed(1)}% 📉`; }
            }

            // Today vs Yesterday
            let yest = new Date(now.getTime() - 86400000);

            let todaySales = 0, todayBills = 0;
            let yestSales = 0;

            activeSales.forEach(s => {
                if (isSameDay(s.date, now)) { todaySales += s.total; todayBills++; }
                else if (isSameDay(s.date, yest)) { yestSales += s.total; }
            });

            document.getElementById('comp-today-sales').innerText = '₹' + todaySales.toFixed(2);
            document.getElementById('comp-yest-sales').innerText = '₹' + yestSales.toFixed(2);
            document.getElementById('comp-today-bills').innerText = todayBills;

            let todayGrowth = yestSales > 0 ? (((todaySales - yestSales) / yestSales) * 100) : 0;
            let todayBadge = document.getElementById('comp-today-badge');
            if (todayBadge) {
                if (yestSales === 0) { todayBadge.className = 'growth-badge-neutral'; todayBadge.innerText = 'New Day'; }
                else if (todayGrowth >= 0) { todayBadge.className = 'growth-badge-up'; todayBadge.innerText = `+${todayGrowth.toFixed(1)}% 📈`; }
                else { todayBadge.className = 'growth-badge-down'; todayBadge.innerText = `${todayGrowth.toFixed(1)}% 📉`; }
            }
        }

        // DEAD STOCK REPORT
        function renderDeadStockReport() {
            let threshold = document.getElementById('deadStockDaysFilter')?.value || '60';
            let now = new Date();
            let activeSales = sales.filter(s => !s.returned);

            // Map each product to its latest sale date
            let lastSoldMap = {};
            activeSales.forEach(s => {
                let sDate = new Date(s.date);
                if (isNaN(sDate)) return;
                (s.items || []).forEach(item => {
                    let pid = item.id || item.name;
                    if (!lastSoldMap[pid] || sDate > lastSoldMap[pid]) {
                        lastSoldMap[pid] = sDate;
                    }
                });
            });

            let deadItems = [];
            let totalIdleUnits = 0;
            let totalLockedCapital = 0;

            inventory.forEach(p => {
                let stock = parseFloat(p.stock) || 0;
                if (stock <= 0) return; // ignore out-of-stock items

                let pid = p.id || p.name;
                let lastSold = lastSoldMap[pid] || lastSoldMap[p.name];
                let isDead = false;
                let daysAgo = null;

                if (!lastSold) {
                    isDead = true; // Never sold
                    daysAgo = 'Never';
                } else {
                    let diffDays = Math.floor((now - lastSold) / 86400000);
                    daysAgo = diffDays;
                    if (threshold === 'never') isDead = false;
                    else if (diffDays >= parseInt(threshold)) isDead = true;
                }

                if (isDead) {
                    let cost = parseFloat(p.purchasePrice) || 0;
                    let locked = stock * cost;
                    totalIdleUnits += stock;
                    totalLockedCapital += locked;
                    deadItems.push({
                        id: p.id,
                        name: p.name,
                        category: p.category || 'General',
                        stock: stock,
                        costPrice: cost,
                        price: p.price || 0,
                        lockedCapital: locked,
                        daysAgo: daysAgo
                    });
                }
            });

            deadItems.sort((a, b) => b.lockedCapital - a.lockedCapital);

            document.getElementById('dead-items-count').innerText = deadItems.length;
            document.getElementById('dead-units-count').innerText = totalIdleUnits;
            document.getElementById('dead-capital-locked').innerText = '₹' + totalLockedCapital.toFixed(2);

            let tbody = document.getElementById('deadStockTableBody');
            if (!tbody) return;

            if (deadItems.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:25px; color:var(--text-muted);">🎉 Great news! No dead stock detected for the selected threshold.</td></tr>`;
                return;
            }

            tbody.innerHTML = deadItems.map(p => {
                let lastSoldDisplay = p.daysAgo === 'Never' ? '<span style="color:var(--danger); font-weight:bold;">Never Sold</span>' : `<span style="color:orange;">${p.daysAgo} days ago</span>`;
                return `
                    <tr>
                        <td><b>${p.name}</b></td>
                        <td><small style="color:var(--text-muted);">${p.category}</small></td>
                        <td><b>${p.stock}</b></td>
                        <td>₹${p.costPrice.toFixed(2)}</td>
                        <td>₹${p.price.toFixed(2)}</td>
                        <td style="color:var(--danger); font-weight:bold;">₹${p.lockedCapital.toFixed(2)}</td>
                        <td>${lastSoldDisplay}</td>
                        <td>
                            <button class="btn btn-warning" style="padding:2px 8px; font-size:0.75em;" onclick="editProduct('${p.id}')">Edit / Discount</button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function exportDeadStockCSV() {
            let threshold = document.getElementById('deadStockDaysFilter')?.value || '60';
            let now = new Date();
            let activeSales = sales.filter(s => !s.returned);
            let lastSoldMap = {};
            activeSales.forEach(s => {
                let sDate = new Date(s.date);
                if (isNaN(sDate)) return;
                (s.items || []).forEach(item => {
                    let pid = item.id || item.name;
                    if (!lastSoldMap[pid] || sDate > lastSoldMap[pid]) lastSoldMap[pid] = sDate;
                });
            });

            let rows = [["Product Name", "Category", "Stock", "Cost Price", "Selling Price", "Locked Capital", "Inactivity Status"]];
            inventory.forEach(p => {
                let stock = parseFloat(p.stock) || 0;
                if (stock <= 0) return;
                let pid = p.id || p.name;
                let lastSold = lastSoldMap[pid] || lastSoldMap[p.name];
                let isDead = false;
                let statusStr = '';
                if (!lastSold) { isDead = true; statusStr = 'Never Sold'; }
                else {
                    let diffDays = Math.floor((now - lastSold) / 86400000);
                    if (threshold !== 'never' && diffDays >= parseInt(threshold)) { isDead = true; statusStr = `${diffDays} days unsold`; }
                }
                if (isDead) {
                    let cost = parseFloat(p.purchasePrice) || 0;
                    rows.push([`"${p.name.replace(/"/g, '""')}"`, `"${p.category||'General'}"`, stock, cost.toFixed(2), (p.price||0).toFixed(2), (stock*cost).toFixed(2), `"${statusStr}"`]);
                }
            });
            let csvContent = rows.map(e => e.join(",")).join("\n");
            let blob = new Blob([csvContent], { type: 'text/csv' });
            let a = document.createElement('a'); a.href = URL.createObjectURL(blob);
            a.download = `Dead_Stock_Report_${threshold}days.csv`;
            a.click();
        }

        // 7. FESTIVAL GREETING BROADCAST
        function openFestivalGreetingModal(targetCustId = null) {
            let sel = document.getElementById('festiveCustSelect');
            sel.innerHTML = '<option value="all">📢 ALL Customers (Batch Broadcast)</option>' + 
                            customers.filter(c => c.name !== 'Walk-in').map(c => `<option value="${c.id}">${c.name} (${c.phone || '--'})</option>`).join('');
            if (targetCustId && Array.from(sel.options).some(o => o.value == targetCustId)) {
                sel.value = targetCustId;
            }
            updateFestiveGreetingPreview();
            document.getElementById('festiveLinksContainer').style.display = 'none';
            document.getElementById('festivalGreetingModal').style.display = 'flex';
        }

        function updateFestiveGreetingPreview() {
            let occasion = document.getElementById('festiveOccasionSelect')?.value || 'diwali';
            let custId = document.getElementById('festiveCustSelect')?.value;
            let c = customers.find(x => String(x.id) === String(custId));
            let namePlaceholder = c ? c.name : 'Valued Customer';

            let msg = '';
            if (occasion === 'diwali') {
                msg = `🪔 *Happy Diwali & Prosperous New Year!*\n\nDear ${namePlaceholder},\n\nWishing you and your family a festival full of sweet moments, joy, and prosperity! May the divine lights bring endless happiness to your home.\n\nSpecial festive regards from all of us at *${settings.name.toUpperCase()}*! 🙏✨`;
            } else if (occasion === 'holi') {
                msg = `🎨 *Happy Holi!*\n\nDear ${namePlaceholder},\n\nMay your life be filled with vibrant colors of happiness, good health, and success. Wishing you a colorful and joyous celebration with your family!\n\nBest wishes from *${settings.name}*! 🌈`;
            } else if (occasion === 'eid') {
                msg = `🌙 *Eid Mubarak!*\n\nDear ${namePlaceholder},\n\nMay this holy occasion bring peace, happiness, and prosperity to you and your loved ones. Wishing you a joyous Eid filled with blessings!\n\nWarm regards from *${settings.name}*! 🙏`;
            } else if (occasion === 'newyear') {
                msg = `🎆 *Happy New Year!*\n\nDear ${namePlaceholder},\n\nWishing you a joyful, prosperous, and successful year ahead! Thank you for being a part of our journey.\n\nHappy New Year from team *${settings.name}*! 🎉`;
            } else if (occasion === 'republic') {
                msg = `🇮🇳 *Happy Republic Day!*\n\nDear ${namePlaceholder},\n\nLet us celebrate the spirit of freedom, unity, and pride in our great nation. Wishing you a very Happy Republic Day!\n\nJai Hind from *${settings.name}*! 🇮🇳`;
            } else if (occasion === 'dussehra') {
                msg = `🏹 *Happy Dussehra & Navratri!*\n\nDear ${namePlaceholder},\n\nMay good always triumph over evil in your life. Wishing you success, wisdom, and good fortune!\n\nBest wishes from *${settings.name}*! 🙏`;
            } else if (occasion === 'birthday') {
                msg = `🎂 *Happy Birthday, ${namePlaceholder}!*\n\nWishing you a wonderful day filled with laughter and joy. As a small birthday gift from *${settings.name}*, enjoy a special celebratory discount on your next visit! 🎁\n\nHave a fantastic year ahead! 🎉`;
            } else if (occasion === 'anniversary') {
                msg = `💍 *Happy Anniversary, ${namePlaceholder}!*\n\nWarmest congratulations on your special day! Wishing you both endless happiness, love, and togetherness.\n\nWarm wishes from *${settings.name}*! 💐`;
            } else if (occasion === 'festive_sale') {
                msg = `🏷️ *Special Festive Offer Just For You!*\n\nDear ${namePlaceholder},\n\nCelebrate this festival with exclusive savings! Enjoy special discounts on all lamination, custom skins, PVC cards, and accessories this week at *${settings.name}*.\n\nVisit us today! Location: ${settings.city || 'Kurebhar'}. Ph: ${settings.phone || ''} 🙏`;
            }

            let txtEl = document.getElementById('festiveMsgText');
            if (txtEl) txtEl.value = msg;
        }

        function sendSingleFestivalGreetingWA() {
            let custId = document.getElementById('festiveCustSelect')?.value;
            let msg = document.getElementById('festiveMsgText')?.value || '';
            if (custId === 'all') {
                return generateFestiveBroadcastLinks();
            }
            let c = customers.find(x => String(x.id) === String(custId));
            if (!c) return alert("Please select a customer.");
            let cleanPhone = (c.phone || '').replace(/\D/g, '');
            if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
            if (cleanPhone.length < 10) return alert("Customer phone number is invalid or missing.");

            window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        function generateFestiveBroadcastLinks() {
            let msgTemplate = document.getElementById('festiveMsgText')?.value || '';
            let validCusts = customers.filter(c => c.name !== 'Walk-in' && (c.phone || '').replace(/\D/g, '').length >= 10);
            if (validCusts.length === 0) return alert("No valid customer phone numbers found in directory.");

            let container = document.getElementById('festiveLinksContainer');
            container.style.display = 'block';
            container.innerHTML = `<h5 style="margin:0 0 10px 0;">Click to Send (${validCusts.length} Customers):</h5>` + 
                validCusts.map(c => {
                    let cleanPhone = c.phone.replace(/\D/g, '');
                    if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                    let personalMsg = msgTemplate.replace(/Valued Customer/g, c.name);
                    return `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border-color); font-size:0.85em;">
                            <span><b>${c.name}</b> (${c.phone})</span>
                            <a href="https://wa.me/${cleanPhone}?text=${encodeURIComponent(personalMsg)}" target="_blank" class="btn btn-green" style="padding:3px 8px; font-size:0.8em; text-decoration:none;">📱 Send Wish</a>
                        </div>
                    `;
                }).join('');
        }

        // 8. GOOGLE REVIEW & FEEDBACK REQUEST
        function requestGoogleReview(saleId = null, custId = null) {
            let reviewUrl = settings.googleReviewUrl || '';
            let custName = 'Customer';
            let phone = '';

            if (saleId) {
                let s = sales.find(x => x.id === saleId);
                if (s) { custName = s.cust; phone = s.phone; }
            } else if (custId) {
                let c = customers.find(x => String(x.id) === String(custId));
                if (c) { custName = c.name; phone = c.phone; }
            }

            let cleanPhone = (phone || '').replace(/\D/g, '');
            if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
            if (cleanPhone.length < 10) return alert("Customer phone number is invalid or missing.");

            let reviewLinkStr = reviewUrl ? `\n${reviewUrl}` : '';
            let msg = `Dear ${custName},\n\nThank you for choosing *${settings.name.toUpperCase()}*! We hope you loved your order and our service. ⭐⭐⭐⭐⭐\n\nCould you please take 20 seconds to drop us a quick 5-star review on Google? It means the world to our small local business:${reviewLinkStr}\n\nThank you for your trust and support! 🙏`;

            window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        // 9. LIVE BILL PREVIEW
        function previewBillTemplate() {
            // Create dummy sale object for live preview
            let dummySale = {
                id: getIndianFiscalYear() ? `INV/${getIndianFiscalYear()}/0042` : 'INV-2026-0042',
                date: new Date().toLocaleString(),
                cust: 'Rahul Sharma',
                phone: '9876543210',
                payMode: 'UPI',
                due: 50.00,
                advancePaid: 350.00,
                total: 400.00,
                cashier: currentStaffName || 'Admin',
                items: [
                    { name: 'Matte Mobile Skin (iPhone 15)', qty: 1, price: 250.00 },
                    { name: 'PVC Smart Identity Card', qty: 1, price: 150.00 }
                ]
            };
            generateReceiptHTML(dummySale);
            let targetHtml = document.getElementById('receipt-print-area').innerHTML;
            document.getElementById('billPreviewContainer').innerHTML = targetHtml;
            document.getElementById('billPreviewModal').style.display = 'flex';
        }

    
        // =======================================================
        // === 4 NEW FEATURES: TRACKING, HOLD, COUPONS, DUES ===
        // =======================================================

        // State variables (heldBills, coupons, currentAppliedCoupon) initialized in DATA STATE at top
         // ----------------------------------------------------
        // 2. HOLD / PARK BILL (DRAFTS) SYSTEM
        // ----------------------------------------------------
        function holdCurrentBill() {
            if (cart.length === 0) return alert("Your cart is empty! Add items before putting a bill on hold.");
            let cid = document.getElementById('posCustomerSelect').value;
            let c = customers.find(x => String(x.id) === String(cid));
            let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹','')) || 0;

            let defaultLabel = (c && c.name !== 'Walk-in') ? c.name : (cart[0]?.name ? `${cart[0].name} (${cart.length} items)` : 'Draft Bill');
            let note = prompt("Enter a label or customer note for this parked bill:", defaultLabel);
            if (note === null) return; // user cancelled

            let draft = {
                id: 'HOLD-' + (Date.now()).toString().slice(-4),
                timestamp: new Date().toISOString(),
                time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                date: new Date().toLocaleDateString(),
                note: note.trim() || defaultLabel,
                customerId: cid,
                customerName: c ? c.name : 'Walk-in',
                cart: JSON.parse(JSON.stringify(cart)),
                shipping: document.getElementById('posShipping').value,
                tax: document.getElementById('posTax').value,
                discount: document.getElementById('posDiscount').value,
                discountType: document.getElementById('posDiscountType').value,
                loyalty: document.getElementById('posLoyalty').value,
                advance: document.getElementById('posAdvance').value,
                payMode: document.getElementById('posPayMode').value,
                appliedCoupon: currentAppliedCoupon ? { ...currentAppliedCoupon } : null,
                total: total
            };

            heldBills.unshift(draft);
            logAudit('BILL_HELD', `Parked draft bill ${draft.id} for ${draft.customerName} (₹${total.toFixed(2)})`);
            saveToStorage();

            // Clear active cart for the next customer
            resetCart();
            removeAppliedCoupon();
            updateHeldBillsBadge();
            alert(`✓ Bill parked successfully as "${draft.note}"! You can now bill the next customer.`);
        }

        function updateHeldBillsBadge() {
            let el = document.getElementById('heldBillsBadge');
            if (el) el.innerText = heldBills.length;
        }

        function openHeldBillsModal() {
            let container = document.getElementById('heldBillsListContainer');
            if (!container) return;

            if (heldBills.length === 0) {
                container.innerHTML = `
                    <div style="text-align:center; padding:30px; color:var(--text-muted);">
                        <div style="font-size:2.5em; margin-bottom:10px;">⏸️</div>
                        <p style="margin:0; font-weight:600;">No parked bills right now.</p>
                        <small>Click "⏸️ Hold Bill" in POS whenever a customer is taking time.</small>
                    </div>
                `;
            } else {
                container.innerHTML = heldBills.map((b, idx) => {
                    let itemsSummary = (b.cart || []).map(i => `${i.name} (x${i.qty})`).join(', ');
                    if (itemsSummary.length > 50) itemsSummary = itemsSummary.slice(0, 47) + '...';
                    return `
                        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:10px; padding:12px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span style="font-weight:bold; font-size:1.05em; color:var(--primary);">${b.note}</span>
                                    <span class="held-badge">${b.id}</span>
                                    <small style="color:var(--text-muted);">${b.time}</small>
                                </div>
                                <div style="font-size:0.85em; color:var(--text-muted); margin-top:4px;">
                                    Customer: <b>${b.customerName}</b> | Items: <b>${(b.cart||[]).length}</b> | Total: <b style="color:var(--text-main);">₹${b.total.toFixed(2)}</b>
                                </div>
                                <div style="font-size:0.8em; color:var(--text-muted); margin-top:2px;">
                                    <i>${itemsSummary}</i>
                                </div>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button class="btn btn-blue" style="padding:6px 12px; font-size:0.85em;" onclick="resumeHeldBill('${b.id}')">▶️ Resume</button>
                                <button class="btn btn-gray" style="color:red; padding:6px 10px; font-size:0.85em;" onclick="discardHeldBill('${b.id}')">🗑️</button>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            document.getElementById('heldBillsModal').style.display = 'flex';
        }

        function resumeHeldBill(draftId) {
            let draft = heldBills.find(b => b.id === draftId);
            if (!draft) return alert("Draft bill not found.");

            if (cart.length > 0) {
                if (!confirm("Your current POS cart has items. Resuming this parked bill will replace the current cart. Continue?")) return;
            }

            cart = JSON.parse(JSON.stringify(draft.cart || []));
            if (draft.customerId) {
                let sel = document.getElementById('posCustomerSelect');
                if (sel && Array.from(sel.options).some(o => o.value == draft.customerId)) {
                    sel.value = draft.customerId;
                }
            }
            document.getElementById('posShipping').value = draft.shipping || '';
            document.getElementById('posTax').value = draft.tax || '';
            document.getElementById('posDiscount').value = draft.discount || '';
            document.getElementById('posDiscountType').value = draft.discountType || 'flat';
            document.getElementById('posLoyalty').value = draft.loyalty || '';
            document.getElementById('posAdvance').value = draft.advance || '';
            document.getElementById('posPayMode').value = draft.payMode || 'Cash';

            if (draft.appliedCoupon) {
                currentAppliedCoupon = draft.appliedCoupon;
                let b = document.getElementById('appliedCouponBadge');
                if (b) {
                    b.style.display = 'flex';
                    document.getElementById('appliedCouponText').innerText = `🏷️ '${currentAppliedCoupon.code}' Applied`;
                }
            } else {
                removeAppliedCoupon();
            }

            // Remove from held bills
            heldBills = heldBills.filter(b => b.id !== draftId);
            saveToStorage();
            updateHeldBillsBadge();
            updateCart();
            closeModals();
            switchTab('pos');
        }

        function discardHeldBill(draftId) {
            if (!confirm("Are you sure you want to discard this parked bill?")) return;
            heldBills = heldBills.filter(b => b.id !== draftId);
            saveToStorage();
            updateHeldBillsBadge();
            openHeldBillsModal();
        }

        // ----------------------------------------------------
        // 3. DISCOUNT COUPON CODES SYSTEM
        // ----------------------------------------------------
        function applyCoupon(codeParam = null) {
            let inputEl = document.getElementById('posCouponInput');
            let code = (codeParam || (inputEl ? inputEl.value : '')).trim().toUpperCase();
            if (!code) return alert("Please enter a coupon code.");

            let c = coupons.find(x => x.code.toUpperCase() === code);
            if (!c) return alert(`Coupon code '${code}' is invalid or does not exist.`);
            if (!c.active) return alert(`Coupon code '${code}' is currently inactive.`);

            let subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
            if (c.minOrder && subtotal < c.minOrder) {
                return alert(`Coupon '${code}' requires a minimum order of ₹${c.minOrder}. Your current subtotal is ₹${subtotal.toFixed(2)}.`);
            }

            let discVal = 0;
            if (c.type === 'percent') {
                discVal = subtotal * (c.val / 100);
                if (c.maxDisc && discVal > c.maxDisc) discVal = c.maxDisc;
                document.getElementById('posDiscountType').value = 'percent';
                document.getElementById('posDiscount').value = c.val;
            } else {
                discVal = c.val;
                document.getElementById('posDiscountType').value = 'flat';
                document.getElementById('posDiscount').value = c.val;
            }

            currentAppliedCoupon = c;

            let badge = document.getElementById('appliedCouponBadge');
            if (badge) {
                badge.style.display = 'flex';
                let discText = c.type === 'percent' ? `${c.val}% (₹${discVal.toFixed(2)})` : `₹${c.val}`;
                document.getElementById('appliedCouponText').innerText = `🏷️ '${c.code}' Applied: -${discText}`;
            }
            if (inputEl) inputEl.value = '';

            updateCart();
        }

        function removeAppliedCoupon() {
            currentAppliedCoupon = null;
            let badge = document.getElementById('appliedCouponBadge');
            if (badge) badge.style.display = 'none';
            document.getElementById('posDiscount').value = '';
            updateCart();
        }

        function renderPosCouponChips() {
            let container = document.getElementById('posCouponChips');
            if (!container) return;
            let activeCoupons = coupons.filter(c => c.active);
            if (activeCoupons.length === 0) {
                container.innerHTML = '';
                return;
            }
            container.innerHTML = activeCoupons.map(c => {
                let label = c.type === 'percent' ? `${c.val}% OFF` : `₹${c.val} OFF`;
                return `<span class="coupon-chip" onclick="applyCoupon('${c.code}')">🏷️ ${c.code} (${label})</span>`;
            }).join('');
        }

        function openCouponsModal() {
            renderCouponsList();
            document.getElementById('couponsModal').style.display = 'flex';
        }

        function renderCouponsList() {
            let tbody = document.getElementById('couponsTableBody');
            let setContainer = document.getElementById('settingsCouponsContainer');

            let rowsHTML = coupons.map((c, idx) => {
                let discStr = c.type === 'percent' ? `${c.val}%` : `₹${c.val}`;
                let minStr = c.minOrder ? `₹${c.minOrder}` : '--';
                let statusBadge = c.active ? `<span style="color:var(--success); font-weight:bold;">Active</span>` : `<span style="color:var(--text-muted);">Inactive</span>`;
                return `
                    <tr>
                        <td><b>${c.code}</b></td>
                        <td>${discStr}</td>
                        <td>${minStr}</td>
                        <td>${c.timesUsed || 0} times</td>
                        <td>${statusBadge}</td>
                        <td>
                            <button class="btn btn-gray" style="padding:2px 6px; font-size:0.75em;" onclick="toggleCouponStatus('${c.code}')">${c.active ? 'Pause' : 'Activate'}</button>
                            <button class="btn btn-danger" style="padding:2px 6px; font-size:0.75em;" onclick="deleteCoupon('${c.code}')">Del</button>
                        </td>
                    </tr>
                `;
            }).join('');

            if (tbody) {
                tbody.innerHTML = coupons.length ? rowsHTML : `<tr><td colspan="6" style="text-align:center; padding:15px; color:var(--text-muted);">No coupons created yet.</td></tr>`;
            }
            if (setContainer) {
                setContainer.innerHTML = coupons.length ? `
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        ${coupons.map(c => `<span class="coupon-chip" style="font-size:0.85em;"><b>${c.code}</b>: ${c.type==='percent'?c.val+'%':'₹'+c.val} ${c.active?'(Active)':'(Paused)'}</span>`).join('')}
                    </div>
                ` : `<small style="color:var(--text-muted);">No coupons active. Click "Create Coupon" above.</small>`;
            }
            renderPosCouponChips();
        }

        function saveCoupon() {
            let code = document.getElementById('coupCode').value.trim().toUpperCase();
            let type = document.getElementById('coupType').value;
            let val = parseFloat(document.getElementById('coupVal').value) || 0;
            let minOrder = parseFloat(document.getElementById('coupMin').value) || 0;
            let maxDisc = parseFloat(document.getElementById('coupMax').value) || 0;

            if (!code || val <= 0) return alert("Please enter valid coupon code and discount value.");
            if (coupons.some(c => c.code === code)) return alert(`Coupon code '${code}' already exists.`);

            coupons.push({ code, type, val, minOrder, maxDisc, active: true, timesUsed: 0 });
            logAudit('COUPON_CREATED', `Created discount coupon ${code} (${type==='percent'?val+'%':'₹'+val})`);
            saveToStorage();

            document.getElementById('coupCode').value = '';
            document.getElementById('coupVal').value = '';
            document.getElementById('coupMin').value = '';
            document.getElementById('coupMax').value = '';
            renderCouponsList();
            alert(`Coupon '${code}' created successfully!`);
        }

        function toggleCouponStatus(code) {
            let c = coupons.find(x => x.code === code);
            if (c) {
                c.active = !c.active;
                saveToStorage();
                renderCouponsList();
            }
        }

        function deleteCoupon(code) {
            if (!confirm(`Delete coupon '${code}'?`)) return;
            coupons = coupons.filter(c => c.code !== code);
            saveToStorage();
            renderCouponsList();
        }

        // ----------------------------------------------------
        // 4. WHATSAPP DUE PAYMENT REMINDER HUB & BROADCAST
        // ----------------------------------------------------
        function openDueRemindersModal(defaultType = 'All') {
            if (document.getElementById('drTypeFilter')) {
                document.getElementById('drTypeFilter').value = defaultType;
            }
            renderDueReminders();
            document.getElementById('drBatchLinksArea').style.display = 'none';
            document.getElementById('dueRemindersModal').style.display = 'flex';
        }

        function renderDueReminders() {
            let q = (document.getElementById('drSearch')?.value || '').toLowerCase();
            let typeFilter = document.getElementById('drTypeFilter')?.value || 'All';
            let tbody = document.getElementById('dueRemindersTableBody');
            if (!tbody) return;

            let dueCustomers = customers.filter(c => {
                if (c.name === 'Walk-in' || !c.due || c.due <= 0) return false;
                let matchType = (typeFilter === 'All') || (c.type || 'Customer') === typeFilter;
                let matchQ = !q || c.name.toLowerCase().includes(q) || (c.phone && c.phone.includes(q));
                return matchType && matchQ;
            });

            // Metrics
            let totalDue = customers.filter(c => c.name !== 'Walk-in' && c.due > 0).reduce((sum, c) => sum + (c.due || 0), 0);
            let resellerDue = customers.filter(c => c.type === 'Reseller' && c.due > 0).reduce((sum, c) => sum + (c.due || 0), 0);
            let custCount = customers.filter(c => c.name !== 'Walk-in' && c.due > 0).length;

            document.getElementById('dr-total-due').innerText = '₹' + totalDue.toFixed(2);
            document.getElementById('dr-cust-count').innerText = custCount;
            document.getElementById('dr-reseller-due').innerText = '₹' + resellerDue.toFixed(2);

            if (dueCustomers.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding:25px; color:var(--text-muted);">🎉 Awesome! No customers match the pending dues criteria.</td></tr>`;
                return;
            }

            tbody.innerHTML = dueCustomers.map(c => {
                let unpaidBills = sales.filter(s => s.cust === c.name && !s.returned && s.due > 0);
                return `
                    <tr>
                        <td><b>${c.name}</b></td>
                        <td>${c.phone || '--'}</td>
                        <td><span style="font-size:0.85em; color:var(--text-muted);">${c.type || 'Customer'}</span></td>
                        <td style="color:var(--danger); font-weight:bold;">₹${(c.due || 0).toFixed(2)}</td>
                        <td>${unpaidBills.length} bills</td>
                        <td>
                            <button class="btn btn-green" style="padding:3px 8px; font-size:0.8em; margin-right:4px;" onclick="sendCustomerDueReminderWA('${c.id}')">📱 Remind WA</button>
                            <button class="btn btn-blue" style="padding:3px 8px; font-size:0.8em;" onclick="closeModals(); openCustomerPaymentModal('${c.id}')">💵 Pay</button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function sendCustomerDueReminderWA(custId) {
            let c = customers.find(x => String(x.id) === String(custId));
            if (!c) return alert("Customer not found.");
            let cleanPhone = (c.phone || '').replace(/\D/g, '');
            if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
            if (cleanPhone.length < 10) return alert("Customer phone number is invalid or missing.");

            let unpaidSales = sales.filter(s => s.cust === c.name && !s.returned && s.due > 0);
            let billsSummary = unpaidSales.map(s => `• Bill #${s.id} (${(s.date||'').split(',')[0]}): Due ₹${s.due.toFixed(2)}`).join('\n');

            let upiId = settings.upiId || "8726195000@ybl";
            let tone = document.getElementById('drToneSelect')?.value || 'friendly';

            let msg = '';
            if (tone === 'friendly') {
                msg = `Dear ${c.name}, greetings from *${settings.name.toUpperCase()}*! 🙏\n\n`;
                msg += `This is a gentle, friendly reminder regarding your outstanding balance of *₹${(c.due||0).toFixed(2)}*.\n\n`;
                if (billsSummary) msg += `*Pending Invoice Summary:*\n${billsSummary}\n\n`;
                msg += `💸 *You can quickly pay online via UPI:*\n${upiId}\n\n`;
                msg += `Kindly clear the balance at your earliest convenience or let us know if already paid. Thank you! ✨`;
            } else if (tone === 'formal') {
                msg = `*STATEMENT OF ACCOUNT - ${settings.name.toUpperCase()}*\n\n`;
                msg += `Customer Name: *${c.name}*\nPhone: ${c.phone}\nTotal Outstanding Balance: *₹${(c.due||0).toFixed(2)}*\n\n`;
                if (billsSummary) msg += `*Unpaid Bills List:*\n${billsSummary}\n\n`;
                msg += `Please remit the amount to UPI ID: *${upiId}* or pay directly at our store.\nFor queries, call: ${settings.phone || '8726195000'}. Thank you!`;
            } else if (tone === 'urgent') {
                msg = `⚠️ *URGENT PAYMENT REMINDER - ${settings.name.toUpperCase()}*\n\n`;
                msg += `Dear ${c.name},\nYour balance of *₹${(c.due||0).toFixed(2)}* is long overdue. Please arrange immediate settlement today.\n\n`;
                msg += `💸 *Instant UPI Payment ID:* ${upiId}\n\n`;
                msg += `Kindly send payment screenshot after completing the transfer. Thank you.`;
            }

            window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        function generateBatchDueReminderLinks() {
            let typeFilter = document.getElementById('drTypeFilter')?.value || 'All';
            let tone = document.getElementById('drToneSelect')?.value || 'friendly';
            let upiId = settings.upiId || "8726195000@ybl";

            let dueCustomers = customers.filter(c => {
                if (c.name === 'Walk-in' || !c.due || c.due <= 0) return false;
                let clean = (c.phone || '').replace(/\D/g, '');
                return clean.length >= 10 && (typeFilter === 'All' || (c.type || 'Customer') === typeFilter);
            });

            if (dueCustomers.length === 0) return alert("No valid customer phone numbers with outstanding dues.");

            let area = document.getElementById('drBatchLinksArea');
            area.style.display = 'block';
            area.innerHTML = `<h5 style="margin:0 0 10px 0; color:var(--text-main);">Click to Send Due Reminder (${dueCustomers.length} Customers):</h5>` +
                dueCustomers.map(c => {
                    let cleanPhone = c.phone.replace(/\D/g, '');
                    if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                    let msg = `Dear ${c.name}, gentle reminder from *${settings.name}* regarding your pending due balance of *₹${(c.due||0).toFixed(2)}*. Kindly pay via UPI: *${upiId}* or visit shop. Thank you! 🙏`;
                    return `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border-color); font-size:0.85em;">
                            <span><b>${c.name}</b> (${c.phone}) - <b style="color:red;">₹${c.due.toFixed(2)}</b></span>
                            <a href="https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}" target="_blank" class="btn btn-green" style="padding:3px 8px; font-size:0.8em; text-decoration:none;">📱 Send Reminder</a>
                        </div>
                    `;
                }).join('');
        }


        // ==========================================================
        // === 5 NEW FEATURES: SPLIT PAY, ARTWORK, BARCODE SHEET, ===
        // ===            HOTKEYS & STAFF PERMISSIONS             ===
        // ==========================================================

        // State variables (tempJobArtwork, activeViewerArtwork, activeViewerFilename) initialized in DATA STATE at top

        // ----------------------------------------------------
        // 1. SPLIT PAYMENT (CASH + UPI IN SAME BILL)
        // ----------------------------------------------------
        function handlePayModeChange() {
            let mode = document.getElementById('posPayMode')?.value;
            let splitRow = document.getElementById('posSplitInputsRow');
            if (!splitRow) return;

            if (mode === 'Split') {
                splitRow.style.display = 'block';
                let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹','')) || 0;
                let half = Math.round(total / 2);
                document.getElementById('posSplitCash').value = half;
                document.getElementById('posSplitUpi').value = Math.max(0, total - half);
            } else {
                splitRow.style.display = 'none';
            }
        }

        function calcSplitUpiFromCash() {
            let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹','')) || 0;
            let cash = parseFloat(document.getElementById('posSplitCash').value) || 0;
            document.getElementById('posSplitUpi').value = Math.max(0, total - cash);
        }

        function calcSplitCashFromUpi() {
            let total = parseFloat(document.getElementById('grandTotal').innerText.replace('₹','')) || 0;
            let upi = parseFloat(document.getElementById('posSplitUpi').value) || 0;
            document.getElementById('posSplitCash').value = Math.max(0, total - upi);
        }

        // ----------------------------------------------------
        // 2. ARTWORK / PHOTO ATTACHMENT ON JOB CARDS
        // ----------------------------------------------------
        function handleJobArtworkUpload(e) {
            let file = e.target.files[0];
            if (!file) return;
            let reader = new FileReader();
            reader.onload = function(evt) {
                let img = new Image();
                img.onload = function() {
                    let canvas = document.createElement('canvas');
                    let maxDim = 800; // high quality for printing
                    let w = img.width, h = img.height;
                    if (w > h) { if (w > maxDim) { h = Math.round(h * maxDim / w); w = maxDim; } }
                    else { if (h > maxDim) { w = Math.round(w * maxDim / h); h = maxDim; } }
                    canvas.width = w; canvas.height = h;
                    let ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, w, h);
                    tempJobArtwork = canvas.toDataURL('image/jpeg', 0.88);

                    let box = document.getElementById('jcArtworkPreviewBox');
                    let prev = document.getElementById('jcArtworkPreviewImg');
                    if (prev && box) {
                        prev.src = tempJobArtwork;
                        box.style.display = 'flex';
                    }
                    document.getElementById('jcArtworkUrl').value = '';
                };
                img.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }

        function updateJobArtworkPreview() {
            let url = document.getElementById('jcArtworkUrl')?.value.trim();
            let box = document.getElementById('jcArtworkPreviewBox');
            let prev = document.getElementById('jcArtworkPreviewImg');
            if (url && box && prev) {
                prev.src = url;
                box.style.display = 'flex';
                tempJobArtwork = url;
            }
        }

        function clearJobArtwork() {
            tempJobArtwork = '';
            let box = document.getElementById('jcArtworkPreviewBox');
            let prev = document.getElementById('jcArtworkPreviewImg');
            let fileInput = document.getElementById('jcArtworkFile');
            let urlInput = document.getElementById('jcArtworkUrl');
            if (box) box.style.display = 'none';
            if (prev) prev.src = '';
            if (fileInput) fileInput.value = '';
            if (urlInput) urlInput.value = '';
        }

        function viewArtworkModal(jobId) {
            let s = sales.find(x => x.id === jobId);
            if (!s || !s.jobArtwork) return alert("No design/artwork attached to this job card.");

            activeViewerArtwork = s.jobArtwork;
            activeViewerFilename = `${(s.cust||'Customer').replace(/[^a-zA-Z0-9]/g, '_')}_${(s.jobDevice||'Job').replace(/[^a-zA-Z0-9]/g, '_')}_Artwork.jpg`;

            document.getElementById('avm-title').innerText = `Artwork: ${s.jobDevice || 'Custom Job'}`;
            document.getElementById('avm-meta').innerText = `Customer: ${s.cust || '--'} | Order #: ${s.id}`;
            document.getElementById('avm-img').src = s.jobArtwork;

            document.getElementById('artworkViewerModal').style.display = 'flex';
        }

        function downloadActiveArtwork() {
            if (!activeViewerArtwork) return;
            let a = document.createElement('a');
            a.href = activeViewerArtwork;
            a.download = activeViewerFilename || 'Job_Artwork.jpg';
            a.click();
        }

        // ----------------------------------------------------
        // 3. BARCODE PRICE STICKER LABEL SHEET GENERATOR
        // ----------------------------------------------------
        function openBarcodeSheetModal(prodId = null) {
            let sel = document.getElementById('bsm-product-select');
            if (sel) {
                sel.innerHTML = '<option value="all">📦 All Inventory Products</option>' + 
                    inventory.map(p => `<option value="${p.id}">${p.name} (₹${p.price})</option>`).join('');
                if (prodId) sel.value = prodId;
            }
            renderBarcodeSheetPreview();
            document.getElementById('barcodeSheetModal').style.display = 'flex';
        }

        function renderBarcodeSheetPreview() {
            let selProd = document.getElementById('bsm-product-select')?.value || 'all';
            let layout = document.getElementById('bsm-layout-select')?.value || 'a4_24';
            let copies = parseInt(document.getElementById('bsm-copies')?.value) || 24;
            let showShop = document.getElementById('bsm-show-shop')?.checked !== false;
            let showPrice = document.getElementById('bsm-show-price')?.checked !== false;
            let showName = document.getElementById('bsm-show-name')?.checked !== false;

            let targetItems = [];
            if (selProd === 'all') {
                targetItems = inventory.slice(0, copies);
            } else {
                let found = inventory.find(p => String(p.id) === String(selProd));
                if (found) {
                    for (let i = 0; i < copies; i++) targetItems.push(found);
                }
            }

            if (targetItems.length === 0) targetItems = inventory.slice(0, 1);

            let container = document.getElementById('barcodeSheetPreviewContainer');
            if (!container) return;

            let cols = layout === 'a4_40' ? 4 : (layout.startsWith('thermal') ? 1 : 3);
            let gridCls = layout.startsWith('thermal') ? 'barcode-sheet-grid-thermal' : 'barcode-sheet-grid-a4';

            container.innerHTML = `
                <div style="display:grid; grid-template-columns: repeat(${cols}, 1fr); gap:6px;">
                    ${targetItems.map((item, idx) => {
                        let bVal = item.barcode || item.id;
                        let shopTitle = showShop ? `<div style="font-size:8px; font-weight:bold; letter-spacing:0.5px; text-transform:uppercase;">${settings.name}</div>` : '';
                        let nameTitle = showName ? `<div style="font-size:9px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:180px;">${item.name}</div>` : '';
                        let priceTag = showPrice ? `<div style="font-size:11px; font-weight:bold; margin-top:1px;">MRP: ₹${item.price}</div>` : '';
                        
                        return `
                            <div class="barcode-label-box" style="padding:4px;">
                                ${shopTitle}
                                ${nameTitle}
                                <div style="font-family:monospace; font-size:12px; font-weight:bold; letter-spacing:2px; margin:2px 0;">||| | |||| | |||</div>
                                <div style="font-size:8px; font-family:monospace;">${bVal}</div>
                                ${priceTag}
                            </div>
                        `;
                    }).join('')}
                </div>
            `;

            let summary = document.getElementById('bsm-summary-text');
            if (summary) summary.innerText = `Generated preview of ${targetItems.length} labels (${layout})`;
        }

        function executeBarcodeSheetPrint() {
            let preview = document.getElementById('barcodeSheetPreviewContainer');
            if (!preview) return;

            let layout = document.getElementById('bsm-layout-select')?.value || 'a4_24';
            let pageCss = layout.startsWith('thermal') ? 
                `@page { size: 50mm 25mm; margin: 0; } body { margin: 0; padding: 2px; }` : 
                `@page { size: A4; margin: 8mm; } body { margin: 0; padding: 0; }`;

            let printWin = window.open('', '_blank', 'width=800,height=600');
            printWin.document.write(`
                <html>
                <head>
                    <title>Barcode Price Labels</title>
                    <style>
                        ${pageCss}
                        body { font-family: sans-serif; color: black; background: white; }
                        .barcode-label-box {
                            border: 1px dashed #94a3b8; padding: 4px; text-align: center;
                            display: flex; flex-direction: column; justify-content: center; align-items: center;
                            min-height: 80px; page-break-inside: avoid;
                        }
                    </style>
                </head>
                <body>
                    ${preview.innerHTML}
                    <script>
                        setTimeout(() => { window.print(); window.close(); }, 400);
                    <\/script>
                </body>
                </html>
            `);
            printWin.document.close();
        }

        // ----------------------------------------------------
        // 4. PRO CASHIER HOTKEYS SYSTEM
        // ----------------------------------------------------
        function openHotkeysCheatSheetModal() {
            document.getElementById('hotkeysModal').style.display = 'flex';
        }

        document.addEventListener('keydown', function(e) {
            // Hotkeys should not trigger if user is actively writing in a textarea or text input UNLESS it's an F-key or Esc
            let isTextInput = (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA');

            if (e.key === 'F1') {
                e.preventDefault();
                switchTab('pos');
                let s = document.getElementById('posSearch');
                if (s) { s.focus(); s.select(); }
            } else if (e.key === 'F2') {
                e.preventDefault();
                if (cart.length > 0) {
                    document.getElementById('posPayMode').value = 'Cash';
                    handlePayModeChange();
                    completeSale('print');
                }
            } else if (e.key === 'F3') {
                e.preventDefault();
                if (cart.length > 0) {
                    document.getElementById('posPayMode').value = 'UPI';
                    handlePayModeChange();
                    completeSale('print');
                }
            } else if (e.key === 'F4') {
                e.preventDefault();
                holdCurrentBill();
            } else if (e.key === 'F7') {
                e.preventDefault();
                openHeldBillsModal();
            } else if (e.key === 'F8') {
                e.preventDefault();
                openQuickBill();
            } else if (e.key === 'F9') {
                e.preventDefault();
                openCameraScanner();
            } else if (e.key === 'Escape') {
                // If a modal is currently open, close it
                let openModal = document.querySelector('.modal-bg[style*="display: flex"], .modal-bg[style*="display: block"]');
                if (openModal) {
                    closeModals();
                }
            }
        });

        // ----------------------------------------------------
        // 5. STAFF PERMISSION MATRIX ENFORCEMENT
        // ----------------------------------------------------
        function applyStaffPermissions() {
            let isStaff = (userRole === 'staff');

            // Hide/mask purchase costs if enabled
            let hideCost = isStaff && (settings.staffHideCost !== false);

            document.querySelectorAll('.cost-price-data').forEach(el => {
                el.style.display = hideCost ? 'none' : 'inline';
            });
            document.querySelectorAll('.cost-price-masked').forEach(el => {
                el.style.display = hideCost ? 'inline' : 'none';
            });

            // Disallow product purchase price input in product modal
            let pPurPrice = document.getElementById('pPurchasePrice');
            if (pPurPrice) {
                if (hideCost) {
                    pPurPrice.disabled = true;
                    pPurPrice.value = '***';
                } else {
                    pPurPrice.disabled = false;
                }
            }

            // Disallow direct price edit in cart if enabled
            let disallowPriceEdit = isStaff && (settings.staffDisallowPriceEdit !== false);
            document.querySelectorAll('.cart-price-edit').forEach(el => {
                el.disabled = disallowPriceEdit;
            });
        }


        // ----------------------------------------------------
        // AUTO BARCODE / SKU (OPTIONAL) 1-CLICK GENERATOR
        // ----------------------------------------------------
        function getNextUniqueBarcode(existingSet) {
            if (!existingSet) {
                existingSet = new Set(inventory.map(p => (p.barcode || '').toString().trim().toUpperCase()).filter(Boolean));
            }
            // Standard 8-digit GS1/EAN format: 890 + 5-digit sequence (e.g. 89010001, 89010002...)
            let seq = 10001;
            let code = '890' + String(seq);
            while (existingSet.has(code.toUpperCase())) {
                seq++;
                code = '890' + String(seq);
            }
            existingSet.add(code.toUpperCase());
            return code;
        }

        function generateSingleProductBarcode() {
            let code = getNextUniqueBarcode();
            let input = document.getElementById('pBarcode');
            if (input) {
                input.value = code;
                input.focus();
                input.select();
            }
        }

        function autoGenerateAllBarcodes() {
            if (!inventory || inventory.length === 0) {
                return alert("No products found in inventory. Please add or import products first.");
            }

            let missing = inventory.filter(p => !p.barcode || p.barcode.toString().trim() === '');
            let existingSet = new Set(inventory.map(p => (p.barcode || '').toString().trim().toUpperCase()).filter(Boolean));
            let targetList = [];

            if (missing.length === 0) {
                let regen = confirm(`All ${inventory.length} products already have a Barcode / SKU assigned!\n\nDo you want to re-generate new standard sequential Barcodes (89010001, 89010002...) for ALL products?`);
                if (!regen) return;
                targetList = inventory;
                existingSet = new Set();
            } else {
                let ok = confirm(`⚡ 1-Click Auto Barcode / SKU Generator\n\nFound ${missing.length} of ${inventory.length} products without a Barcode / SKU.\n\nClick OK to auto-generate unique Barcodes / SKUs (e.g. 89010001, 89010002...) for all these ${missing.length} products with 1 click.\n(Existing barcodes on other products will be preserved).`);
                if (!ok) return;
                targetList = missing;
            }

            let updated = 0;
            targetList.forEach(p => {
                p.barcode = getNextUniqueBarcode(existingSet);
                updated++;
            });

            saveToStorage();
            refreshDisplays();
            if (typeof renderBarcodeSheetPreview === 'function' && document.getElementById('barcodeSheetModal')?.style.display === 'flex') {
                renderBarcodeSheetPreview();
            }
            logAudit('INVENTORY', `Auto-generated Barcode / SKU for ${updated} products in 1-click`);
            alert(`✅ Success!\nAuto-generated unique Barcode / SKU for ${updated} product(s) successfully!`);
        }


        // ----------------------------------------------------
        // MOBILE APP & REAL-TIME PHP SERVER PAIRING HELPERS
        // ----------------------------------------------------
        function getPairingUrl() {
            let baseUrl = window.location.origin + window.location.pathname;
            return `${baseUrl}?sync=${encodeURIComponent(shopSyncKey)}`;
        }

        function saveCustomSyncKey() {
            let key = document.getElementById('inputShopSyncKey').value.trim();
            if (!key) return alert("Please enter a valid Shop Sync Key.");
            if (confirm(`Change Shop Sync Key to '${key}'?\n\nAll your devices (PC & Mobile) must use this same key and PIN to share live data.`)) {
                shopSyncKey = key;
                localStorage.setItem('shop_sync_key', shopSyncKey);
                stopLiveSync();
                renderPairingQRCode();
                lockScreen();
                alert(`Sync Key updated! Please unlock with the PIN for '${key}'.`);
            }
        }

        function copyPairingLink() {
            let pairUrl = getPairingUrl();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(pairUrl).then(() => {
                    alert("Mobile Pairing link copied to clipboard!\n\n" + pairUrl);
                }).catch(() => {
                    prompt("Copy this Mobile Pairing link:", pairUrl);
                });
            } else {
                prompt("Copy this Mobile Pairing link:", pairUrl);
            }
        }

        function renderPairingQRCode() {
            let qrContainer = document.getElementById('mobile-pair-qrcode');
            if (!qrContainer) return;
            qrContainer.innerHTML = '';
            let pairUrl = getPairingUrl();
            let textEl = document.getElementById('mobile-pair-url-text');
            if (textEl) textEl.innerText = pairUrl;
            const inputKey = document.getElementById('inputShopSyncKey');
            if (inputKey) inputKey.value = shopSyncKey;

            new QRCode(qrContainer, {
                text: pairUrl,
                width: 140,
                height: 140,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        }

        // PWA Install Prompt handling
        let deferredPrompt = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            const banner = document.getElementById('mobile-install-banner');
            if (banner) banner.style.display = 'flex';
        });

        function installPWAApp() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(() => {
                    deferredPrompt = null;
                    dismissInstallBanner();
                });
            } else {
                alert("To install on Mobile:\n\n1. Open this app in Chrome on your phone.\n2. Tap the 3 dots (⋮) menu in Chrome.\n3. Tap 'Install app' or 'Add to Home screen'.");
            }
        }

        function dismissInstallBanner() {
            const banner = document.getElementById('mobile-install-banner');
            if (banner) banner.style.display = 'none';
        }

        // Service Worker registration
        if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
            navigator.serviceWorker.register('./sw.js').catch(() => {});
        }

    </script>
</body>
</html>
