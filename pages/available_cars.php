<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Available Cars';

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_car'])) {
    requireCustomer();
    
    $carId = intval($_POST['car_id'] ?? 0);
    $startDate = sanitize($_POST['start_date'] ?? '');
    $daysRented = intval($_POST['days_rented'] ?? 0);
    
    // Validation
    if ($carId <= 0 || empty($startDate) || $daysRented <= 0) {
        $_SESSION['message'] = 'Please fill in all booking details.';
        $_SESSION['message_type'] = 'danger';
    } elseif (!isValidFutureDate($startDate)) {
        $_SESSION['message'] = 'Start date must be today or a future date.';
        $_SESSION['message_type'] = 'danger';
    } else {
        // Check if car is available for the requested dates
        if (!isCarAvailable($conn, $carId, $startDate, $daysRented)) {
            $_SESSION['message'] = 'Sorry, this car is not available for the selected dates. Please choose different dates.';
            $_SESSION['message_type'] = 'danger';
        } else {
            // Get car details to calculate total cost
            $stmt = $conn->prepare("SELECT rent_per_day FROM cars WHERE id = ?");
            $stmt->bind_param("i", $carId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $car = $result->fetch_assoc();
                $totalCost = $car['rent_per_day'] * $daysRented;
                
                // Insert booking
                $stmt = $conn->prepare("INSERT INTO bookings (customer_id, car_id, start_date, days_rented, total_cost, status) VALUES (?, ?, ?, ?, ?, 'booked')");
                $stmt->bind_param("iisid", $_SESSION['user_id'], $carId, $startDate, $daysRented, $totalCost);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = 'Car booked successfully!';
                    $_SESSION['message_type'] = 'success';
                    header('Location: /pages/available_cars.php');
                    exit();
                } else {
                    $_SESSION['message'] = 'Booking failed. Please try again.';
                    $_SESSION['message_type'] = 'danger';
                }
            } else {
                $_SESSION['message'] = 'Car not found.';
                $_SESSION['message_type'] = 'danger';
            }
            $stmt->close();
        }
    }
}

// Fetch all available cars
$query = "SELECT c.*, u.email as agency_email 
          FROM cars c 
          JOIN users u ON c.agency_id = u.id 
          ORDER BY c.created_at DESC";
$result = $conn->query($query);
$cars = [];
if ($result) {
    $cars = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get availability status for each car
    foreach ($cars as &$car) {
        $availability = getCarAvailabilityStatus($conn, $car['id']);
        $car['availability'] = $availability;
    }
    unset($car); // Break reference
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-car-front"></i> Available Cars</h1>
    <?php if (isAgency()): ?>
        <a href="/pages/add_car.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Car
        </a>
    <?php endif; ?>
</div>

<?php if (empty($cars)): ?>
    <div class="empty-state">
        <i class="bi bi-car-front"></i>
        <h3>No cars available</h3>
        <p class="text-muted">Check back later for available vehicles.</p>
        <?php if (isAgency()): ?>
            <a href="/pages/add_car.php" class="btn btn-primary mt-3">
                <i class="bi bi-plus-circle"></i> Add Your First Car
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($cars as $car): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card car-card h-100">
                    <div class="card-img-top">
                        <i class="bi bi-car-front"></i>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0">
                                <?php echo htmlspecialchars($car['vehicle_model']); ?>
                            </h5>
                            <?php if (isset($car['availability'])): ?>
                                <span class="badge bg-<?php echo $car['availability']['available'] ? 'success' : 'danger'; ?>">
                                    <?php echo htmlspecialchars($car['availability']['message']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="card-text">
                            <strong>Vehicle Number:</strong> 
                            <?php echo htmlspecialchars($car['vehicle_number']); ?><br>
                            <strong>Seating Capacity:</strong> 
                            <?php echo htmlspecialchars($car['seating_capacity']); ?> persons<br>
                            <strong>Rent per Day:</strong> 
                            <span class="text-primary fw-bold">
                                <?php echo formatCurrency($car['rent_per_day']); ?>
                            </span>
                        </p>
                        <?php if (isset($car['availability']) && !empty($car['availability']['bookings'])): ?>
                            <div class="alert alert-info small mb-2 py-2">
                                <strong><i class="bi bi-calendar-event"></i> Upcoming Bookings:</strong><br>
                                <?php 
                                $bookingCount = 0;
                                foreach ($car['availability']['bookings'] as $booking): 
                                    if ($bookingCount++ >= 3) break; // Show max 3
                                    $endDate = date('M d', strtotime($booking['end_date']));
                                    echo "• " . formatDate($booking['start_date']) . " - " . $endDate . "<br>";
                                endforeach; 
                                ?>
                            </div>
                        <?php endif; ?>
                        <p class="text-muted small mb-0">
                            <i class="bi bi-building"></i> 
                            <?php echo htmlspecialchars($car['agency_email']); ?>
                        </p>
                    </div>
                    <div class="card-footer bg-white">
                        <?php if (!isLoggedIn()): ?>
                            <a href="/pages/login.php" class="btn btn-primary w-100">
                                <i class="bi bi-box-arrow-in-right"></i> Login to Rent
                            </a>
                        <?php elseif (isAgency()): ?>
                            <div class="d-flex gap-2">
                                <a href="/pages/edit_car.php?id=<?php echo $car['id']; ?>" 
                                   class="btn btn-outline-primary flex-fill">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                            </div>
                        <?php elseif (isCustomer()): ?>
                            <?php 
                            $isAvailable = !isset($car['availability']) || $car['availability']['available'];
                            ?>
                            <?php if ($isAvailable): ?>
                                <button type="button" class="btn btn-primary w-100" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#bookingForm<?php echo $car['id']; ?>">
                                    <i class="bi bi-calendar-check"></i> Rent This Car
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary w-100" disabled>
                                    <i class="bi bi-x-circle"></i> Currently Unavailable
                                </button>
                                <?php if (!empty($car['availability']['bookings'])): ?>
                                    <small class="text-muted d-block mt-2 text-center">
                                        Next available: <?php 
                                        $nextBooking = $car['availability']['bookings'][0];
                                        echo date('M d, Y', strtotime($nextBooking['end_date']));
                                        ?>
                                    </small>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- Booking Form (Collapsible) -->
                            <div class="collapse mt-3" id="bookingForm<?php echo $car['id']; ?>">
                                <form method="POST" action="" class="booking-form">
                                    <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                                    <input type="hidden" id="rentPerDay<?php echo $car['id']; ?>" 
                                           value="<?php echo $car['rent_per_day']; ?>">
                                    
                                    <div class="mb-3">
                                        <label for="start_date<?php echo $car['id']; ?>" class="form-label">
                                            <i class="bi bi-calendar3"></i> Start Date
                                        </label>
                                        <input type="date" 
                                               class="form-control" 
                                               id="start_date<?php echo $car['id']; ?>" 
                                               name="start_date" 
                                               min="<?php echo date('Y-m-d'); ?>"
                                               value=""
                                               placeholder="Click to select date"
                                               required>
                                        <div class="form-text">
                                            <i class="bi bi-info-circle"></i> Click the calendar icon to select a date. Booking can only be made from today onwards.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="days_rented<?php echo $car['id']; ?>" class="form-label">
                                            Number of Days
                                        </label>
                                        <input type="number" class="form-control" 
                                               id="days_rented<?php echo $car['id']; ?>" 
                                               name="days_rented" min="1" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Total Cost: </strong>
                                        <span class="text-primary" id="totalCost<?php echo $car['id']; ?>">
                                            ₹0.00
                                        </span>
                                    </div>
                                    
                                    <button type="submit" name="book_car" class="btn btn-success w-100">
                                        <i class="bi bi-check-circle"></i> Confirm Booking
                                    </button>
                                </form>
                            </div>
                            
                            <script>
                            // Initialize booking form for this specific car
                            (function() {
                                const carId = <?php echo $car['id']; ?>;
                                const bookingFormId = 'bookingForm' + carId;
                                const bookingForm = document.getElementById(bookingFormId);
                                
                                // Wait for form to be shown (when collapse is opened)
                                if (bookingForm) {
                                    bookingForm.addEventListener('shown.bs.collapse', function() {
                                        // Initialize date input when form is shown
                                        const startDateInput = document.getElementById('start_date' + carId);
                                        const daysInput = document.getElementById('days_rented' + carId);
                                        const totalElement = document.getElementById('totalCost' + carId);
                                        const rentPerDay = parseFloat(document.getElementById('rentPerDay' + carId).value);
                                        
                                        // Set minimum date to today
                                        if (startDateInput) {
                                            const today = new Date();
                                            const todayStr = today.toISOString().split('T')[0];
                                            startDateInput.setAttribute('min', todayStr);
                                            startDateInput.value = ''; // Clear any previous value
                                            
                                            // Ensure date picker works
                                            startDateInput.type = 'date';
                                            
                                            // Add click handler to ensure calendar opens
                                            startDateInput.addEventListener('click', function() {
                                                this.showPicker && this.showPicker();
                                            });
                                            
                                            // Validate on change
                                            startDateInput.addEventListener('change', function() {
                                                const selectedDate = new Date(this.value);
                                                const todayDate = new Date();
                                                todayDate.setHours(0, 0, 0, 0);
                                                
                                                if (this.value && selectedDate < todayDate) {
                                                    alert('Start date must be today or a future date.');
                                                    this.value = todayStr;
                                                }
                                            });
                                        }
                                        
                                        // Calculate total function
                                        function calculateTotal() {
                                            if (daysInput && totalElement && rentPerDay) {
                                                const days = parseInt(daysInput.value) || 0;
                                                const total = rentPerDay * days;
                                                totalElement.textContent = '₹' + total.toFixed(2);
                                            }
                                        }
                                        
                                        // Add event listeners for days input
                                        if (daysInput && totalElement) {
                                            daysInput.addEventListener('input', calculateTotal);
                                            daysInput.addEventListener('change', calculateTotal);
                                        }
                                    });
                                    
                                    // Also initialize on page load if form is already visible
                                    if (bookingForm.classList.contains('show')) {
                                        const event = new Event('shown.bs.collapse');
                                        bookingForm.dispatchEvent(event);
                                    }
                                }
                                
                                // Form submission validation
                                const form = bookingForm?.querySelector('form');
                                if (form) {
                                    form.addEventListener('submit', function(e) {
                                        const startDateInput = document.getElementById('start_date' + carId);
                                        
                                        if (startDateInput && startDateInput.value) {
                                            const selectedDate = new Date(startDateInput.value);
                                            const today = new Date();
                                            today.setHours(0, 0, 0, 0);
                                            
                                            if (selectedDate < today) {
                                                e.preventDefault();
                                                alert('Start date must be today or a future date.');
                                                startDateInput.focus();
                                                return false;
                                            }
                                        }
                                    });
                                }
                            })();
                            </script>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
