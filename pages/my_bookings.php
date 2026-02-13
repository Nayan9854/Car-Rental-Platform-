<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Bookings';

// Only agencies can access this page
requireAgency();

// Fetch all bookings for cars owned by this agency
$query = "SELECT b.*, 
                 c.vehicle_model, c.vehicle_number, c.seating_capacity, c.rent_per_day,
                 u.email as customer_email
          FROM bookings b
          JOIN cars c ON b.car_id = c.id
          JOIN users u ON b.customer_id = u.id
          WHERE c.agency_id = ?
          ORDER BY b.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-calendar-check"></i> My Bookings</h1>
    <a href="/pages/available_cars.php" class="btn btn-outline-primary">
        <i class="bi bi-arrow-left"></i> Back to Cars
    </a>
</div>

<?php if (empty($bookings)): ?>
    <div class="empty-state">
        <i class="bi bi-calendar-x"></i>
        <h3>No bookings yet</h3>
        <p class="text-muted">When customers book your cars, they will appear here.</p>
    </div>
<?php else: ?>
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Vehicle</th>
                            <th>Vehicle Number</th>
                            <th>Customer</th>
                            <th>Start Date</th>
                            <th>Days</th>
                            <th>Total Cost</th>
                            <th>Status</th>
                            <th>Booked On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($booking['vehicle_model']); ?></strong><br>
                                    <small class="text-muted">
                                        Capacity: <?php echo $booking['seating_capacity']; ?> persons
                                    </small>
                                </td>
                                <td><?php echo htmlspecialchars($booking['vehicle_number']); ?></td>
                                <td>
                                    <i class="bi bi-envelope"></i> 
                                    <?php echo htmlspecialchars($booking['customer_email']); ?>
                                </td>
                                <td><?php echo formatDate($booking['start_date']); ?></td>
                                <td><?php echo $booking['days_rented']; ?> day(s)</td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo formatCurrency($booking['total_cost']); ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'booked' => 'warning',
                                        'completed' => 'success',
                                        'cancelled' => 'danger'
                                    ];
                                    $status = $booking['status'];
                                    $class = $statusClass[$status] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($booking['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="mt-4">
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-info-circle"></i> Summary
                </h5>
                <p class="mb-0">
                    <strong>Total Bookings:</strong> <?php echo count($bookings); ?><br>
                    <strong>Total Revenue:</strong> 
                    <?php 
                    $totalRevenue = array_sum(array_column($bookings, 'total_cost'));
                    echo formatCurrency($totalRevenue);
                    ?>
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
