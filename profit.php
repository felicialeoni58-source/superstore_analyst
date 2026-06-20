<?php
include 'connection.php'; // Sertakan file koneksi MySQL
require_once 'C:\Users\Felicia Leoni\vendor\autoload.php'; // Sertakan autoload library MongoDB

use MongoDB\Client;

$client = new Client();
$project = $client->pdds->project; // Mengasumsikan 'pdds' adalah nama database MongoDB dan 'project' adalah nama koleksi

session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

try {
    // Koneksi ke MySQL menggunakan PDO
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query MySQL untuk mengambil data bulan dan tahun transaksi beserta jumlah transaksi dan row-rownya
    $query = "SELECT DATE_FORMAT(STR_TO_DATE(order_date, '%d/%m/%Y'), '%m/%Y') AS month_year,
                    COUNT(*) AS total_transactions 
              FROM data
              GROUP BY DATE_FORMAT(STR_TO_DATE(order_date, '%d/%m/%Y'), '%m/%Y')
              ORDER BY YEAR(STR_TO_DATE(order_date, '%d/%m/%Y')) ASC,
                       MONTH(STR_TO_DATE(order_date, '%d/%m/%Y')) ASC";

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $aggregatedProfitData = [];
    $years = [];
    $months = [];
    $profits = [];
    $transactions = [];

    foreach ($results as $row) {
        $monthYear = $row['month_year'];
        $profitSum = 0.0;
        $positiveRowsCount = 0;

        // Query MySQL untuk mendapatkan rows yang sesuai dengan bulan-tahun yang sedang diproses
        $queryRows = "SELECT row FROM data WHERE DATE_FORMAT(STR_TO_DATE(order_date, '%d/%m/%Y'), '%m/%Y') = :month_year";
        $stmtRows = $conn->prepare($queryRows);
        $stmtRows->bindParam(':month_year', $monthYear, PDO::PARAM_STR);
        $stmtRows->execute();
        $rowsResult = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

        // Iterasi setiap baris untuk mencari profit dari MongoDB
        foreach ($rowsResult as $rowData) {
            $rowNumber = (double) $rowData['row'];
            $mongoResultProfit = $project->findOne(['Row' => $rowNumber]);

            // Jika profit ada dan nilainya positif, tambahkan ke profitSum dan counter positiveRowsCount
            if ($mongoResultProfit && isset($mongoResultProfit->Profit)) {
                $profitValue = (double) $mongoResultProfit->Profit;
                if ($profitValue > 0) {
                    $profitSum += $profitValue;
                    $positiveRowsCount++;
                }
            }
        }

        // Simpan hasil aggregated data
        $aggregatedProfitData[] = [
            'month_year' => htmlspecialchars($monthYear),
            'total_transactions' => htmlspecialchars($positiveRowsCount),
            'profit_sum' => htmlspecialchars((string) $profitSum)
        ];

        // Pisahkan bulan dan tahun untuk chart
        $months[] = $monthYear;
        $transactions[] = $positiveRowsCount;
        $profits[] = $profitSum;
        $years[] = explode('/', $monthYear)[1]; // Mendapatkan tahun dari month_year
    }

    // Menutup koneksi MySQL
    $conn = null;
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto&display=swap">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Dashboard</title>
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
            margin-right: 15px;
            margin-left: 5px;
        }

        .info-box {
            width: 80%;
            background-color: #ffffff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 5px;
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
        .chart-container {
            width: 80%;
            margin: 10px auto;
            position: relative;
            height: 400px;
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
                <a href="state.php" >Top 5 State highest profit</a>
                <a href="#" class="active">Sales Profit Overview</a>
                <a href="lost.php">Sales Lost Overview</a>
                <a href="category.php">Top category</a>
            </div>
        </div>
        <a href="about.php">About Website</a>
    </div>
    <div class="content">
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M522.1 62.4c16.8-5.6 25.8-23.7 20.2-40.5S518.6-3.9 501.9 1.6l-113 37.7C375 15.8 349.3 0 320 0c-44.2 0-80 35.8-80 80c0 3 .2 5.9 .5 8.8L117.9 129.6c-16.8 5.6-25.8 23.7-20.2 40.5s23.7 25.8 40.5 20.2l135.5-45.2c4.5 3.2 9.3 5.9 14.4 8.2V480c0 17.7 14.3 32 32 32H512c17.7 0 32-14.3 32-32s-14.3-32-32-32H352V153.3c21-9.2 37.2-27 44.2-49l125.9-42zM439.6 288L512 163.8 584.4 288H439.6zM512 384c62.9 0 115.2-34 126-78.9c2.6-11-1-22.3-6.7-32.1L536.1 109.8c-5-8.6-14.2-13.8-24.1-13.8s-19.1 5.3-24.1 13.8L392.7 273.1c-5.7 9.8-9.3 21.1-6.7 32.1C396.8 350 449.1 384 512 384zM129.2 291.8L201.6 416H56.7l72.4-124.2zM3.2 433.1C14 478 66.3 512 129.2 512s115.2-34 126-78.9c2.6-11-1-22.3-6.7-32.1L153.2 237.8c-5-8.6-14.2-13.8-24.1-13.8s-19.1 5.3-24.1 13.8L9.9 401.1c-5.7 9.8-9.3 21.1-6.7 32.1z"/></svg>
            <h2>Sales Profit Overview</h2>
        </div>
        <div class="info-box">
            <div class="info-body">
                Here you can visualize Profit every month and every year
            </div>
        </div>
        <div class="chart-container">
            <canvas id="myChart"></canvas>
        </div>
        <table class = "table">
            <thead>
                <tr>
                    <th>Month-Year</th>
                    <th>Total Transactions</th>
                    <th>Total Profit</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aggregatedProfitData as $data): ?>
                    <tr>
                        <td><?php echo $data['month_year']; ?></td>
                        <td><?php echo $data['total_transactions']; ?></td>
                        <td><?php echo $data['profit_sum']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br><br>
        <script>
            // Definisikan warna untuk setiap tahun
            var yearColors = {
                "2010": 'rgba(54, 162, 235, 0.2)',
                "2011": 'rgba(75, 192, 192, 0.2)',
                "2012": 'rgba(153, 102, 255, 0.2)',
                "2013": 'rgba(255, 159, 64, 0.2)',
            };

            // Definisikan warna border untuk setiap tahun
            var yearBorderColors = {
                "2010": 'rgba(54, 162, 235, 1)',
                "2011": 'rgba(75, 192, 192, 1)',
                "2012": 'rgba(153, 102, 255, 1)',
                "2013": 'rgba(255, 159, 64, 1)',
            };

            // Ambil data dari PHP
            var months = <?php echo json_encode($months); ?>;
            var profits = <?php echo json_encode($profits); ?>;
            var transactions = <?php echo json_encode($transactions); ?>;
            var years = <?php echo json_encode($years); ?>;

            // Map warna berdasarkan tahun
            var backgroundColors = years.map(year => yearColors[year] || 'rgba(201, 203, 207, 0.2)');
            var borderColors = years.map(year => yearBorderColors[year] || 'rgba(201, 203, 207, 1)');

            var ctx = document.getElementById('myChart').getContext('2d');
            var chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [{
                        type: 'bar',
                        label: 'Total Transactions',
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 1,
                        data: transactions,
                        yAxisID: 'y'
                    }, {
                        type: 'line',
                        label: 'Profit',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 2,
                        fill: false,
                        data: profits,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Total Transactions'
                            },
                            position: 'left'
                        },
                        y1: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Profit'
                            },
                            position: 'right',
                            grid: {
                                drawOnChartArea: false
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Month/Year'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(tooltipItem) {
                                    if (tooltipItem.datasetIndex === 0) {
                                        return 'Total Transactions: ' + tooltipItem.raw;
                                    } else {
                                        return 'Profit: ' + tooltipItem.raw;
                                    }
                                }
                            }
                        }
                    }
                }
            });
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
</script>