<?php
include 'connection.php'; 
require_once 'C:\Users\Felicia Leoni\vendor\autoload.php';

use MongoDB\Client;

$client = new Client();
$project = $client->pdds->project; 

session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$query = "SELECT row, order_date, state FROM data LIMIT 1000"; 
$stmt = $conn->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$profitData = [];
$orderData = []; // For counting orders per state

foreach ($results as $result) {
    $row = (double)$result['row']; 
    error_log("Processing row: " . $row); 

    $mongoResult = $project->findOne(['Row' => $row]);

    if ($mongoResult) {
        error_log("MongoDB result for row $row: " . json_encode($mongoResult)); 
        $profit = isset($mongoResult->Profit) ? (double)$mongoResult->Profit : 0;
    } else {
        error_log("No MongoDB result found for row: " . $row); 
        $profit = 0;
    }

    $profitData[] = [
        'row' => htmlspecialchars($result['row']), 
        'order_date' => htmlspecialchars($result['order_date']),
        'state' => htmlspecialchars($result['state']),
        'profit' => $profit
    ];

    // Counting orders per state
    $state = htmlspecialchars($result['state']);
    if (!isset($orderData[$state])) {
        $orderData[$state] = 0;
    }
    $orderData[$state]++;
}

// Group by state and sum profits
$stateProfits = [];
foreach ($profitData as $data) {
    $state = $data['state'];
    if (!isset($stateProfits[$state])) {
        $stateProfits[$state] = 0;
    }
    $stateProfits[$state] += $data['profit'];
}

// Sort by total profit in descending order
arsort($stateProfits);

// Get top 5 states by profit
$top5States = array_slice($stateProfits, 0, 5, true);

// Sort orders by frequency in descending order
arsort($orderData);

// Get top 5 states by order frequency
$top5OrderStates = array_slice($orderData, 0, 5, true);

// Convert data to JSON for JavaScript usage
$stateProfitsJson = json_encode($stateProfits);
$orderDataJson = json_encode($orderData);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto&display=swap">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <title>Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap');

        * {
            font-family: "Montserrat";
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f7f7f7;
            min-height: 100vh; 
            display: flex;
            flex-direction: column; 
        }

        .navbar {
            background-color: #EEEEEE;
            display: flex;
            padding: 20px 20px;
            color: #373A40;
            align-items: center;
            justify-content: space-between;
            font-family: 'Roboto', sans-serif;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .navbar .profile {
            position: relative;
            display: flex;
            align-items: center;
        }

        .navbar svg {
            width: 3%;
            margin-left: 1530px;
        }

        .navbar .profile .dropdown-content {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background-color: white;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            z-index: 1;
            min-width: 150px;
        }

        .navbar .profile .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .navbar .profile:hover .dropdown-content {
            display: block;
        }

        .sidebar {
            width: 200px;
            background-color: #686D76;
            padding: 20px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            overflow: auto;
        }

        .sidebar h1 {
            color: white;
        }

        .sidebar a {
            display: block;
            color: white;
            padding: 8px;
            text-decoration: none;
        }

        .sidebar a:hover {
            background-color: #ddd;
            color: black;
            border-radius: 5px;
        }

        .sidebar a.active {
            background-color: #DC5F00;
            border-radius: 5px;
            color: white;
        }

        .sidebar .additional-items {
            display: none; 
            padding-left: 20px;
        }

        .content {
            margin-left: 250px;
            margin-top: 5px;
            padding: 20px;
            padding-top: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            flex: 1; 
        }

        .svgh2 {
            display: flex;
            align-items: center;
            margin-top: 0;
            font-size: 20px;
        }

        .svgh2 svg {
            width: 1.5em;
            height: 1.5em;
            margin-right: 10px;
            margin-left: 5px;
        }


        .info-box {
            display: flex;
            flex-wrap: wrap;
        }

        .info-body {
            padding: 15px;
            color: #444e57;
            font-size: 18px;
        }

        .footer {
            background-color: #373A40;
            color: #ffffff;
            padding: 20px;
            text-align: center;
            margin-top: auto;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer p {
            margin: 0;
            margin-left: 250px;
        }

        .footer-links {
            list-style-type: none;
            padding: 0;
            margin: 0;
            display: flex;
            gap: 20px;
        }

        .footer-links li {
            display: inline;
        }

        .footer-links li a {
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
        }

        .footer-links li a:hover {
            text-decoration: underline;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
       
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        .table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .table tr:hover {
            background-color: #f1f1f1;
        }

        .table-wrapper, .chart-wrapper {
            width: 48%;
            margin: 1%;
        }

        .table-wrapper {
            width: 100%;
            max-height: 400px;
            overflow-y: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        table, th, td {
            border: 1px solid black;
        }

        th, td {
            padding: 15px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .chart-wrapper {
            width: 100%;
            overflow-x: auto; /* Menambahkan scroll ke samping */
            padding-bottom: 20px; /* Memberikan sedikit ruang di bawah untuk menghindari pemotongan */
        }

        .chart-container {
            min-width: 1000px; /* Lebar minimum agar chart lebih besar */
            height: 600px; /* Tinggi chart */
            position: relative;
        }

        canvas {
            width: 100% !important;
            height: 100% !important;
        }

    </style>
</head>
<body>
    <div class="navbar">
        <div class="profile">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                <path d="M96 128a128 128 0 1 0 256 0A128 128 0 1 0 96 128zm94.5 200.2l18.6 31L175.8 483.1l-36-146.9c-2-8.1-9.8-13.4-17.9-11.3C51.9 342.4 0 405.8 0 481.3c0 17 13.8 30.7 30.7 30.7H162.5c0 0 0 0 .1 0H168 280h5.5c0 0 0 0 .1 0H417.3c17 0 30.7-13.8 30.7-30.7c0-75.5-51.9-138.9-121.9-156.4c-8.1-2-15.9 3.3-17.9 11.3l-36 146.9L238.9 359.2l18.6-31c6.4-10.7-1.3-24.2-13.7-24.2H224 204.3c-12.4 0-20.1 13.6-13.7 24.2z"/>
            </svg>
            <div class="dropdown-content">
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    <div class="sidebar">
        <h1>Superstore Analysis</h1>
        <a href="home.php" >Home</a>
        <a href="report.php" >Report Data</a>
        <div class="statistics">
            <a href="statis.php" onclick="toggleAdditionalItems()">Statistics</a>
            <div class="additional-items">
                <a href="purchase.php" >Repeated purchase</a>
                <a href="segment.php" >Top customer segment</a>
                <a href="#" class="active">Top 5 State highest profit</a>
                <a href="profit.php">Sales Profit Overview</a>
                <a href="lost.php">Sales Lost Overview</a>
                <a href="category.php">Top category</a>
            </div>
        </div>
        <a href="about.php">About Website</a>
    </div>

    <!-- Tabel Top 5 State by Highest Profit -->
    <div class="content">
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M384 476.1L192 421.2V35.9L384 90.8V476.1zm32-1.2V88.4L543.1 37.5c15.8-6.3 32.9 5.3 32.9 22.3V394.6c0 9.8-6 18.6-15.1 22.3L416 474.8zM15.1 95.1L160 37.2V423.6L32.9 474.5C17.1 480.8 0 469.2 0 452.2V117.4c0-9.8 6-18.6 15.1-22.3z"/></svg>
            <h2>Top 5 State by Highest Profit</h2>
        </div>
        <div class="info-box">
            <table class="table">
                <thead>
                    <tr>
                        <th>State</th>
                        <th>Total Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top5States as $state => $totalProfit): ?>
                        <tr>
                            <td><?php echo $state; ?></td>
                            <td><?php echo $totalProfit; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Tabel Top 5 State by Order Frequency -->
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M384 476.1L192 421.2V35.9L384 90.8V476.1zm32-1.2V88.4L543.1 37.5c15.8-6.3 32.9 5.3 32.9 22.3V394.6c0 9.8-6 18.6-15.1 22.3L416 474.8zM15.1 95.1L160 37.2V423.6L32.9 474.5C17.1 480.8 0 469.2 0 452.2V117.4c0-9.8 6-18.6 15.1-22.3z"/></svg>
            <h2>Top 5 State by Order Frequency</h2>
        </div>
        <div class="info-box">
            <table class="table">
                <thead>
                    <tr>
                        <th>State</th>
                        <th>Order Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top5OrderStates as $state => $orderCount): ?>
                        <tr>
                            <td><?php echo $state; ?></td>
                            <td><?php echo $orderCount; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- All States by Total Profit and Order Frequency -->
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M384 476.1L192 421.2V35.9L384 90.8V476.1zm32-1.2V88.4L543.1 37.5c15.8-6.3 32.9 5.3 32.9 22.3V394.6c0 9.8-6 18.6-15.1 22.3L416 474.8zM15.1 95.1L160 37.2V423.6L32.9 474.5C17.1 480.8 0 469.2 0 452.2V117.4c0-9.8 6-18.6 15.1-22.3z"/></svg>
            <h2>All States by Total Profit and Order Frequency</h2>
        </div>
        <!-- Visualisasi Berupa Bar Chart -->
        <div class="info-box">
            <div class="chart-wrapper">
                <h3>Total Profit by State</h3>
                <div class="chart-container">
                    <canvas id="profitChart"></canvas>
                </div>
            </div>
            <div class="chart-wrapper">
                <h3>Order Count by State</h3>
                <div class="chart-container">
                    <canvas id="orderChart"></canvas>
                </div>
            </div>
        </div>
        <!-- Tabel untuk All States by Total Profit and Order Frequency -->
        <div class="info-box">
            <div class="table-wrapper">
                <div class="table-scroll">
                    <table class="table">
                        <tr>
                            <th>State</th>
                            <th>Total Profit</th>
                        </tr>
                        <?php foreach ($stateProfits as $state => $totalProfit): ?>
                        <tr>
                            <td><?= htmlspecialchars($state) ?></td>
                            <td><?= htmlspecialchars(number_format($totalProfit, 2)) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
        <div class="info-box">
            <div class="table-wrapper">
                <div class="table-scroll">
                    <table class="table">
                        <tr>
                            <th>State</th>
                            <th>Order Count</th>
                        </tr>
                        <?php foreach ($orderData as $state => $orderCount): ?>
                        <tr>
                            <td><?= htmlspecialchars($state) ?></td>
                            <td><?= htmlspecialchars($orderCount) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
        <!-- Script untuk Visualisasi Bar Chart -->
        <script>
            
        </script>
    </div>
    
    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2024 Superstore Analysis. All rights reserved.</p>
            <ul class="footer-links">
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">Terms of Service</a></li>
                <li><a href="#">Contact Us</a></li>
            </ul>
        </div>
    </footer>
</body>
</html>

<script>
        function toggleAdditionalItems() {
            const additionalItems = document.querySelector('.statistics .additional-items');
            additionalItems.style.display = (additionalItems.style.display === 'block') ? 'none' : 'block';
        }

        function keepAdditionalItemsOpen() {
            const additionalItems = document.querySelector('.statistics .additional-items');
            const currentUrl = window.location.href;

            if (currentUrl.includes('purchase.php') ||
                currentUrl.includes('segment.php') ||
                currentUrl.includes('state.php') ||
                currentUrl.includes('profit.php') ||
                currentUrl.includes('lost.php') ||
                currentUrl.includes('category.php')) {
                additionalItems.style.display = 'block';

                document.querySelectorAll('.additional-item').forEach(item => {
                    if (currentUrl.includes(item.getAttribute('href'))) {
                        item.classList.add('active');
                    }
                });
            }
        }

        document.addEventListener('DOMContentLoaded', keepAdditionalItemsOpen);

        // Script Visualisasi Bar Chart Untuk All State by Total Profit and Order Frequency
        // Parse PHP data to JavaScript
        const stateProfits = JSON.parse('<?= $stateProfitsJson ?>');
        const orderData = JSON.parse('<?= $orderDataJson ?>');

        // Prepare data for profit chart
        const profitLabels = Object.keys(stateProfits);
        const profitValues = Object.values(stateProfits);

        // Prepare data for order count chart
        const orderLabels = Object.keys(orderData);
        const orderValues = Object.values(orderData);

        // Draw profit chart
        const profitCtx = document.getElementById('profitChart').getContext('2d');
        new Chart(profitCtx, {
            type: 'bar',
            data: {
                labels: profitLabels,
                datasets: [{
                    label: 'Total Profit',
                    data: profitValues,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        beginAtZero: true
                    },
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Draw order count chart
        const orderCtx = document.getElementById('orderChart').getContext('2d');
        new Chart(orderCtx, {
            type: 'bar',
            data: {
                labels: orderLabels,
                datasets: [{
                    label: 'Order Count',
                    data: orderValues,
                    backgroundColor: 'rgba(153, 102, 255, 0.2)',
                    borderColor: 'rgba(153, 102, 255, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        beginAtZero: true
                    },
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>