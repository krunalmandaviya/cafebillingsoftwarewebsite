<?php
/* =============================================================
   SINGLE-FILE CAFE POS — index.php
   (dynamic categories + WhatsApp BILL IMAGE with number fix)
============================================================= */

require_once __DIR__ . '/config/config.php';

/* ---------- AUTO-CREATE TABLES ---------- */
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) UNIQUE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;");
$pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, category VARCHAR(80) NOT NULL, price DECIMAL(10,2) NOT NULL DEFAULT 0, description VARCHAR(255) DEFAULT '', image VARCHAR(500) DEFAULT '', emoji VARCHAR(10) DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;");
$pdo->exec("CREATE TABLE IF NOT EXISTS bills (id INT AUTO_INCREMENT PRIMARY KEY, bill_no VARCHAR(30) UNIQUE NOT NULL, order_no VARCHAR(30), customer VARCHAR(150) DEFAULT 'Walk-in customer', phone VARCHAR(30) DEFAULT '', payment VARCHAR(20) DEFAULT 'Cash', subtotal DECIMAL(12,2) DEFAULT 0, discount DECIMAL(12,2) DEFAULT 0, tax DECIMAL(12,2) DEFAULT 0, total DECIMAL(12,2) DEFAULT 0, bill_date DATETIME NOT NULL, INDEX idx_bill_date (bill_date)) ENGINE=InnoDB;");
$pdo->exec("CREATE TABLE IF NOT EXISTS bill_items (id INT AUTO_INCREMENT PRIMARY KEY, bill_id INT NOT NULL, menu_item_id INT DEFAULT NULL, name VARCHAR(150) NOT NULL, price DECIMAL(10,2) NOT NULL, qty INT NOT NULL, FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE) ENGINE=InnoDB;");

/* ---------- SEED ---------- */
if ((int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO categories (name) VALUES ('Coffee'),('Beverages'),('Snacks'),('Desserts')");
}
if ((int)$pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn() === 0) {
    $seed = [
        ['Espresso','Coffee',90,'Single shot','https://images.unsplash.com/photo-1510707577719-ae7c14805e3a?w=400&h=300&fit=crop&auto=format','☕'],
        ['Americano','Coffee',120,'Espresso & hot water','https://images.unsplash.com/photo-1551030173-122aabc4489c?w=400&h=300&fit=crop&auto=format','🖤'],
        ['Cappuccino','Coffee',150,'Espresso, milk foam','https://images.unsplash.com/photo-1572442388796-11668a67e53d?w=400&h=300&fit=crop&auto=format','☕'],
        ['Cafe Latte','Coffee',160,'Smooth milky coffee','https://images.unsplash.com/photo-1541167760496-1628856ab772?w=400&h=300&fit=crop&auto=format','🥛'],
        ['Cold Coffee','Beverages',180,'Chilled coffee','https://images.unsplash.com/photo-1517701604599-bb29b565090c?w=400&h=300&fit=crop&auto=format','🧋'],
        ['Iced Tea','Beverages',110,'Refreshing lemon tea','https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&h=300&fit=crop&auto=format','🧊'],
        ['Fresh Lime Soda','Beverages',100,'Sweet or salted','https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=400&h=300&fit=crop&auto=format','🍋'],
        ['Veg Sandwich','Snacks',140,'Grilled vegetable','https://images.unsplash.com/photo-1528735602780-2552fd46c7af?w=400&h=300&fit=crop&auto=format','🥪'],
        ['French Fries','Snacks',130,'Crispy salted fries','https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400&h=300&fit=crop&auto=format','🍟'],
        ['Cheese Garlic Bread','Snacks',160,'Cheesy garlic toast','https://images.unsplash.com/photo-1573140247632-f8fd74997d5c?w=400&h=300&fit=crop&auto=format','🥖'],
        ['Chocolate Brownie','Desserts',130,'Warm chocolate brownie','https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=400&h=300&fit=crop&auto=format','🍫'],
        ['Cheesecake','Desserts',190,'Creamy slice','https://images.unsplash.com/photo-1524351199678-941a58a3df50?w=400&h=300&fit=crop&auto=format','🍰'],
    ];
    $stmt = $pdo->prepare("INSERT INTO menu_items (name,category,price,description,image,emoji) VALUES (?,?,?,?,?,?)");
    foreach ($seed as $s) $stmt->execute($s);
}

/* ---------- AJAX ACTIONS ---------- */
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action) {
    header('Content-Type: application/json');
    try {
        switch ($action) {
            case 'get_menu':
                echo json_encode($pdo->query("SELECT * FROM menu_items ORDER BY id ASC")->fetchAll());
                break;
            case 'add_menu':
                $stmt = $pdo->prepare("INSERT INTO menu_items (name,category,price,description,image,emoji) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$_POST['name'], $_POST['category'], (float)$_POST['price'], $_POST['description'] ?? '', $_POST['image'] ?? '', $_POST['emoji'] ?? '']);
                echo json_encode(['id' => $pdo->lastInsertId()]);
                break;
            case 'update_menu':
                $stmt = $pdo->prepare("UPDATE menu_items SET name=?,category=?,price=?,description=?,image=?,emoji=? WHERE id=?");
                $stmt->execute([$_POST['name'], $_POST['category'], (float)$_POST['price'], $_POST['description'] ?? '', $_POST['image'] ?? '', $_POST['emoji'] ?? '', (int)$_POST['id']]);
                echo json_encode(['ok' => true]);
                break;
            case 'delete_menu':
                $pdo->prepare("DELETE FROM menu_items WHERE id=?")->execute([(int)$_POST['id']]);
                echo json_encode(['ok' => true]);
                break;
            case 'get_categories':
                echo json_encode($pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll());
                break;
            case 'add_category':
                $name = trim($_POST['name'] ?? '');
                if ($name === '') { echo json_encode(['error' => 'Name required']); break; }
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                echo json_encode(['id' => $pdo->lastInsertId()]);
                break;
            case 'update_category':
                $name = trim($_POST['name'] ?? '');
                if ($name === '') { echo json_encode(['error' => 'Name required']); break; }
                $oldStmt = $pdo->prepare("SELECT name FROM categories WHERE id=?");
                $oldStmt->execute([(int)$_POST['id']]);
                $oldName = $oldStmt->fetchColumn();
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE categories SET name=? WHERE id=?")->execute([$name, (int)$_POST['id']]);
                if ($oldName) $pdo->prepare("UPDATE menu_items SET category=? WHERE category=?")->execute([$name, $oldName]);
                $pdo->commit();
                echo json_encode(['ok' => true]);
                break;
            case 'delete_category':
                $id = (int)$_POST['id'];
                $oldStmt = $pdo->prepare("SELECT name FROM categories WHERE id=?");
                $oldStmt->execute([$id]);
                $oldName = $oldStmt->fetchColumn();
                if ($oldName) {
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE category=?");
                    $cnt->execute([$oldName]);
                    if ((int)$cnt->fetchColumn() > 0) { echo json_encode(['error' => 'Cannot delete — items still use this category']); break; }
                }
                $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
                echo json_encode(['ok' => true]);
                break;
            case 'get_bills':
                $rows = $pdo->query("SELECT * FROM bills ORDER BY bill_date DESC")->fetchAll();
                $itemStmt = $pdo->prepare("SELECT menu_item_id AS id, name, price, qty FROM bill_items WHERE bill_id=?");
                foreach ($rows as &$r) {
                    $itemStmt->execute([$r['id']]);
                    $r['items']   = $itemStmt->fetchAll();
                    $r['date']    = $r['bill_date'];
                    $r['billNo']  = $r['bill_no'];
                    $r['orderNo'] = $r['order_no'];
                    $r['total']   = (float)$r['total'];
                    $r['subtotal']= (float)$r['subtotal'];
                    $r['discount']= (float)$r['discount'];
                    $r['tax']     = (float)$r['tax'];
                }
                echo json_encode($rows);
                break;
            case 'create_bill':
                $data = json_decode(file_get_contents('php://input'), true);
                if (!$data || empty($data['items'])) { echo json_encode(['error'=>'Empty bill']); break; }
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO bills (bill_no,order_no,customer,phone,payment,subtotal,discount,tax,total,bill_date) VALUES (?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$data['billNo'], $data['orderNo'] ?? '', $data['customer'] ?? 'Walk-in customer', $data['phone'] ?? '', $data['payment'] ?? 'Cash', $data['subtotal'], $data['discount'], $data['tax'], $data['total'], date('Y-m-d H:i:s')]);
                $billId = $pdo->lastInsertId();
                $itemStmt = $pdo->prepare("INSERT INTO bill_items (bill_id,menu_item_id,name,price,qty) VALUES (?,?,?,?,?)");
                foreach ($data['items'] as $it) $itemStmt->execute([$billId, $it['id'] ?? null, $it['name'], $it['price'], $it['qty']]);
                $pdo->commit();
                echo json_encode(['ok' => true, 'id' => $billId]);
                break;
            case 'delete_bill':
                $pdo->prepare("DELETE FROM bills WHERE bill_no=?")->execute([$_POST['bill_no']]);
                echo json_encode(['ok' => true]);
                break;
            case 'clear_bills':
                $pdo->exec("DELETE FROM bills");
                echo json_encode(['ok' => true]);
                break;
            default:
                echo json_encode(['error' => 'Unknown action']);
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Krunal & Cafe · Café POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
  <style>
    :root{--ink:#1f1d1a;--muted:#7e7a73;--cream:#f9f7f3;--paper:#fff;--accent:#a56a4b;--accent-light:#f2e6de;--line:#ece7e0;--green:#2e6b4f;--green-light:#e6f0eb;--red:#b54a4a;--red-light:#faeaea;--blue:#3b6e9a;--blue-light:#e8eff7;--wa:#25D366;--wa-light:#e8f5e9;--wa-border:#c8e6c9;--shadow-sm:0 6px 20px rgba(41,33,24,0.04);--shadow-md:0 12px 30px rgba(41,33,24,0.07);--sidebar-w:260px;--sidebar-w-collapsed:78px}
    *{box-sizing:border-box}
    body{margin:0;background:var(--cream);color:var(--ink);font-family:'Inter',system-ui,sans-serif;line-height:1.5}
    .sidebar{position:fixed;top:0;left:0;bottom:0;width:var(--sidebar-w);background:#1a1815;color:#d8d2ca;display:flex;flex-direction:column;z-index:100;transition:width .25s ease;overflow:hidden}
    .sidebar.collapsed{width:var(--sidebar-w-collapsed)}
    .sidebar-brand{padding:22px 20px;border-bottom:1px solid rgba(255,255,255,.06);display:flex;align-items:center;gap:12px;min-height:76px}
    .sidebar-brand .logo{width:38px;height:38px;border-radius:12px;background:var(--accent);display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0}
    .sidebar-brand .brand-text{white-space:nowrap;overflow:hidden;transition:opacity .2s}
    .sidebar-brand .brand-text .title{font-family:'Playfair Display',serif;font-weight:700;font-size:18px;color:#fff;line-height:1.1}
    .sidebar-brand .brand-text .title span{color:var(--accent)}
    .sidebar-brand .brand-text .sub{font-size:9px;letter-spacing:1.5px;text-transform:uppercase;color:#8b847a;margin-top:2px}
    .sidebar.collapsed .brand-text{opacity:0;width:0}
    .sidebar-nav{flex:1;padding:16px 12px;display:flex;flex-direction:column;gap:4px;overflow-y:auto}
    .nav-section-label{font-size:10px;text-transform:uppercase;letter-spacing:1.5px;color:#6b6459;font-weight:600;padding:12px 12px 6px;white-space:nowrap;overflow:hidden}
    .sidebar.collapsed .nav-section-label{opacity:0;height:0;padding:0}
    .nav-item{display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:12px;color:#d8d2ca;cursor:pointer;transition:all .15s;white-space:nowrap;font-size:14px;font-weight:500;border:none;background:transparent;width:100%;text-align:left}
    .nav-item:hover{background:rgba(255,255,255,.05);color:#fff}
    .nav-item.active{background:var(--accent);color:#fff;font-weight:600}
    .nav-item i{font-size:18px;width:22px;text-align:center;flex-shrink:0}
    .sidebar.collapsed .nav-item .label{opacity:0}
    .nav-badge{margin-left:auto;background:rgba(255,255,255,.15);font-size:11px;padding:2px 8px;border-radius:10px;font-weight:600}
    .nav-item.active .nav-badge{background:rgba(255,255,255,.25)}
    .sidebar.collapsed .nav-badge{display:none}
    .sidebar-footer{padding:16px 12px;border-top:1px solid rgba(255,255,255,.06)}
    .toggle-btn{display:flex;align-items:center;justify-content:center;gap:10px;padding:10px 14px;background:rgba(255,255,255,.05);border:none;border-radius:12px;color:#d8d2ca;cursor:pointer;width:100%;font-size:13px;font-weight:500}
    .toggle-btn:hover{background:rgba(255,255,255,.1);color:#fff}
    .main-wrapper{margin-left:var(--sidebar-w);transition:margin-left .25s ease;min-height:100vh}
    body.sidebar-collapsed .main-wrapper{margin-left:var(--sidebar-w-collapsed)}
    .topbar{background:var(--paper);border-bottom:1px solid var(--line);padding:0 32px;height:76px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:20}
    .page-title{font-family:'Playfair Display',serif;font-size:22px;font-weight:600}
    .page-subtitle{font-size:12px;color:var(--muted);margin-top:1px}
    .pill-badge{background:var(--accent-light);color:var(--accent);font-size:11px;font-weight:600;padding:6px 12px;border-radius:40px;border:1px solid rgba(165,106,75,.15)}
    .content{padding:28px 32px 48px}
    .page-section{display:none;animation:fadeIn .25s ease}
    .page-section.active{display:block}
    @keyframes fadeIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
    .section-title{font-family:'Playfair Display',serif;font-size:24px;font-weight:600;margin-bottom:2px}
    .muted{color:var(--muted)}
    .small-muted{font-size:12px;color:var(--muted)}
    .panel{background:var(--paper);border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow-sm)}
    .menu-panel{padding:26px 24px}
    .cart-panel{padding:26px 24px;position:sticky;top:98px}
    .searchbox{position:relative}
    .searchbox i{position:absolute;left:16px;top:14px;color:#a9a29a;font-size:16px}
    .searchbox input{padding-left:44px;border-radius:14px;border:1px solid var(--line);height:48px;font-size:15px;background:#fcfbf9}
    .category-btn{border:1px solid var(--line);background:#fff;border-radius:40px;padding:9px 20px;font-size:13px;font-weight:500;color:#5f5951;white-space:nowrap;transition:all .15s}
    .category-btn.active{background:var(--ink);border-color:var(--ink);color:#fff;font-weight:600}
    .product-card{height:100%;border:1px solid var(--line);border-radius:18px;padding:12px 12px 16px;background:#fff;cursor:pointer;transition:all .2s;display:flex;flex-direction:column;overflow:hidden}
    .product-card:hover{transform:translateY(-4px);border-color:#d6bfae;box-shadow:0 16px 30px -10px rgba(94,72,54,.15)}
    .product-image{height:140px;border-radius:14px;background:#faf6f1;margin-bottom:12px;overflow:hidden;display:flex;align-items:center;justify-content:center}
    .product-image img{width:100%;height:100%;object-fit:cover;display:block}
    .product-image .fallback-emoji{font-size:48px;display:none;align-items:center;justify-content:center;width:100%;height:100%;background:#f5ede6}
    .product-name{font-size:15px;font-weight:650}
    .product-meta{font-size:11px;color:var(--muted);margin-top:3px}
    .product-price{font-weight:750;color:var(--accent);margin-top:auto;padding-top:14px;font-size:15px}
    .cart-items{max-height:360px;overflow-y:auto;padding-right:4px}
    .cart-item{display:grid;grid-template-columns:1fr auto;gap:12px;padding:16px 0;border-bottom:1px solid #f0ebe5}
    .cart-item:last-child{border-bottom:none}
    .qty-control{display:flex;align-items:center;gap:12px}
    .qty-control button{width:30px;height:30px;border:1px solid var(--line);border-radius:10px;background:#fff;font-weight:500;font-size:17px;color:#3a3530;display:flex;align-items:center;justify-content:center;padding:0;line-height:1}
    .qty-control button:hover{background:var(--accent-light);border-color:#cbb29e;color:var(--accent)}
    .summary-row{display:flex;justify-content:space-between;font-size:14px;margin:12px 0;color:#5a544c}
    .summary-row.total{font-size:20px;font-weight:800;color:var(--ink);padding-top:16px;border-top:1.5px dashed #d8d0c6;margin-top:8px}
    .btn-accent{background:var(--accent);color:#fff;border:0;border-radius:14px;font-weight:650;padding:14px 18px;font-size:15px;transition:all .15s}
    .btn-accent:hover{background:#8e5a3f;color:#fff}
    .btn-soft{background:#f6f2ed;border:1px solid var(--line);border-radius:12px;color:#4d453d;font-weight:500;font-size:13px;padding:8px 16px;transition:all .15s}
    .btn-soft:hover{background:#eee8e1;border-color:#d9cfc5;color:#2f2a24}
    .btn-wa{background:var(--wa);color:#fff;border:0;border-radius:14px;font-weight:650;padding:14px 18px;font-size:15px;transition:all .15s;display:inline-flex;align-items:center;justify-content:center;gap:8px}
    .btn-wa:hover{background:#1da851;color:#fff}
    .btn-wa-soft{background:var(--wa-light);border:1px solid var(--wa-border);color:#2e7d32;border-radius:12px;font-weight:500;font-size:13px;padding:8px 14px;transition:all .15s;display:inline-flex;align-items:center;gap:6px}
    .btn-wa-soft:hover{background:#d4ecd6;border-color:#a5d6a7;color:#1b5e20}
    .form-control,.form-select{border-color:var(--line);border-radius:12px;font-size:14px;padding:9px 14px;background:#fcfbf9}
    .form-control:focus,.form-select:focus{border-color:#c29e84;box-shadow:0 0 0 3px rgba(165,106,75,.1);background:#fff}
    .empty{text-align:center;color:var(--muted);padding:48px 16px;font-size:14px}
    .empty i{font-size:38px;display:block;margin-bottom:12px;opacity:.4}
    .pill{background:#f3ece6;color:var(--accent);font-size:11px;font-weight:600;padding:5px 12px;border-radius:40px;display:inline-block}
    .pill-green{background:var(--green-light);color:var(--green)}
    .table thead th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600;border-bottom:1px solid var(--line);padding:12px 10px}
    .table td{padding:14px 10px;vertical-align:middle;border-bottom:1px solid #f2eee9}
    .toast{border-radius:14px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow-md)}
    .toast-body{padding:14px 18px;font-size:14px;font-weight:500}
    .stat-card{padding:24px;border-radius:20px;border:1px solid var(--line);background:#fff;box-shadow:var(--shadow-sm);transition:transform .2s,box-shadow .2s}
    .stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
    .stat-icon{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:16px}
    .stat-value{font-size:28px;font-weight:800;letter-spacing:-.5px;line-height:1.1;margin-bottom:4px}
    .stat-label{font-size:12px;font-weight:500;color:var(--muted);text-transform:uppercase;letter-spacing:.5px}
    .thumb{width:44px;height:44px;border-radius:10px;object-fit:cover;background:#f5ede6}
    .product-form-card{background:#fcfbf9;border:1px dashed var(--line);border-radius:16px;padding:24px}
    .ledger-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px}
    .ledger-summary-card{background:#fcfbf9;border:1px solid var(--line);border-radius:14px;padding:16px}
    .ledger-summary-card .label{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600;margin-bottom:6px}
    .ledger-summary-card .value{font-size:20px;font-weight:800}
    .ledger-day-row{display:grid;grid-template-columns:130px 1fr 120px 120px 40px;gap:12px;align-items:center;padding:14px 10px;border-bottom:1px solid #f2eee9;cursor:pointer}
    .ledger-day-row:hover{background:#fcfbf9}
    .ledger-day-row.header{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600;border-bottom:1px solid var(--line);padding:12px 10px;cursor:default}
    .ledger-day-row .day-date{font-weight:600;font-size:14px}
    .ledger-day-row .day-bar-wrap{background:#f0ebe5;border-radius:40px;height:8px;overflow:hidden}
    .ledger-day-row .day-bar{height:100%;background:var(--accent);border-radius:40px}
    .ledger-day-row .day-amount{font-weight:700;color:var(--accent);text-align:right}
    .ledger-day-row .day-count{text-align:right;font-size:13px;color:var(--muted)}
    .ledger-day-row .day-toggle{text-align:right}
    .ledger-day-detail{background:#fcfbf9;border-radius:12px;margin:4px 0 12px;padding:12px 16px;display:none;border:1px dashed var(--line)}
    .ledger-day-detail.open{display:block}
    .ledger-detail-table{width:100%;font-size:13px}
    .ledger-detail-table th{font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600;padding:6px 8px;border-bottom:1px solid var(--line);text-align:left}
    .ledger-detail-table td{padding:8px;border-bottom:1px solid #f2eee9}
    .mobile-menu-btn{display:none;background:none;border:none;font-size:24px;color:var(--ink);padding:6px;margin-right:12px}
    @media(max-width:991px){.cart-panel{position:static;margin-top:12px}.content{padding:20px 20px 40px}.topbar{padding:0 20px}}
    @media(max-width:768px){
      .sidebar{transform:translateX(-100%);width:var(--sidebar-w);box-shadow:0 0 40px rgba(0,0,0,.3)}
      .sidebar.mobile-open{transform:translateX(0)}
      .sidebar.collapsed{width:var(--sidebar-w)}.sidebar.collapsed .brand-text{opacity:1;width:auto}
      .sidebar.collapsed .nav-item .label{opacity:1}.sidebar.collapsed .nav-badge{display:inline-block}
      .main-wrapper{margin-left:0!important}body.sidebar-collapsed .main-wrapper{margin-left:0}
      .mobile-menu-btn{display:inline-block}
      .ledger-day-row{grid-template-columns:1fr auto}.ledger-day-row .day-bar-wrap,.ledger-day-row .day-count{display:none}.ledger-day-row.header{display:none}
      .sidebar-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99;display:none}
      .sidebar-backdrop.open{display:block}
    }
    @media(max-width:576px){.content{padding:14px 14px 32px}.topbar{padding:0 14px;height:68px}.page-title{font-size:18px}.menu-panel,.cart-panel{padding:18px 16px}.product-image{height:110px}.section-title{font-size:21px}.stat-value{font-size:22px}}
    @media print{body *{visibility:hidden!important}#receiptModal,#receiptModal *{visibility:visible!important}#receiptModal{position:absolute;inset:0!important;display:block!important;background:#fff!important}#receiptModal .modal-dialog{max-width:340px;margin:0 auto;transform:none!important}#receiptModal .modal-content{border:0;box-shadow:none}#receiptModal .modal-header,#receiptModal .modal-footer,.no-print{display:none!important}}
  </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="logo"><i class="bi bi-cup-hot"></i></div>
    <div class="brand-text"><div class="title">Krunal <span>&</span> Cafe</div><div class="sub">Billing desk</div></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Operations</div>
    <button class="nav-item active" data-page="pos" onclick="switchPage('pos')"><i class="bi bi-shop"></i><span class="label">Point of Sale</span></button>
    <button class="nav-item" data-page="dashboard" onclick="switchPage('dashboard')"><i class="bi bi-grid-1x2"></i><span class="label">Dashboard</span></button>
    <div class="nav-section-label">Catalogue</div>
    <button class="nav-item" data-page="menu" onclick="switchPage('menu')"><i class="bi bi-cup-hot"></i><span class="label">Menu</span><span class="nav-badge" id="menuBadge">0</span></button>
    <button class="nav-item" data-page="categories" onclick="switchPage('categories')"><i class="bi bi-tags"></i><span class="label">Categories</span><span class="nav-badge" id="catBadge">0</span></button>
    <div class="nav-section-label">Records</div>
    <button class="nav-item" data-page="orders" onclick="switchPage('orders')"><i class="bi bi-receipt"></i><span class="label">Order List</span><span class="nav-badge" id="ordersBadge">0</span></button>
    <button class="nav-item" data-page="ledger" onclick="switchPage('ledger')"><i class="bi bi-journal-text"></i><span class="label">Daily Ledger</span></button>
  </nav>
  <div class="sidebar-footer"><button class="toggle-btn" onclick="toggleSidebar()"><i class="bi bi-chevron-double-left" id="toggleIcon"></i><span class="label">Collapse</span></button></div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeMobileSidebar()"></div>

<div class="main-wrapper">
  <header class="topbar">
    <div class="d-flex align-items-center">
      <button class="mobile-menu-btn" onclick="openMobileSidebar()"><i class="bi bi-list"></i></button>
      <div><div class="page-title" id="pageTitle">Point of Sale</div><div class="page-subtitle" id="pageSubtitle">Tap items to build the order</div></div>
    </div>
    <div class="d-flex align-items-center gap-3"><span class="pill-badge d-none d-sm-inline">⚡ LIVE</span><div class="text-end"><div class="small fw-semibold" id="todayDate"></div></div></div>
  </header>

  <div class="content">

    <section class="page-section active" id="page-pos">
      <div class="row g-4">
        <section class="col-lg-7">
          <div class="d-flex justify-content-between align-items-end mb-3">
            <div><div class="section-title">Menu</div><div class="muted small">Tap any item to add to the current order</div></div>
            <span class="pill" id="menuCount">0 items</span>
          </div>
          <div class="panel menu-panel">
            <div class="searchbox mb-4"><i class="bi bi-search"></i><input id="searchInput" class="form-control" placeholder="Search coffee, snacks, desserts…"></div>
            <div class="d-flex gap-2 overflow-auto pb-3 mb-2" id="categories"></div>
            <div class="row g-3" id="productGrid"></div>
          </div>
        </section>
        <aside class="col-lg-5">
          <div class="panel cart-panel">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div><div class="section-title">Current Order</div><div class="muted small">Order <span id="orderNumber"></span></div></div>
              <button class="btn btn-sm btn-soft" onclick="clearCart()"><i class="bi bi-trash3 me-1"></i>Clear</button>
            </div>
            <div class="row g-2 mb-4">
              <div class="col-7"><input id="customerName" class="form-control form-control-sm" placeholder="Customer name (optional)"></div>
              <div class="col-5"><input id="customerPhone" class="form-control form-control-sm" placeholder="Phone for WhatsApp *"></div>
            </div>
            <div id="cartItems" class="cart-items"><div class="empty"><i class="bi bi-basket"></i>Your order is empty<br><small>Add items from the menu</small></div></div>
            <div class="pt-4">
              <div class="row g-3 mb-3">
                <div class="col-6"><label class="form-label small-muted mb-1">Discount (₹)</label><input type="number" min="0" id="discountInput" class="form-control form-control-sm" value="0"></div>
                <div class="col-6"><label class="form-label small-muted mb-1">GST (%)</label><input type="number" min="0" max="100" step=".1" id="taxInput" class="form-control form-control-sm" value="5"></div>
              </div>
              <div class="summary-row"><span>Subtotal</span><strong id="subtotal">₹0.00</strong></div>
              <div class="summary-row"><span>Discount</span><strong id="discountValue">− ₹0.00</strong></div>
              <div class="summary-row"><span>GST</span><strong id="taxValue">₹0.00</strong></div>
              <div class="summary-row total"><span>Total to Pay</span><span id="grandTotal">₹0.00</span></div>
              <label class="form-label small-muted mt-3 mb-1">Payment method</label>
              <select id="paymentMethod" class="form-select mb-4"><option>Cash</option><option>UPI</option><option>Card</option></select>
              <button class="btn btn-accent w-100" id="checkoutBtn" onclick="checkout()"><i class="bi bi-receipt me-2"></i>Complete Payment</button>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <section class="page-section" id="page-dashboard">
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon" style="background:var(--accent-light);color:var(--accent)"><i class="bi bi-currency-rupee"></i></div><div class="stat-value" id="statRevenue">₹0</div><div class="stat-label">Total Revenue</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon" style="background:var(--green-light);color:var(--green)"><i class="bi bi-receipt-cutoff"></i></div><div class="stat-value" id="statOrders">0</div><div class="stat-label">Total Orders</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon" style="background:var(--blue-light);color:var(--blue)"><i class="bi bi-graph-up-arrow"></i></div><div class="stat-value" id="statAvg">₹0</div><div class="stat-label">Avg. Order Value</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon" style="background:#f5efe8;color:#8a6e4b"><i class="bi bi-people"></i></div><div class="stat-value" id="statItems">0</div><div class="stat-label">Items Sold</div></div></div>
      </div>
      <div class="row g-4">
        <div class="col-lg-6"><div class="panel p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><div class="section-title" style="font-size:20px">Top Selling Items</div><div class="muted small">By quantity sold</div></div><i class="bi bi-trophy" style="font-size:22px;color:var(--accent);opacity:.7"></i></div><div id="topItems"><div class="empty"><i class="bi bi-bar-chart"></i>No sales data yet</div></div></div></div>
        <div class="col-lg-6"><div class="panel p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><div class="section-title" style="font-size:20px">Recent Orders</div><div class="muted small">Latest 6 transactions</div></div><i class="bi bi-clock-history" style="font-size:22px;color:var(--accent);opacity:.7"></i></div><div id="recentOrdersList"><div class="empty"><i class="bi bi-receipt"></i>No orders yet</div></div></div></div>
        <div class="col-lg-6"><div class="panel p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><div class="section-title" style="font-size:20px">Payment Methods</div><div class="muted small">Revenue distribution</div></div><i class="bi bi-credit-card" style="font-size:22px;color:var(--accent);opacity:.7"></i></div><div id="paymentBreakdown"><div class="empty"><i class="bi bi-pie-chart"></i>No payment data</div></div></div></div>
        <div class="col-lg-6"><div class="panel p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><div class="section-title" style="font-size:20px">Revenue Trend</div><div class="muted small">Last 7 days</div></div><i class="bi bi-calendar-week" style="font-size:22px;color:var(--accent);opacity:.7"></i></div><div id="dailyRevenue"><div class="empty"><i class="bi bi-graph-up"></i>No revenue data</div></div></div></div>
      </div>
    </section>

    <section class="page-section" id="page-menu">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><div class="section-title">Menu Management</div><div class="muted small">Add, edit, or remove items from your menu</div></div>
        <button class="btn btn-accent" onclick="openProductForm()"><i class="bi bi-plus-lg me-1"></i>Add New Item</button>
      </div>
      <div class="panel p-4 mb-4" id="productFormContainer" style="display:none">
        <div class="d-flex justify-content-between align-items-center mb-3"><div class="section-title" style="font-size:20px" id="formTitle">Add New Item</div><button class="btn btn-sm btn-soft" onclick="closeProductForm()"><i class="bi bi-x-lg"></i></button></div>
        <div class="product-form-card">
          <form id="productForm" onsubmit="saveProduct(event)">
            <input type="hidden" id="editProductId" value="">
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label small-muted mb-1">Item Name *</label><input type="text" class="form-control" id="pName" required></div>
              <div class="col-md-3"><label class="form-label small-muted mb-1">Category *</label><select class="form-select" id="pCategory" required></select></div>
              <div class="col-md-3"><label class="form-label small-muted mb-1">Price (₹) *</label><input type="number" class="form-control" id="pPrice" required min="0" step="1"></div>
              <div class="col-md-6"><label class="form-label small-muted mb-1">Short Description</label><input type="text" class="form-control" id="pDesc"></div>
              <div class="col-md-6"><label class="form-label small-muted mb-1">Image URL</label><input type="url" class="form-control" id="pImage"></div>
              <div class="col-md-3"><label class="form-label small-muted mb-1">Emoji (fallback)</label><input type="text" class="form-control" id="pEmoji" maxlength="4"></div>
              <div class="col-md-9 d-flex align-items-end gap-2"><button type="submit" class="btn btn-accent"><i class="bi bi-check-lg me-1"></i>Save Item</button><button type="button" class="btn btn-soft" onclick="closeProductForm()">Cancel</button></div>
            </div>
          </form>
        </div>
      </div>
      <div class="panel p-4"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th style="width:60px">Image</th><th>Name</th><th>Category</th><th>Description</th><th class="text-end">Price</th><th style="width:140px" class="text-end">Actions</th></tr></thead><tbody id="productTableBody"></tbody></table></div></div>
    </section>

    <section class="page-section" id="page-categories">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><div class="section-title">Categories</div><div class="muted small">Add, rename, or remove menu categories</div></div>
        <button class="btn btn-accent" onclick="openCategoryForm()"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
      </div>
      <div class="panel p-4 mb-4" id="categoryFormContainer" style="display:none">
        <div class="d-flex justify-content-between align-items-center mb-3"><div class="section-title" style="font-size:20px" id="catFormTitle">Add Category</div><button class="btn btn-sm btn-soft" onclick="closeCategoryForm()"><i class="bi bi-x-lg"></i></button></div>
        <div class="product-form-card">
          <form id="categoryForm" onsubmit="saveCategory(event)">
            <input type="hidden" id="editCategoryId" value="">
            <div class="row g-3">
              <div class="col-md-8"><label class="form-label small-muted mb-1">Category Name *</label><input type="text" class="form-control" id="cName" required placeholder="e.g. Pizzas"></div>
              <div class="col-md-4 d-flex align-items-end gap-2"><button type="submit" class="btn btn-accent"><i class="bi bi-check-lg me-1"></i>Save</button><button type="button" class="btn btn-soft" onclick="closeCategoryForm()">Cancel</button></div>
            </div>
          </form>
        </div>
      </div>
      <div class="panel p-4">
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th style="width:60px">#</th><th>Name</th><th>Menu Items</th><th style="width:140px" class="text-end">Actions</th></tr></thead><tbody id="categoryTableBody"></tbody></table></div>
      </div>
    </section>

    <section class="page-section" id="page-orders">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><div class="section-title">Order List</div><div class="muted small">View, filter, and manage all transactions</div></div>
        <div class="d-flex gap-2 flex-wrap">
          <input type="text" class="form-control form-control-sm" id="orderSearch" placeholder="Search bill / customer / phone…" style="width:260px" oninput="renderOrdersTable()">
          <select class="form-select form-select-sm" id="orderPaymentFilter" style="width:150px" onchange="renderOrdersTable()"><option value="">All payments</option><option>Cash</option><option>UPI</option><option>Card</option></select>
          <button class="btn btn-sm btn-soft" style="background:var(--red-light);border-color:#e8c4c4;color:var(--red)" onclick="clearAllBills()"><i class="bi bi-trash3 me-1"></i>Clear All</button>
        </div>
      </div>
      <div class="panel p-4"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Bill No.</th><th>Customer</th><th>Items</th><th>Payment</th><th>Date & Time</th><th class="text-end">Total</th><th style="width:140px" class="text-end">Actions</th></tr></thead><tbody id="ordersTableBody"></tbody></table></div></div>
    </section>

    <section class="page-section" id="page-ledger">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><div class="section-title">Daily Ledger</div><div class="muted small">Click any day to expand details</div></div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
          <label class="small muted mb-0">From</label><input type="date" class="form-control form-control-sm" id="ledgerFrom" onchange="renderLedger()" style="max-width:160px">
          <label class="small muted mb-0">To</label><input type="date" class="form-control form-control-sm" id="ledgerTo" onchange="renderLedger()" style="max-width:160px">
          <button class="btn btn-sm btn-soft" onclick="resetLedgerFilter()"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</button>
        </div>
      </div>
      <div class="panel p-4"><div class="ledger-summary" id="ledgerSummary"></div><div id="ledgerDays"><div class="empty"><i class="bi bi-journal-text"></i>No transactions yet</div></div></div>
    </section>

  </div>
</div>

<div class="modal fade" id="receiptModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:20px;border:none;box-shadow:0 30px 60px -20px rgba(0,0,0,.3)">
    <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-semibold" style="font-family:'Playfair Display',serif">Payment successful</h5><button class="btn-close no-print" data-bs-dismiss="modal"></button></div>
    <div class="modal-body pt-3"><div id="receiptContent" style="font-family:'SF Mono','Menlo','Courier New',monospace;font-size:13px;line-height:1.6"></div></div>
    <div class="modal-footer border-0 pt-0 no-print gap-2">
      <button class="btn btn-soft" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-wa" onclick="sendReceiptWhatsApp()"><i class="bi bi-whatsapp"></i>WhatsApp</button>
      <button class="btn btn-accent" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print</button>
    </div>
  </div></div>
</div>

<div class="modal fade" id="billModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
    <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-semibold" style="font-family:'Playfair Display',serif">Bill Details</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="billDetailContent"></div>
    <div class="modal-footer border-0 pt-0 gap-2">
      <button class="btn btn-soft" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-wa" onclick="sendBillDetailWhatsApp()"><i class="bi bi-whatsapp"></i>WhatsApp</button>
      <button class="btn btn-accent" onclick="printBillDetail()"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
  </div></div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3"><div id="appToast" class="toast" role="alert"><div class="toast-body"><i class="bi bi-check-circle-fill text-success me-2"></i><span id="toastMessage">Added</span></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
const API = 'index.php';
let cart = [], activeCategory = 'All';
let orderNo = 'ORD-' + Date.now().toString().slice(-6);
let menu = [], bills = [], categories = [];
let currentBillDetail = null, openLedgerDays = new Set();
let lastBill = null;
const money = n => '₹' + Number(n || 0).toFixed(2);
const $ = id => document.getElementById(id);
const PAGE_META = {
  pos: { title: 'Point of Sale', subtitle: 'Tap items to build the order' },
  dashboard: { title: 'Dashboard', subtitle: 'Overview of your café performance' },
  menu: { title: 'Menu Management', subtitle: 'Add, edit, and organise menu items' },
  categories: { title: 'Categories', subtitle: 'Manage menu categories' },
  orders: { title: 'Order List', subtitle: 'All completed bills' },
  ledger: { title: 'Daily Ledger', subtitle: 'Date-wise sales summary' }
};

async function apiGet(action) { try { const r = await fetch(`${API}?action=${action}`); return await r.json(); } catch(e){ return []; } }
async function apiPost(action, data, isJson = false) {
  try {
    const opts = { method: 'POST' };
    if (isJson) { opts.headers = { 'Content-Type': 'application/json' }; opts.body = JSON.stringify(data); }
    else { const fd = new FormData(); Object.entries(data).forEach(([k,v]) => fd.append(k,v)); opts.body = fd; }
    const r = await fetch(`${API}?action=${action}`, opts);
    return await r.json();
  } catch(e){ return { error: String(e) }; }
}

async function reloadAll() {
  const [m, b, c] = await Promise.all([apiGet('get_menu'), apiGet('get_bills'), apiGet('get_categories')]);
  menu = Array.isArray(m) ? m : [];
  bills = Array.isArray(b) ? b : [];
  categories = Array.isArray(c) ? c : [];
  renderCategories(); renderProducts(); renderProductsTable();
  renderCategoryTable(); renderProductFormCategoryOptions();
  refreshAllViews();
}

function switchPage(page) {
  document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
  $('page-' + page).classList.add('active');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.page === page));
  const meta = PAGE_META[page];
  $('pageTitle').textContent = meta.title; $('pageSubtitle').textContent = meta.subtitle;
  if (window.innerWidth < 768) closeMobileSidebar();
  if (page === 'dashboard') renderDashboard();
  if (page === 'menu') renderProductsTable();
  if (page === 'categories') renderCategoryTable();
  if (page === 'orders') renderOrdersTable();
  if (page === 'ledger') renderLedger();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
function toggleSidebar() {
  const sb = $('sidebar'); const isCollapsed = sb.classList.toggle('collapsed');
  document.body.classList.toggle('sidebar-collapsed', isCollapsed);
  $('toggleIcon').className = isCollapsed ? 'bi bi-chevron-double-right' : 'bi bi-chevron-double-left';
  const lbl = sb.querySelector('.toggle-btn .label'); if (lbl) lbl.textContent = isCollapsed ? '' : 'Collapse';
  localStorage.setItem('cafeSidebarCollapsed', isCollapsed ? '1' : '0');
}
function openMobileSidebar() { $('sidebar').classList.add('mobile-open'); $('sidebarBackdrop').classList.add('open'); }
function closeMobileSidebar() { $('sidebar').classList.remove('mobile-open'); $('sidebarBackdrop').classList.remove('open'); }
if (localStorage.getItem('cafeSidebarCollapsed') === '1') {
  $('sidebar').classList.add('collapsed'); document.body.classList.add('sidebar-collapsed');
  $('toggleIcon').className = 'bi bi-chevron-double-right';
  const lbl = document.querySelector('.toggle-btn .label'); if (lbl) lbl.textContent = '';
}

function renderCategories() {
  const cats = ['All', ...categories.map(c => c.name)];
  $('categories').innerHTML = cats.map(c => `<button class="category-btn ${activeCategory === c ? 'active' : ''}" onclick="setCategory('${c.replace(/'/g, "\\'")}')">${escapeHtml(c)}</button>`).join('');
}
function setCategory(c) { activeCategory = c; renderCategories(); renderProducts(); }

function renderProducts() {
  const q = $('searchInput').value.trim().toLowerCase();
  const list = menu.filter(p => (activeCategory === 'All' || p.category === activeCategory) && (p.name.toLowerCase().includes(q) || (p.description || '').toLowerCase().includes(q)));
  $('menuCount').textContent = list.length + ' items';
  if (!list.length) { $('productGrid').innerHTML = `<div class="col-12"><div class="empty"><i class="bi bi-cup-hot"></i>No menu items found</div></div>`; return; }
  $('productGrid').innerHTML = list.map(p => `
    <div class="col-6 col-md-4"><div class="product-card" onclick="addToCart(${p.id})">
      <div class="product-image"><img src="${escapeHtml(p.image || '')}" alt="${escapeHtml(p.name)}" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"><span class="fallback-emoji">${p.emoji || '🍽️'}</span></div>
      <div class="product-name">${escapeHtml(p.name)}</div><div class="product-meta">${escapeHtml(p.description || '')}</div>
      <div class="product-price d-flex justify-content-between align-items-center">${money(p.price)}<i class="bi bi-plus-circle"></i></div>
    </div></div>`).join('');
}
function addToCart(id) {
  const p = menu.find(x => x.id == id); if (!p) return;
  const it = cart.find(x => x.id == id);
  if (it) it.qty++; else cart.push({ ...p, qty: 1 });
  renderCart(); showToast(p.name + ' added');
}
function changeQty(id, delta) {
  const it = cart.find(x => x.id == id); if (!it) return;
  it.qty += delta; if (it.qty <= 0) cart = cart.filter(x => x.id != id);
  renderCart();
}
function clearCart() { cart = []; renderCart(); }
function totals() {
  const subtotal = cart.reduce((s, p) => s + p.price * p.qty, 0);
  const discount = Math.min(subtotal, Math.max(0, Number($('discountInput').value) || 0));
  const taxable = Math.max(0, subtotal - discount);
  const tax = taxable * Math.max(0, Number($('taxInput').value) || 0) / 100;
  return { subtotal, discount, tax, total: taxable + tax };
}
function renderCart() {
  if (!cart.length) $('cartItems').innerHTML = `<div class="empty"><i class="bi bi-basket"></i>Your order is empty<br><small>Add items from the menu</small></div>`;
  else $('cartItems').innerHTML = cart.map(p => `
    <div class="cart-item"><div>
      <div class="fw-semibold small">${escapeHtml(p.name)}</div>
      <div class="muted" style="font-size:11px">${money(p.price)} each</div>
      <div class="qty-control mt-2"><button onclick="changeQty(${p.id},-1)">−</button><span class="small fw-semibold" style="min-width:22px;text-align:center">${p.qty}</span><button onclick="changeQty(${p.id},1)">+</button></div>
    </div><div class="fw-semibold small text-end">${money(p.price * p.qty)}</div></div>`).join('');
  const t = totals();
  $('subtotal').textContent = money(t.subtotal);
  $('discountValue').textContent = '− ' + money(t.discount);
  $('taxValue').textContent = money(t.tax);
  $('grandTotal').textContent = money(t.total);
  $('checkoutBtn').disabled = !cart.length;
}
async function checkout() {
  if (!cart.length) return;
  // Warn if phone looks incomplete (but allow walk-in without phone)
  const phoneRaw = $('customerPhone').value.trim();
  const phoneDigits = phoneRaw.replace(/\D/g, '');
  if (phoneRaw && phoneDigits.length < 10) {
    showToast('Phone must be at least 10 digits for WhatsApp (or leave blank).');
    return;
  }
  const t = totals();
  const bill = { billNo: 'BILL-' + Date.now().toString().slice(-7), orderNo, customer: $('customerName').value.trim() || 'Walk-in customer', phone: phoneRaw, payment: $('paymentMethod').value, items: cart.map(({ id, name, price, qty }) => ({ id, name, price, qty })), ...t };
  const res = await apiPost('create_bill', bill, true);
  if (res.error) { showToast('Error: ' + res.error); return; }
  lastBill = { ...bill, date: new Date().toISOString() };
  showReceipt(lastBill);
  cart = []; $('customerName').value = ''; $('customerPhone').value = ''; $('discountInput').value = 0;
  orderNo = 'ORD-' + Date.now().toString().slice(-6); $('orderNumber').textContent = orderNo;
  renderCart();
  bootstrap.Modal.getOrCreateInstance($('receiptModal')).show();
  await reloadAll();
}
function showReceipt(b) {
  const dt = new Date(b.date).toLocaleString('en-IN');
  $('receiptContent').innerHTML = `
    <div class="text-center"><h4 style="font-family:'Playfair Display',serif;font-weight:700;margin-bottom:2px">Krunal & Cafe</h4><div style="font-size:11px;letter-spacing:1.5px;color:#7e7a73">CAFE & KITCHEN</div><div class="small" style="margin-top:6px">Thank you for visiting!</div></div>
    <hr style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6">
    <div style="font-size:12px"><div><strong>Bill:</strong> ${escapeHtml(b.billNo)}</div><div><strong>Order:</strong> ${escapeHtml(b.orderNo)}</div><div><strong>Date:</strong> ${dt}</div><div><strong>Customer:</strong> ${escapeHtml(b.customer)}</div>${b.phone ? `<div><strong>Phone:</strong> ${escapeHtml(b.phone)}</div>` : ''}<div><strong>Payment:</strong> ${escapeHtml(b.payment)}</div></div>
    <hr style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6">
    ${b.items.map(i => `<div class="d-flex justify-content-between gap-2" style="font-size:12px"><span>${escapeHtml(i.name)} × ${i.qty}</span><span>${money(i.price * i.qty)}</span></div>`).join('')}
    <hr style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6">
    <div class="d-flex justify-content-between" style="font-size:12px"><span>Subtotal</span><span>${money(b.subtotal)}</span></div>
    <div class="d-flex justify-content-between" style="font-size:12px"><span>Discount</span><span>-${money(b.discount)}</span></div>
    <div class="d-flex justify-content-between" style="font-size:12px"><span>GST</span><span>${money(b.tax)}</span></div>
    <hr style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6">
    <div class="d-flex justify-content-between fw-bold" style="font-size:16px"><span>TOTAL</span><span>${money(b.total)}</span></div>
    <hr style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6">
    <div class="text-center small" style="font-size:11px">Please visit again ☕</div>`;
}

/* ===================== WHATSAPP — send bill as IMAGE (fixed number) ===================== */
function normalizePhone(input) {
  let digits = String(input || '').replace(/\D/g, '');
  if (!digits) return '';
  if (digits.length === 11 && digits.startsWith('0')) digits = digits.substring(1);
  if (digits.length === 10) digits = '91' + digits;
  // last-resort sanity: must be at least 11 digits (91 + 10)
  return digits.length >= 11 ? digits : '';
}

async function sendBillImageWhatsApp(bill) {
  if (!bill) return;
  const waNumber = normalizePhone(bill.phone);
  if (!waNumber) {
    showToast('Valid phone number is required (10 digits, or with +country code).');
    return;
  }
  console.log('WhatsApp number →', waNumber);

  // Render the receipt off-screen
  const wrapper = document.createElement('div');
  wrapper.style.position = 'fixed';
  wrapper.style.top = '-9999px';
  wrapper.style.left = '-9999px';
  wrapper.style.width = '360px';
  wrapper.style.background = '#ffffff';
  wrapper.style.padding = '20px';
  wrapper.style.fontFamily = "'SF Mono','Menlo','Courier New',monospace";
  wrapper.style.fontSize = '13px';
  wrapper.style.lineHeight = '1.6';
  wrapper.style.color = '#1e1b18';
  wrapper.innerHTML = buildReceiptHtml(bill);
  document.body.appendChild(wrapper);

  try {
    const canvas = await html2canvas(wrapper, { scale: 3, backgroundColor: '#ffffff', useCORS: true });
    wrapper.remove();

    // Download the image
    await new Promise(resolve => {
      canvas.toBlob(blob => {
        if (!blob) { showToast('Could not create bill image.'); resolve(); return; }
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `Bill-${bill.billNo || Date.now()}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 4000);
        resolve();
      }, 'image/png');
    });

    // Open WhatsApp to the exact number
    const waUrl = `https://wa.me/${waNumber}`;
    const win = window.open(waUrl, '_blank');
    if (!win) window.location.href = waUrl; // fallback if popup blocked

    showToast(`Bill image saved → attach in WhatsApp to +${waNumber} 📎`);
  } catch (err) {
    wrapper.remove();
    console.error(err);
    showToast('Could not render bill image.');
  }
}

function buildReceiptHtml(b) {
  const dt = new Date(b.date || new Date()).toLocaleString('en-IN');
  const itemsHtml = (b.items || []).map(i => `
    <div style="display:flex;justify-content:space-between;gap:8px;font-size:12px">
      <span>${escapeHtml(i.name)} × ${i.qty}</span>
      <span>₹${(Number(i.price) * Number(i.qty)).toFixed(2)}</span>
    </div>`).join('');
  const hr = `<div style="border-top:1px dashed #b9aea3;margin:12px 0;opacity:.6"></div>`;
  return `
    <div style="text-align:center">
      <div style="font-family:'Playfair Display',serif;font-weight:700;font-size:20px;margin-bottom:2px">Krunal &amp; Cafe</div>
      <div style="font-size:11px;letter-spacing:1.5px;color:#7e7a73">CAFE &amp; KITCHEN</div>
      <div style="font-size:12px;margin-top:6px">Thank you for visiting!</div>
    </div>
    ${hr}
    <div style="font-size:12px">
      <div><strong>Bill:</strong> ${escapeHtml(b.billNo || '')}</div>
      <div><strong>Order:</strong> ${escapeHtml(b.orderNo || '—')}</div>
      <div><strong>Date:</strong> ${dt}</div>
      <div><strong>Customer:</strong> ${escapeHtml(b.customer || 'Walk-in')}</div>
      ${b.phone ? `<div><strong>Phone:</strong> ${escapeHtml(b.phone)}</div>` : ''}
      <div><strong>Payment:</strong> ${escapeHtml(b.payment || 'Cash')}</div>
    </div>
    ${hr}
    ${itemsHtml}
    ${hr}
    <div style="display:flex;justify-content:space-between;font-size:12px"><span>Subtotal</span><span>₹${Number(b.subtotal || 0).toFixed(2)}</span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px"><span>Discount</span><span>-₹${Number(b.discount || 0).toFixed(2)}</span></div>
    <div style="display:flex;justify-content:space-between;font-size:12px"><span>GST</span><span>₹${Number(b.tax || 0).toFixed(2)}</span></div>
    ${hr}
    <div style="display:flex;justify-content:space-between;font-weight:700;font-size:16px">
      <span>TOTAL</span><span>₹${Number(b.total || 0).toFixed(2)}</span>
    </div>
    ${hr}
    <div style="text-align:center;font-size:11px">Please visit again ☕</div>
  `;
}

function sendReceiptWhatsApp() {
  if (!lastBill) { showToast('No bill to send.'); return; }
  sendBillImageWhatsApp(lastBill);
}
function sendBillDetailWhatsApp() {
  if (!currentBillDetail) return;
  sendBillImageWhatsApp(currentBillDetail);
}
function sendBillByNo(billNo) {
  const b = bills.find(x => x.billNo === billNo);
  if (!b) return;
  sendBillImageWhatsApp(b);
}

/* ===================== DASHBOARD ===================== */
function renderDashboard() {
  const totalRevenue = bills.reduce((s, b) => s + (+b.total || 0), 0);
  const totalOrders = bills.length;
  const avgOrder = totalOrders ? totalRevenue / totalOrders : 0;
  const totalItems = bills.reduce((s, b) => s + (b.items || []).reduce((si, i) => si + (+i.qty || 0), 0), 0);
  $('statRevenue').textContent = '₹' + totalRevenue.toFixed(0);
  $('statOrders').textContent = totalOrders;
  $('statAvg').textContent = '₹' + avgOrder.toFixed(0);
  $('statItems').textContent = totalItems;
  renderTopItems(); renderRecentOrdersAdmin(); renderPaymentBreakdown(); renderDailyRevenue();
}
function renderTopItems() {
  if (!bills.length) { $('topItems').innerHTML = `<div class="empty"><i class="bi bi-bar-chart"></i>No sales data yet</div>`; return; }
  const c = {}; bills.forEach(b => (b.items || []).forEach(i => { c[i.name] = (c[i.name] || 0) + (+i.qty || 0); }));
  const sorted = Object.entries(c).sort((a, b) => b[1] - a[1]).slice(0, 6);
  const max = sorted.length ? sorted[0][1] : 1;
  $('topItems').innerHTML = sorted.map(([n, q]) => `<div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span class="fw-semibold">${escapeHtml(n)}</span><span class="muted">${q} sold</span></div><div style="height:8px;background:#f0ebe5;border-radius:40px;overflow:hidden"><div style="height:100%;width:${(q/max)*100}%;background:var(--accent);border-radius:40px"></div></div></div>`).join('');
}
function renderRecentOrdersAdmin() {
  if (!bills.length) { $('recentOrdersList').innerHTML = `<div class="empty"><i class="bi bi-receipt"></i>No orders yet</div>`; return; }
  $('recentOrdersList').innerHTML = bills.slice(0, 6).map(b => `<div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #f2eee9"><div><div class="small fw-semibold">${escapeHtml(b.billNo)}</div><div class="small-muted">${escapeHtml(b.customer || 'Walk-in')} · ${new Date(b.date).toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit'})}</div></div><div class="text-end"><div class="fw-semibold small">${money(b.total)}</div><span class="pill pill-green" style="font-size:10px;padding:3px 8px">${escapeHtml(b.payment)}</span></div></div>`).join('');
}
function renderPaymentBreakdown() {
  if (!bills.length) { $('paymentBreakdown').innerHTML = `<div class="empty"><i class="bi bi-pie-chart"></i>No payment data</div>`; return; }
  const m = {}; bills.forEach(b => { const k = b.payment || 'Other'; m[k] = (m[k] || 0) + (+b.total || 0); });
  const total = Object.values(m).reduce((s, v) => s + v, 0) || 1;
  const colors = { Cash: 'var(--green)', UPI: 'var(--blue)', Card: 'var(--accent)' };
  $('paymentBreakdown').innerHTML = Object.entries(m).sort((a, b) => b[1] - a[1]).map(([k, v]) => { const pct = ((v / total) * 100).toFixed(0); return `<div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span class="fw-semibold">${escapeHtml(k)}</span><span class="muted">${money(v)} · ${pct}%</span></div><div style="height:8px;background:#f0ebe5;border-radius:40px;overflow:hidden"><div style="height:100%;width:${pct}%;background:${colors[k] || '#8a6e4b'};border-radius:40px"></div></div></div>`; }).join('');
}
function renderDailyRevenue() {
  if (!bills.length) { $('dailyRevenue').innerHTML = `<div class="empty"><i class="bi bi-graph-up"></i>No revenue data</div>`; return; }
  const days = [];
  for (let i = 6; i >= 0; i--) { const d = new Date(); d.setDate(d.getDate() - i); days.push({ key: d.toDateString(), label: d.toLocaleDateString('en-IN', { weekday: 'short' }), revenue: 0 }); }
  bills.forEach(b => { const key = new Date(b.date).toDateString(); const day = days.find(x => x.key === key); if (day) day.revenue += +b.total || 0; });
  const max = Math.max(...days.map(d => d.revenue), 1);
  $('dailyRevenue').innerHTML = `<div class="d-flex align-items-end gap-2" style="height:140px">${days.map(d => { const h = Math.max(4, (d.revenue / max) * 120); return `<div class="flex-fill d-flex flex-column align-items-center justify-content-end" style="height:100%"><div class="small-muted" style="font-size:10px;margin-bottom:4px">${d.revenue > 0 ? '₹' + d.revenue.toFixed(0) : ''}</div><div style="width:100%;max-width:36px;height:${h}px;background:var(--accent);border-radius:8px 8px 4px 4px;opacity:${d.revenue>0?1:0.15}"></div><div class="small-muted mt-2" style="font-size:10px">${d.label}</div></div>`; }).join('')}</div>`;
}

/* ===================== MENU ===================== */
function renderProductsTable() {
  $('menuBadge').textContent = menu.length;
  if (!menu.length) { $('productTableBody').innerHTML = `<tr><td colspan="6" class="text-center muted py-4">No menu items yet</td></tr>`; return; }
  $('productTableBody').innerHTML = menu.map(p => `<tr>
    <td><img src="${escapeHtml(p.image || '')}" class="thumb" onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\\'thumb\\' style=\\'display:flex;align-items:center;justify-content:center;font-size:20px\\'>${p.emoji||'🍽️'}</div>';"></td>
    <td class="fw-semibold">${escapeHtml(p.name)}</td>
    <td><span class="pill">${escapeHtml(p.category)}</span></td>
    <td class="small muted">${escapeHtml(p.description || '—')}</td>
    <td class="text-end fw-semibold">${money(p.price)}</td>
    <td class="text-end">
      <button class="btn btn-sm btn-soft me-1" onclick="editProduct(${p.id})"><i class="bi bi-pencil"></i></button>
      <button class="btn btn-sm btn-soft" style="background:var(--red-light);border-color:#e8c4c4;color:var(--red)" onclick="deleteProduct(${p.id})"><i class="bi bi-trash3"></i></button>
    </td></tr>`).join('');
}
function renderProductFormCategoryOptions() {
  const sel = $('pCategory');
  const current = sel.value;
  sel.innerHTML = '<option value="">Select category</option>' + categories.map(c => `<option value="${escapeHtml(c.name)}">${escapeHtml(c.name)}</option>`).join('');
  if (current) sel.value = current;
}
function openProductForm(editId) {
  $('productFormContainer').style.display = 'block';
  $('productForm').reset(); $('editProductId').value = '';
  renderProductFormCategoryOptions();
  if (editId) {
    const p = menu.find(x => x.id == editId);
    if (p) { $('formTitle').textContent = 'Edit Item'; $('editProductId').value = p.id; $('pName').value = p.name; $('pCategory').value = p.category; $('pPrice').value = p.price; $('pDesc').value = p.description || ''; $('pImage').value = p.image || ''; $('pEmoji').value = p.emoji || ''; }
  } else $('formTitle').textContent = 'Add New Item';
  $('productFormContainer').scrollIntoView({ behavior: 'smooth', block: 'center' }); $('pName').focus();
}
function closeProductForm() { $('productFormContainer').style.display = 'none'; $('productForm').reset(); }
async function saveProduct(e) {
  e.preventDefault();
  const editId = Number($('editProductId').value);
  const payload = { name: $('pName').value.trim(), category: $('pCategory').value, price: Number($('pPrice').value), description: $('pDesc').value.trim(), image: $('pImage').value.trim(), emoji: $('pEmoji').value.trim() || '🍽️' };
  if (!payload.name || !payload.category || isNaN(payload.price) || payload.price < 0) { showToast('Please fill all required fields correctly.'); return; }
  let res;
  if (editId) { payload.id = editId; res = await apiPost('update_menu', payload); }
  else res = await apiPost('add_menu', payload);
  if (res.error) { showToast('Error: ' + res.error); return; }
  showToast(editId ? 'Item updated.' : 'Item added.');
  closeProductForm(); await reloadAll();
}
function editProduct(id) { openProductForm(id); }
async function deleteProduct(id) {
  const p = menu.find(x => x.id == id); if (!p) return;
  if (!confirm(`Delete "${p.name}" from the menu?`)) return;
  const res = await apiPost('delete_menu', { id });
  if (res.error) { showToast('Error: ' + res.error); return; }
  showToast('Item deleted.'); await reloadAll();
}

/* ===================== CATEGORIES ===================== */
function renderCategoryTable() {
  $('catBadge').textContent = categories.length;
  if (!categories.length) { $('categoryTableBody').innerHTML = `<tr><td colspan="4" class="text-center muted py-4">No categories yet</td></tr>`; return; }
  $('categoryTableBody').innerHTML = categories.map((c, i) => {
    const count = menu.filter(m => m.category === c.name).length;
    return `<tr>
      <td>${i + 1}</td>
      <td class="fw-semibold">${escapeHtml(c.name)}</td>
      <td><span class="pill">${count} item${count !== 1 ? 's' : ''}</span></td>
      <td class="text-end">
        <button class="btn btn-sm btn-soft me-1" onclick="editCategory(${c.id})"><i class="bi bi-pencil"></i></button>
        <button class="btn btn-sm btn-soft" style="background:var(--red-light);border-color:#e8c4c4;color:var(--red)" onclick="deleteCategory(${c.id})"><i class="bi bi-trash3"></i></button>
      </td></tr>`;
  }).join('');
}
function openCategoryForm(editId) {
  $('categoryFormContainer').style.display = 'block';
  $('categoryForm').reset(); $('editCategoryId').value = '';
  if (editId) {
    const c = categories.find(x => x.id == editId);
    if (c) { $('catFormTitle').textContent = 'Edit Category'; $('editCategoryId').value = c.id; $('cName').value = c.name; }
  } else $('catFormTitle').textContent = 'Add Category';
  $('categoryFormContainer').scrollIntoView({ behavior: 'smooth', block: 'center' }); $('cName').focus();
}
function closeCategoryForm() { $('categoryFormContainer').style.display = 'none'; $('categoryForm').reset(); }
async function saveCategory(e) {
  e.preventDefault();
  const editId = Number($('editCategoryId').value);
  const name = $('cName').value.trim();
  if (!name) { showToast('Category name required.'); return; }
  let res;
  if (editId) res = await apiPost('update_category', { id: editId, name });
  else res = await apiPost('add_category', { name });
  if (res.error) { showToast('Error: ' + res.error); return; }
  showToast(editId ? 'Category updated.' : 'Category added.');
  closeCategoryForm(); await reloadAll();
}
function editCategory(id) { openCategoryForm(id); }
async function deleteCategory(id) {
  const c = categories.find(x => x.id == id); if (!c) return;
  if (!confirm(`Delete category "${c.name}"?`)) return;
  const res = await apiPost('delete_category', { id });
  if (res.error) { showToast(res.error); return; }
  showToast('Category deleted.'); await reloadAll();
}

/* ===================== ORDERS ===================== */
function renderOrdersTable() {
  $('ordersBadge').textContent = bills.length;
  const q = ($('orderSearch')?.value || '').trim().toLowerCase();
  const payFilter = $('orderPaymentFilter')?.value || '';
  let filtered = bills;
  if (payFilter) filtered = filtered.filter(b => (b.payment || '') === payFilter);
  if (q) filtered = filtered.filter(b => (b.billNo || '').toLowerCase().includes(q) || (b.customer || '').toLowerCase().includes(q) || (b.orderNo || '').toLowerCase().includes(q) || (b.phone || '').toLowerCase().includes(q));
  if (!filtered.length) { $('ordersTableBody').innerHTML = `<tr><td colspan="7" class="text-center muted py-4">No orders found</td></tr>`; return; }
  $('ordersTableBody').innerHTML = filtered.map(b => {
    const ic = (b.items || []).reduce((s, i) => s + (+i.qty || 0), 0);
    const hasValid = !!normalizePhone(b.phone);
    return `<tr>
      <td class="fw-semibold small">${escapeHtml(b.billNo)}</td>
      <td><div>${escapeHtml(b.customer || 'Walk-in')}</div>${b.phone ? `<div class="small-muted">${escapeHtml(b.phone)}</div>` : ''}</td>
      <td><span class="pill">${ic} item${ic !== 1 ? 's' : ''}</span></td>
      <td><span class="pill pill-green">${escapeHtml(b.payment)}</span></td>
      <td class="small muted">${new Date(b.date).toLocaleString('en-IN')}</td>
      <td class="text-end fw-semibold">${money(b.total)}</td>
      <td class="text-end">
        <button class="btn btn-sm btn-soft me-1" onclick="viewBill('${b.billNo}')" title="View"><i class="bi bi-eye"></i></button>
        <button class="btn btn-sm btn-wa-soft me-1" onclick="sendBillByNo('${b.billNo}')" title="Send image on WhatsApp" ${hasValid ? '' : 'disabled style="opacity:.5;cursor:not-allowed"'}><i class="bi bi-whatsapp"></i></button>
        <button class="btn btn-sm btn-soft" style="background:var(--red-light);border-color:#e8c4c4;color:var(--red)" onclick="deleteBill('${b.billNo}')" title="Delete"><i class="bi bi-trash3"></i></button>
      </td>
    </tr>`;
  }).join('');
}
function viewBill(billNo) {
  const b = bills.find(x => x.billNo === billNo); if (!b) return;
  currentBillDetail = b;
  const items = (b.items || []).map(i => `<tr><td>${escapeHtml(i.name)}</td><td class="text-center">${i.qty}</td><td class="text-end">${money(i.price)}</td><td class="text-end fw-semibold">${money(i.price * i.qty)}</td></tr>`).join('');
  $('billDetailContent').innerHTML = `<div class="row g-3 mb-3"><div class="col-sm-6"><div class="small-muted">Bill No.</div><div class="fw-semibold">${escapeHtml(b.billNo)}</div></div><div class="col-sm-6"><div class="small-muted">Order No.</div><div class="fw-semibold">${escapeHtml(b.orderNo || '—')}</div></div><div class="col-sm-6"><div class="small-muted">Customer</div><div class="fw-semibold">${escapeHtml(b.customer || 'Walk-in')}</div></div><div class="col-sm-6"><div class="small-muted">Phone</div><div class="fw-semibold">${escapeHtml(b.phone || '—')}</div></div><div class="col-sm-6"><div class="small-muted">Payment</div><div class="fw-semibold">${escapeHtml(b.payment)}</div></div><div class="col-sm-6"><div class="small-muted">Date & Time</div><div class="fw-semibold">${new Date(b.date).toLocaleString('en-IN')}</div></div></div><div class="table-responsive mb-3"><table class="table table-sm align-middle"><thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Amount</th></tr></thead><tbody>${items}</tbody></table></div><div class="d-flex flex-column align-items-end gap-1"><div class="d-flex justify-content-between" style="width:220px"><span class="muted small">Subtotal</span><span class="fw-semibold">${money(b.subtotal)}</span></div><div class="d-flex justify-content-between" style="width:220px"><span class="muted small">Discount</span><span class="fw-semibold">− ${money(b.discount)}</span></div><div class="d-flex justify-content-between" style="width:220px"><span class="muted small">GST</span><span class="fw-semibold">${money(b.tax)}</span></div><div class="d-flex justify-content-between pt-2" style="width:220px;border-top:1px dashed var(--line)"><span class="fw-bold">Total</span><span class="fw-bold" style="color:var(--accent)">${money(b.total)}</span></div></div>`;
  bootstrap.Modal.getOrCreateInstance($('billModal')).show();
}
function printBillDetail() {
  if (!currentBillDetail) return;
  const b = currentBillDetail;
  const w = window.open('', '_blank', 'width=400,height=600');
  const itemsHtml = (b.items || []).map(i => `<tr><td>${escapeHtml(i.name)} × ${i.qty}</td><td style="text-align:right">${money(i.price * i.qty)}</td></tr>`).join('');
  w.document.write(`<html><head><title>Bill</title><style>body{font-family:monospace;font-size:13px;padding:20px}h2{text-align:center;margin-bottom:4px}hr{border-top:1px dashed #999}table{width:100%;border-collapse:collapse}td{padding:4px 0}.total{font-weight:bold;font-size:15px}</style></head><body><h2>Krunal & Cafe</h2><div style="text-align:center;font-size:11px;letter-spacing:1px">CAFE & KITCHEN</div><hr><div>Bill: ${escapeHtml(b.billNo)}</div><div>Order: ${escapeHtml(b.orderNo || '—')}</div><div>Date: ${new Date(b.date).toLocaleString('en-IN')}</div><div>Customer: ${escapeHtml(b.customer || 'Walk-in')}</div><div>Payment: ${escapeHtml(b.payment)}</div><hr><table>${itemsHtml}</table><hr><table><tr><td>Subtotal</td><td style="text-align:right">${money(b.subtotal)}</td></tr><tr><td>Discount</td><td style="text-align:right">-${money(b.discount)}</td></tr><tr><td>GST</td><td style="text-align:right">${money(b.tax)}</td></tr><tr class="total"><td>TOTAL</td><td style="text-align:right">${money(b.total)}</td></tr></table><hr><div style="text-align:center;font-size:11px">Please visit again ☕</div><script>window.onload=function(){window.print()}<\/script></body></html>`);
  w.document.close();
}
async function deleteBill(billNo) {
  if (!confirm(`Delete bill "${billNo}"?`)) return;
  const res = await apiPost('delete_bill', { bill_no: billNo });
  if (res.error) { showToast('Error: ' + res.error); return; }
  showToast('Bill deleted.'); await reloadAll();
}
async function clearAllBills() {
  if (!bills.length) return;
  if (!confirm('Delete ALL bills? Cannot be undone.')) return;
  const res = await apiPost('clear_bills', {});
  if (res.error) { showToast('Error: ' + res.error); return; }
  showToast('All bills cleared.'); await reloadAll();
}

/* ===================== LEDGER ===================== */
function resetLedgerFilter() { $('ledgerFrom').value = ''; $('ledgerTo').value = ''; renderLedger(); }
function renderLedger() {
  const fromVal = $('ledgerFrom').value, toVal = $('ledgerTo').value;
  let filtered = bills;
  if (fromVal) { const from = new Date(fromVal + 'T00:00:00'); filtered = filtered.filter(b => new Date(b.date) >= from); }
  if (toVal) { const to = new Date(toVal + 'T23:59:59'); filtered = filtered.filter(b => new Date(b.date) <= to); }
  const groups = {};
  filtered.forEach(b => { const d = new Date(b.date); const key = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); if (!groups[key]) groups[key] = { date: key, dateObj: d, bills: [], revenue: 0, items: 0 }; groups[key].bills.push(b); groups[key].revenue += +b.total || 0; groups[key].items += (b.items || []).reduce((s, i) => s + (+i.qty || 0), 0); });
  const days = Object.values(groups).sort((a, b) => b.date.localeCompare(a.date));
  const totalRevenue = filtered.reduce((s, b) => s + (+b.total || 0), 0);
  const totalOrders = filtered.length;
  const totalItems = filtered.reduce((s, b) => s + (b.items || []).reduce((si, i) => si + (+i.qty || 0), 0), 0);
  const avgOrder = totalOrders ? totalRevenue / totalOrders : 0;
  const avgDay = days.length ? totalRevenue / days.length : 0;
  $('ledgerSummary').innerHTML = `<div class="ledger-summary-card"><div class="label">Total Revenue</div><div class="value" style="color:var(--accent)">${money(totalRevenue)}</div></div><div class="ledger-summary-card"><div class="label">Total Orders</div><div class="value">${totalOrders}</div></div><div class="ledger-summary-card"><div class="label">Total Items Sold</div><div class="value">${totalItems}</div></div><div class="ledger-summary-card"><div class="label">Avg. Order Value</div><div class="value">${money(avgOrder)}</div></div><div class="ledger-summary-card"><div class="label">Avg. Daily Revenue</div><div class="value">${money(avgDay)}</div></div>`;
  if (!days.length) { $('ledgerDays').innerHTML = `<div class="empty"><i class="bi bi-journal-text"></i>No transactions in this range</div>`; return; }
  const maxRevenue = Math.max(...days.map(d => d.revenue), 1);
  $('ledgerDays').innerHTML = `<div class="ledger-day-row header"><div>Date</div><div>Revenue bar</div><div style="text-align:right">Revenue</div><div style="text-align:right">Orders</div><div style="text-align:right">Details</div></div>` + days.map(d => { const barPct = (d.revenue / maxRevenue) * 100; const isOpen = openLedgerDays.has(d.date); const dateLabel = d.dateObj.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', weekday: 'short' }); return `<div class="ledger-day-row" onclick="toggleLedgerDay('${d.date}')"><div class="day-date">${dateLabel}</div><div class="day-bar-wrap"><div class="day-bar" style="width:${barPct}%"></div></div><div class="day-amount">${money(d.revenue)}</div><div class="day-count">${d.bills.length} order${d.bills.length !== 1 ? 's' : ''}</div><div class="day-toggle"><i class="bi ${isOpen ? 'bi-chevron-up' : 'bi-chevron-down'}"></i></div></div><div class="ledger-day-detail ${isOpen ? 'open' : ''}"><table class="ledger-detail-table"><thead><tr><th>Bill No.</th><th>Customer</th><th>Payment</th><th>Time</th><th style="text-align:right">Items</th><th style="text-align:right">Amount</th></tr></thead><tbody>${d.bills.map(b => { const time = new Date(b.date).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); const ic = (b.items || []).reduce((s, i) => s + (+i.qty || 0), 0); return `<tr><td class="fw-semibold" style="font-size:12px">${escapeHtml(b.billNo)}</td><td>${escapeHtml(b.customer || 'Walk-in')}</td><td><span class="pill" style="font-size:10px;padding:3px 8px">${escapeHtml(b.payment)}</span></td><td style="font-size:12px;color:var(--muted)">${time}</td><td style="text-align:right;font-size:12px">${ic}</td><td style="text-align:right;font-weight:600">${money(b.total)}</td></tr>`; }).join('')}</tbody></table><div class="d-flex justify-content-end mt-2 pt-2" style="border-top:1px dashed var(--line)"><div class="small"><span class="muted">Day total: </span><strong style="color:var(--accent)">${money(d.revenue)}</strong><span class="muted ms-3">Items: </span><strong>${d.items}</strong></div></div></div>`; }).join('');
}
function toggleLedgerDay(dateKey) { if (openLedgerDays.has(dateKey)) openLedgerDays.delete(dateKey); else openLedgerDays.add(dateKey); renderLedger(); }

function escapeHtml(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
function showToast(msg) { $('toastMessage').textContent = msg; bootstrap.Toast.getOrCreateInstance($('appToast'), { delay: 2800 }).show(); }
function refreshAllViews() { renderDashboard(); renderOrdersTable(); renderLedger(); }

$('todayDate').textContent = new Date().toLocaleDateString('en-IN', {day:'2-digit',month:'short',year:'numeric'});
$('orderNumber').textContent = orderNo;
$('searchInput').addEventListener('input', renderProducts);
$('discountInput').addEventListener('input', renderCart);
$('taxInput').addEventListener('input', renderCart);

(async function init() { await reloadAll(); switchPage('pos'); })();
</script>
</body>
</html>