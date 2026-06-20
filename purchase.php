<?php
include 'connection.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$query = "WITH customer_orders AS (
                SELECT 
                    customer_id, 
                    customer_name, 
                    STR_TO_DATE(order_date, '%d/%m/%Y') AS order_date,
                    LAG(STR_TO_DATE(order_date, '%d/%m/%Y')) OVER (PARTITION BY customer_id ORDER BY STR_TO_DATE(order_date, '%d/%m/%Y')) AS previous_order_date
                FROM 
                    data
            ),
            order_durations AS (
                SELECT 
                    customer_id,
                    customer_name,
                    order_date,
                    previous_order_date,
                    DATEDIFF(order_date, previous_order_date) AS days_between_orders
                FROM 
                    customer_orders
                WHERE 
                    previous_order_date IS NOT NULL
            )
            SELECT
                customer_id,
                customer_name,
                COUNT(*) AS repeat_purchase_count,
                MIN(order_date) AS first_repeat_order_date,
                MAX(order_date) AS last_repeat_order_date,
                AVG(days_between_orders) AS average_days_between_orders,
                GROUP_CONCAT(days_between_orders ORDER BY order_date ASC) AS days_between_orders_list
            FROM
                order_durations
            GROUP BY
                customer_id,
                customer_name
            ORDER BY
                repeat_purchase_count DESC;
            ";
$stmt = $conn->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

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
            margin-right: 5px;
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
            max-width: 100%; 
            border-collapse: collapse;
            margin-top: 20px;
            overflow-x: auto; 
            display: block; 
            white-space: nowrap; 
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

        form {
            display: flex;
            align-items: center;
            margin-bottom: 1px;
            margin-top: 20px;
        }

        form input[type="text"] {
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-right: 10px;
        }

        form button {
            padding: 10px 20px;
            font-size: 16px;
            background-color: #373A40;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        form button:hover {
            background-color: #DC5F00;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .pagination a {
            color: #373A40;
            text-decoration: none;
            padding: 10px 15px;
            margin: 0 5px;
            background-color: #f2f2f2;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .pagination a:hover {
            background-color: #ddd;
        }

        .pagination a.active {
            background-color: #373A40;
            color: white;
            border: 1px solid #373A40;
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
                <a href="#" class="active">Repeated purchase</a>
                <a href="segment.php">Top customer segment</a>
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
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M0 24C0 10.7 10.7 0 24 0H69.5c22 0 41.5 12.8 50.6 32h411c26.3 0 45.5 25 38.6 50.4l-41 152.3c-8.5 31.4-37 53.3-69.5 53.3H170.7l5.4 28.5c2.2 11.3 12.1 19.5 23.6 19.5H488c13.3 0 24 10.7 24 24s-10.7 24-24 24H199.7c-34.6 0-64.3-24.6-70.7-58.5L77.4 54.5c-.7-3.8-4-6.5-7.9-6.5H24C10.7 48 0 37.3 0 24zM128 464a48 48 0 1 1 96 0 48 48 0 1 1 -96 0zm336-48a48 48 0 1 1 0 96 48 48 0 1 1 0-96z"/></svg>
            <h2>Repeated Purchase</h2>
        </div>
        <div class="info-box">
            <div class="info-body">
                Here you can visualize repeated purchase by customer
            </div>
        </div>
        <form method="get" action="">
            <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars(isset($_GET['search']) ? $_GET['search'] : ''); ?>">
            <button type="submit">Search</button>
        </form>

        <?php
        $searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
        $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $rowsPerPage = 10;

        if (!empty($searchQuery)) {
            $results = array_filter($results, function($row) use ($searchQuery) {
                return stripos(implode(' ', $row), $searchQuery) !== false;
            });
        }

        $totalRows = count($results);
        $totalPages = ceil($totalRows / $rowsPerPage);
        $startRow = ($currentPage - 1) * $rowsPerPage;
        $pageData = array_slice($results, $startRow, $rowsPerPage);

        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Customer ID</th>';
        echo '<th>Customer Name</th>';
        echo '<th>Repeat Purchase Count Order</th>';
        echo '<th>First Repeat Order Date</th>';
        echo '<th>Last Repeat Order Date</th>';
        echo '<th>Average Days Between Orders</th>';
        echo '<th>Days Between Orders List</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        foreach ($pageData as $row) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['customer_id']) . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['repeat_purchase_count']) . '</td>';
            echo '<td>' . htmlspecialchars($row['first_repeat_order_date']) . '</td>';
            echo '<td>' . htmlspecialchars($row['last_repeat_order_date']) . '</td>';
            echo '<td>' . htmlspecialchars($row['average_days_between_orders']) . '</td>';
            echo '<td>' . htmlspecialchars($row['days_between_orders_list']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';

        echo '<div class="pagination">';
        if ($currentPage > 1) {
            echo '<a href="?search=' . urlencode($searchQuery) . '&page=' . ($currentPage - 1) . '">Previous</a>';
        } else {
            echo '<a class="disabled">Previous</a>';
        }
        if ($currentPage < $totalPages) {
            echo '<a href="?search=' . urlencode($searchQuery) . '&page=' . ($currentPage + 1) . '">Next</a>';
        } else {
            echo '<a class="disabled">Next</a>';
        }
        echo '</div>';
        ?>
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
