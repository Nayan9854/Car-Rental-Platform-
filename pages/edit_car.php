<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Edit Car';

// Only agencies can access this page
requireAgency();

$error = '';
$car = null;

// Get car ID from URL
$carId = intval($_GET['id'] ?? 0);

if ($carId <= 0) {
    $_SESSION['message'] = 'Invalid car ID.';
    $_SESSION['message_type'] = 'danger';
    header('Location: /pages/available_cars.php');
    exit();
}

// Fetch car details
$stmt = $conn->prepare("SELECT * FROM cars WHERE id = ? AND agency_id = ?");
$stmt->bind_param("ii", $carId, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = 'Car not found or you do not have permission to edit it.';
    $_SESSION['message_type'] = 'danger';
    header('Location: /pages/available_cars.php');
    exit();
}

$car = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleModel = sanitize($_POST['vehicle_model'] ?? '');
    $vehicleNumber = sanitize($_POST['vehicle_number'] ?? '');
    $seatingCapacity = intval($_POST['seating_capacity'] ?? 0);
    $rentPerDay = floatval($_POST['rent_per_day'] ?? 0);
    
    // Validation
    if (empty($vehicleModel) || empty($vehicleNumber) || $seatingCapacity <= 0 || $rentPerDay <= 0) {
        $error = 'Please fill in all fields with valid values.';
    } else {
        // Check if vehicle number already exists (excluding current car)
        $stmt = $conn->prepare("SELECT id FROM cars WHERE vehicle_number = ? AND id != ?");
        $stmt->bind_param("si", $vehicleNumber, $carId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Vehicle number already exists. Please use a different number.';
        } else {
            // Update car
            $stmt = $conn->prepare("UPDATE cars SET vehicle_model = ?, vehicle_number = ?, seating_capacity = ?, rent_per_day = ? WHERE id = ? AND agency_id = ?");
            $stmt->bind_param("ssidii", $vehicleModel, $vehicleNumber, $seatingCapacity, $rentPerDay, $carId, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = 'Car updated successfully!';
                $_SESSION['message_type'] = 'success';
                header('Location: /pages/available_cars.php');
                exit();
            } else {
                $error = 'Failed to update car. Please try again.';
            }
        }
        $stmt->close();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="card-title mb-4">
                    <i class="bi bi-pencil"></i> Edit Car
                </h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="vehicle_model" class="form-label">Vehicle Model</label>
                        <input type="text" class="form-control" id="vehicle_model" 
                               name="vehicle_model" 
                               value="<?php echo htmlspecialchars($_POST['vehicle_model'] ?? $car['vehicle_model']); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please provide the vehicle model.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="vehicle_number" class="form-label">Vehicle Number</label>
                        <input type="text" class="form-control" id="vehicle_number" 
                               name="vehicle_number" 
                               value="<?php echo htmlspecialchars($_POST['vehicle_number'] ?? $car['vehicle_number']); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please provide the vehicle number.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="seating_capacity" class="form-label">Seating Capacity</label>
                        <input type="number" class="form-control" id="seating_capacity" 
                               name="seating_capacity" 
                               value="<?php echo htmlspecialchars($_POST['seating_capacity'] ?? $car['seating_capacity']); ?>" 
                               min="1" max="50" required>
                        <div class="form-text">Number of persons the vehicle can accommodate.</div>
                        <div class="invalid-feedback">
                            Please provide a valid seating capacity (1-50).
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="rent_per_day" class="form-label">Rent per Day (₹)</label>
                        <input type="number" class="form-control" id="rent_per_day" 
                               name="rent_per_day" 
                               value="<?php echo htmlspecialchars($_POST['rent_per_day'] ?? $car['rent_per_day']); ?>" 
                               min="0.01" step="0.01" required>
                        <div class="invalid-feedback">
                            Please provide a valid rent amount.
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Update Car
                        </button>
                        <a href="/pages/available_cars.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
