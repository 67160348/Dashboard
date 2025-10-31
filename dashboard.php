<?php
session_start();
if (!isset($_SESSION['user_name'])) {
  header("Location: login.php");
  exit;
}

$DB_HOST = 'localhost';
$DB_USER = 's67160348';
$DB_PASS = 'WzUUtTfg';
$DB_NAME = 's67160348';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
  die('Database connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

function fetch_all($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) return [];
  $rows = [];
  while ($row = $res->fetch_assoc()) $rows[] = $row;
  $res->free();
  return $rows;
}

$monthly      = fetch_all($mysqli, "SELECT ym, net_sales FROM v_monthly_sales ORDER BY ym");
$category     = fetch_all($mysqli, "SELECT category, net_sales FROM v_sales_by_category");
$region       = fetch_all($mysqli, "SELECT region, net_sales FROM v_sales_by_region");
$topProducts  = fetch_all($mysqli, "SELECT product_name, qty_sold, net_sales FROM v_top_products");
$payment      = fetch_all($mysqli, "SELECT payment_method, net_sales FROM v_payment_share");
$hourly       = fetch_all($mysqli, "SELECT hour_of_day, net_sales FROM v_hourly_sales ORDER BY hour_of_day");
$newReturning = fetch_all($mysqli, "SELECT date_key, new_customer_sales, returning_sales FROM v_new_vs_returning ORDER BY date_key");

function nf($n) { return number_format((float)$n, 2); }
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>Retail DW Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* --- ธีมชมพูอ่อน + พื้นหลังรูปเชอร์รี่ --- */
    body { 
      background: url('https://images.unsplash.com/photo-1560807707-8cc77767d783?auto=format&fit=crop&w=1470&q=80') no-repeat center center fixed; 
      background-size: cover;
      color: #5a3e3e; 
      font-family: 'Segoe UI', sans-serif; 
    }
    .card { 
      background: rgba(255, 255, 255, 0.6); 
      border: none; 
      border-radius: 1rem; 
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      backdrop-filter: blur(5px);
    }
    .grid { display:grid; gap:1rem; grid-template-columns:repeat(12,1fr); }
    .col-4{grid-column:span 4}.col-6{grid-column:span 6}.col-8{grid-column:span 8}.col-12{grid-column:span 12}
    @media(max-width:991px){.col-6,.col-4,.col-8{grid-column:span 12}}
    canvas { max-height: 360px; }

    /* Navbar */
    .navbar {
      background: rgba(255, 255, 255, 0.3);
      border-radius: 1rem;
      backdrop-filter: blur(5px);
      margin-bottom: 2rem;
    }
    .navbar-brand { font-weight:bold; font-size:1.4rem; color:#d63384; }
    .navbar .btn-outline-secondary {
      color: #d63384;
      border-color: #d63384;
    }
    .navbar .btn-outline-secondary:hover {
      background-color: rgba(214,51,132,0.2);
    }

    h2 { margin-bottom: 1.5rem; color: #c2185b; }
    h5 { margin-bottom: 1rem; color: #d63384; }
  </style>
</head>
<body class="p-4">

<!-- Navbar -->
<nav class="navbar">
  <div class="container">
    <span class="navbar-brand">Retail Dashboard</span>
    <div class="d-flex align-items-center gap-3">
      <span>สวัสดี, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container-fluid">
  <h2>Dashboard รายงานยอดขาย</h2>
  <div class="grid">
    <div class="card p-3 col-8"><h5>ยอดขายรายเดือน</h5><canvas id="chartMonthly"></canvas></div>
    <div class="card p-3 col-4"><h5>ยอดขายตามหมวดสินค้า</h5><canvas id="chartCategory"></canvas></div>
    <div class="card p-3 col-6"><h5>Top 10 สินค้าขายดี</h5><canvas id="chartTopProducts"></canvas></div>
    <div class="card p-3 col-6"><h5>ยอดขายตามภูมิภาค</h5><canvas id="chartRegion"></canvas></div>
    <div class="card p-3 col-6"><h5>ช่องทางการชำระเงิน</h5><canvas id="chartPayment"></canvas></div>
    <div class="card p-3 col-6"><h5>ยอดขายตามช่วงเวลา (ชั่วโมง)</h5><canvas id="chartHourly"></canvas></div>
    <div class="card p-3 col-12"><h5>ลูกค้าใหม่ vs ลูกค้าเดิม</h5><canvas id="chartNewReturning"></canvas></div>
  </div>
</div>

<script>
const monthly = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const category = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
const region = <?= json_encode($region, JSON_UNESCAPED_UNICODE) ?>;
const topProducts = <?= json_encode($topProducts, JSON_UNESCAPED_UNICODE) ?>;
const payment = <?= json_encode($payment, JSON_UNESCAPED_UNICODE) ?>;
const hourly = <?= json_encode($hourly, JSON_UNESCAPED_UNICODE) ?>;
const newReturning = <?= json_encode($newReturning, JSON_UNESCAPED_UNICODE) ?>;

const toXY = (arr, x, y) => ({ labels: arr.map(o => o[x]), values: arr.map(o => +o[y]) });

// ยอดขายรายเดือน
(()=>{ const {labels, values}=toXY(monthly,'ym','net_sales');
  new Chart(chartMonthly,{ type:'line', data:{labels,datasets:[{label:'ยอดขาย (บาท)',data:values,borderColor:'#d63384',fill:true,backgroundColor:'rgba(214,51,132,0.2)',tension:0.3}]},
  options:{plugins:{legend:{labels:{color:'#5a3e3e'}}},scales:{x:{ticks:{color:'#5a3e3e'}},y:{ticks:{color:'#5a3e3e'}}}} });})();

// หมวดสินค้า
(()=>{ const {labels,values}=toXY(category,'category','net_sales');
  new Chart(chartCategory,{ type:'doughnut', data:{labels,datasets:[{data:values,backgroundColor:['#f8bbd0','#f48fb1','#ec407a','#f06292','#e91e63']}]},
  options:{plugins:{legend:{position:'bottom',labels:{color:'#5a3e3e'}}}} });})();

// Top Products
(()=>{ const labels=topProducts.map(o=>o.product_name); const qty=topProducts.map(o=>+o.qty_sold);
  new Chart(chartTopProducts,{ type:'bar', data:{labels,datasets:[{label:'จำนวนขาย',data:qty,backgroundColor:'#f48fb1'}]},
  options:{indexAxis:'y',plugins:{legend:{labels:{color:'#5a3e3e'}}},scales:{x:{ticks:{color:'#5a3e3e'}},y:{ticks:{color:'#5a3e3e'}}}} });})();

// ภูมิภาค
(()=>{ const {labels,values}=toXY(region,'region','net_sales');
  new Chart(chartRegion,{ type:'bar', data:{labels,datasets:[{label:'ยอดขาย (บาท)',data:values,backgroundColor:'#ec407a'}]},
  options:{plugins:{legend:{labels:{color:'#5a3e3e'}}},scales:{x:{ticks:{color:'#5a3e3e'}},y:{ticks:{color:'#5a3e3e'}}}} });})();

// ช่องทางชำระเงิน
(()=>{ const {labels,values}=toXY(payment,'payment_method','net_sales');
  new Chart(chartPayment,{ type:'pie', data:{labels,datasets:[{data:values,backgroundColor:['#f48fb1','#ec407a','#f06292','#e91e63']}]},
  options:{plugins:{legend:{position:'bottom',labels:{color:'#5a3e3e'}}}} });})();

// ยอดขายรายชั่วโมง
(()=>{ const {labels,values}=toXY(hourly,'hour_of_day','net_sales');
  new Chart(chartHourly,{ type:'bar', data:{labels,datasets:[{label:'ยอดขาย (บาท)',data:values,backgroundColor:'#f8bbd0'}]},
  options:{plugins:{legend:{labels:{color:'#5a3e3e'}}},scales:{x:{ticks:{color:'#5a3e3e'}},y:{ticks:{color:'#5a3e3e'}}}} });})();

// ลูกค้าใหม่ vs เดิม
(()=>{ const labels=newReturning.map(o=>o.date_key);
  const newC=newReturning.map(o=>+o.new_customer_sales);
  const retC=newReturning.map(o=>+o.returning_sales);
  new Chart(chartNewReturning,{ type:'line', data:{labels,datasets:[
    {label:'ลูกค้าใหม่ (บาท)',data:newC,borderColor:'#f06292',fill:false,tension:0.3},
    {label:'ลูกค้าเดิม (บาท)',data:retC,borderColor:'#d63384',fill:false,tension:0.3}
  ]}, options:{plugins:{legend:{labels:{color:'#5a3e3e'}}},scales:{x:{ticks:{color:'#5a3e3e'}},y:{ticks:{color:'#5a3e3e'}}}} });})();
</script>
</body>
</html>
