<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

function isAgency() {
    return isLoggedIn() && $_SESSION['user_type'] === 'agency';
}

function isCustomer() {
    return isLoggedIn() && $_SESSION['user_type'] === 'customer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /pages/login.php');
        exit();
    }
}

function requireAgency() {
    requireLogin();
    if (!isAgency()) {
        header('Location: /pages/available_cars.php');
        exit();
    }
}

function requireCustomer() {
    requireLogin();
    if (!isCustomer()) {
        header('Location: /pages/available_cars.php');
        exit();
    }
}

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function isValidFutureDate($date) {
    if (empty($date)) {
        return false;
    }
    
    $inputDate = strtotime($date);
    $today = strtotime(date('Y-m-d'));
    
    return $inputDate !== false && $inputDate >= $today;
}

function isCarAvailable($conn, $carId, $startDate, $daysRented) {
    if (empty($startDate) || $daysRented <= 0) {
        return false;
    }
    
    $start = new DateTime($startDate);
    $end = clone $start;
    $end->modify("+{$daysRented} days");
    $endDate = $end->format('Y-m-d');
    
    $query = "SELECT id FROM bookings 
              WHERE car_id = ? 
              AND status = 'booked'
              AND start_date < ? 
              AND DATE_ADD(start_date, INTERVAL days_rented DAY) > ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", 
        $carId,
        $endDate,      // New end date
        $startDate     // New start date
    );
    
    $stmt->execute();
    $result = $stmt->get_result();
    $isBooked = $result->num_rows > 0;
    $stmt->close();
    
    return !$isBooked;
}

function getCarAvailabilityStatus($conn, $carId) {
    $today = date('Y-m-d');
    
    $query = "SELECT start_date, days_rented, 
                DATE_ADD(start_date, INTERVAL days_rented DAY) as end_date
                FROM bookings 
                WHERE car_id = ? 
                AND status = 'booked'
                AND DATE_ADD(start_date, INTERVAL days_rented DAY) >= ?
                ORDER BY start_date ASC
                LIMIT 5";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $carId, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $bookings = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    if (empty($bookings)) {
        return [
            'available' => true,
            'message' => 'Available now',
            'bookings' => []
        ];
    }
    
    // Check if car is currently booked
    $currentlyBooked = false;
    foreach ($bookings as $booking) {
        $bookingStart = strtotime($booking['start_date']);
        $bookingEnd = strtotime($booking['end_date']);
        $todayTimestamp = strtotime($today);
        
        if ($todayTimestamp >= $bookingStart && $todayTimestamp < $bookingEnd) {
            $currentlyBooked = true;
            break;
        }
    }
    
    if ($currentlyBooked) {
        return [
            'available' => false,
            'message' => 'Currently booked',
            'bookings' => $bookings
        ];
    }
    
    // Car is available now but has future bookings
    $nextBooking = $bookings[0];
    $nextBookingStart = new DateTime($nextBooking['start_date']);
    $nextBookingStart->modify('-1 day');
    $availableUntil = $nextBookingStart->format('M d, Y');
    
    return [
        'available' => true,
        'message' => "Available until " . $availableUntil,
        'bookings' => $bookings
    ];
}
