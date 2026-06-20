<?php
include 'connection.php'; 
require_once 'C:\Users\Felicia Leoni\vendor\autoload.php'; 

use MongoDB\Client;

$client = new Client("mongodb://localhost:27017");
$project = $client->pdds->project; 

session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

// Query MySQL untuk mengambil semua customer segment yang ada
$query = "SELECT DISTINCT customer_segment FROM data";
$stmt = $conn->prepare($query);
$stmt->execute();
$segments = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Inisialisasi array untuk menyimpan total profit per customer segment
$totalProfits = [];

// Loop untuk setiap customer segment yang ada
foreach ($segments as $segment) {
    // Query MySQL untuk mengambil row dengan customer_segment tertentu
    $query = "SELECT row FROM data WHERE customer_segment = :segment";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':segment', $segment, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Inisialisasi total profit untuk customer segment ini
    $totalProfit = 0;

    // Loop untuk setiap row dari MySQL hasil query di atas
    foreach ($rows as $row) {
        $row = (double) $row;

        // Query MongoDB untuk mencari profit berdasarkan row
        $mongoResult = $project->findOne(['Row' => $row]);

        if ($mongoResult) {
            // Jika ditemukan, tambahkan profit ke total profit
            $profit = isset($mongoResult->Profit) ? (double) $mongoResult->Profit : 0;
            $totalProfit += $profit;
        } else {
            // Jika tidak ditemukan, log pesan error atau lakukan penanganan sesuai kebutuhan
            error_log("No MongoDB result found for row: " . $row);
        }
    }

    // Simpan total profit untuk customer segment ini ke dalam array
    $totalProfits[$segment] = $totalProfit;
}

// Ubah array $totalProfits menjadi format JSON untuk digunakan di JavaScript
$profitData = json_encode($totalProfits);

// Tutup koneksi MySQL
$conn = null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto&display=swap">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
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
            width: 5%;
            margin-left: 1380px;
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

        #loading {
            position: fixed;
            width: 100%;
            height: 100%;
            background-color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        #loading .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>
<body>
    <div id="loading">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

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
                <a href="#" class="active">Top customer segment</a>
                <a href="state.php">Top 5 State highest profit</a>
                <a href="profit.php">Sales Profit Overview</a>
                <a href="lost.php">Sales Lost Overview</a>
                <a href="category.php">Top category</a>
            </div>
        </div>
        <a href="about.php">About Website</a>
    </div>

    <div class="content">
        <div class="svgh2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M72 88a56 56 0 1 1 112 0A56 56 0 1 1 72 88zM64 245.7C54 256.9 48 271.8 48 288s6 31.1 16 42.3V245.7zm144.4-49.3C178.7 222.7 160 261.2 160 304c0 34.3 12 65.8 32 90.5V416c0 17.7-14.3 32-32 32H96c-17.7 0-32-14.3-32-32V389.2C26.2 371.2 0 332.7 0 288c0-61.9 50.1-112 112-112h32c24 0 46.2 7.5 64.4 20.3zM448 416V394.5c20-24.7 32-56.2 32-90.5c0-42.8-18.7-81.3-48.4-107.7C449.8 183.5 472 176 496 176h32c61.9 0 112 50.1 112 112c0 44.7-26.2 83.2-64 101.2V416c0 17.7-14.3 32-32 32H480c-17.7 0-32-14.3-32-32zm8-328a56 56 0 1 1 112 0A56 56 0 1 1 456 88zM576 245.7v84.7c10-11.3 16-26.1 16-42.3s-6-31.1-16-42.3zM320 32a64 64 0 1 1 0 128 64 64 0 1 1 0-128zM240 304c0 16.2 6 31 16 42.3V261.7c-10 11.3-16 26.1-16 42.3zm144-42.3v84.7c10-11.3 16-26.1 16-42.3s-6-31.1-16-42.3zM448 304c0 44.7-26.2 83.2-64 101.2V448c0 17.7-14.3 32-32 32H288c-17.7 0-32-14.3-32-32V405.2c-37.8-18-64-56.5-64-101.2c0-61.9 50.1-112 112-112h32c61.9 0 112 50.1 112 112z"/></svg>
            <h2>Top Customer Segment</h2>
        </div>
        <div class="info-box">
            <div class="info-body">
                Here you can visualize top customer segment by highest profit
            </div>
        </div>
        <div class="chart-container">
            <canvas id="myChart"></canvas>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Customer Segment</th>
                    <th>Total Profit</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($totalProfits as $segment => $profit) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($segment) . "</td>";
                    echo "<td>" . htmlspecialchars(number_format($profit, 2)) . "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    <br><br>
    <script>
        // Ambil data profit dari PHP (hasil encode JSON)
        var profitData = <?php echo $profitData; ?>;
        var segments = <?php echo json_encode(array_keys($totalProfits)); ?>;

        // Buat bar chart menggunakan Chart.js
        var ctx = document.getElementById('myChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: segments,
                datasets: [{
                    label: 'Total Profit per Customer Segment',
                    data: profitData,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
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

<!-- jQuery library -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Wait for the page to fully load
    $(window).on('load', function () {
        // Hide the loading screen
        $('#loading').fadeOut('slow');
        
        // Show the main content after loading
        $('#main-content').css('display', 'flex');
    });

    // Sample Chart.js code
    $(document).ready(function () {
        var ctx = document.getElementById('myChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Red', 'Blue', 'Yellow', 'Green', 'Purple', 'Orange'],
                datasets: [{
                    label: '# of Votes',
                    data: [12, 19, 3, 5, 2, 3],
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });
</script>

</body>
</html>
