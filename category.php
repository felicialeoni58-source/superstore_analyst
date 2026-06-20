<?php
include 'connection.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$query = "WITH ranked_categories AS ( SELECT customer_segment, category, COUNT(*) AS category_count, ROW_NUMBER() OVER (PARTITION BY customer_segment ORDER BY COUNT(*) DESC) AS category_rank FROM data GROUP BY customer_segment, category ) SELECT customer_segment, category, category_count FROM ranked_categories WHERE category_rank <= 5;";
$stmt = $conn->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
                <a href="state.php">Top 5 State highest profit</a>
                <a href="profit.php">Sales Profit Overview</a>
                <a href="lost.php">Sales Lost Overview</a>
                <a href="#" class="active">Top category</a>
            </div>
        </div>
        <a href="about.php">About Website</a>
    </div>
    <div class="content">
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M40 48C26.7 48 16 58.7 16 72v48c0 13.3 10.7 24 24 24H88c13.3 0 24-10.7 24-24V72c0-13.3-10.7-24-24-24H40zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zM16 232v48c0 13.3 10.7 24 24 24H88c13.3 0 24-10.7 24-24V232c0-13.3-10.7-24-24-24H40c-13.3 0-24 10.7-24 24zM40 368c-13.3 0-24 10.7-24 24v48c0 13.3 10.7 24 24 24H88c13.3 0 24-10.7 24-24V392c0-13.3-10.7-24-24-24H40z"/></svg>
            <h2>Top Category by Customer Segment</h2>
        </div>
        <div class="info-box">
            <div class="info-body">
                Here you can visualize top category by customer segment
            </div>
        </div>
        <br><br>
        <div class="chart-container">
            <canvas id="myChart"></canvas>
        </div>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Customer Segment</th>
                    <th>Category</th>
                    <th>Category Count</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['customer_segment']) ?></td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= htmlspecialchars($row['category_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <script>
        // Fungsi untuk mendapatkan warna acak
        function getRandomColor() {
            var letters = '0123456789ABCDEF';
            var color = '#';
            for (var i = 0; i < 6; i++) {
                color += letters[Math.floor(Math.random() * 16)];
            }
            return color;
        }

        // PHP untuk mengambil data dari database
        <?php
        // Konfigurasi koneksi ke database
        $host = "localhost";
        $dbname = "pdds";
        $username = "root";
        $password = "";

        try {
            // Buat koneksi PDO
            $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Query untuk mengambil data
            $sql = "WITH ranked_categories AS ( SELECT customer_segment, category, COUNT(*) AS category_count, ROW_NUMBER() OVER (PARTITION BY customer_segment ORDER BY COUNT(*) DESC) AS category_rank FROM data GROUP BY customer_segment, category ) 
                    SELECT customer_segment, category, category_count 
                    FROM ranked_categories 
                    WHERE category_rank <= 5;";

            // Eksekusi query
            $stmt = $pdo->query($sql);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Siapkan data untuk JavaScript
            echo "var data = " . json_encode($results) . ";\n";

        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
        ?>

        // Proses data untuk Chart.js
        var datasets = [];

        // Loop untuk setiap customer_segment
        data.forEach(function(item) {
            // Pastikan dataset sudah ada untuk customer_segment ini
            if (!datasets[item.customer_segment]) {
                datasets[item.customer_segment] = {
                    label: item.customer_segment,
                    data: [],
                    borderColor: getRandomColor(), // Fungsi untuk mendapatkan warna acak
                    fill: false
                };
            }

            // Tambahkan data category dan category_count ke dalam dataset
            datasets[item.customer_segment].data.push({
                x: item.category,
                y: item.category_count
            });
        });

        // Buat line chart menggunakan Chart.js
        var ctx = document.getElementById('myChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'line',
            data: {
                datasets: Object.values(datasets) // Konversi object ke array
            },
            options: {
                scales: {
                    xAxes: [{
                        type: 'category',
                        scaleLabel: {
                            display: true,
                            labelString: 'Category'
                        }
                    }],
                    yAxes: [{
                        scaleLabel: {
                            display: true,
                            labelString: 'Category Count'
                        }
                    }]
                },
                responsive: true,
                maintainAspectRatio: false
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
