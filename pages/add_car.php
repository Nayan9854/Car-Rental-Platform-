<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Add Car';

// Only agencies can access this page
requireAgency();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleModel = sanitize($_POST['vehicle_model'] ?? '');
    $vehicleNumber = sanitize($_POST['vehicle_number'] ?? '');
    $seatingCapacity = intval($_POST['seating_capacity'] ?? 0);
    $rentPerDay = floatval($_POST['rent_per_day'] ?? 0);
    
    // Validation
    if (empty($vehicleModel) || empty($vehicleNumber) || $seatingCapacity <= 0 || $rentPerDay <= 0) {
        $error = 'Please fill in all fields with valid values.';
    } else {
        // Check if vehicle number already exists
        $stmt = $conn->prepare("SELECT id FROM cars WHERE vehicle_number = ?");
        $stmt->bind_param("s", $vehicleNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Vehicle number already exists. Please use a different number.';
        } else {
            // Insert new car
            $stmt = $conn->prepare("INSERT INTO cars (agency_id, vehicle_model, vehicle_number, seating_capacity, rent_per_day) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issid", $_SESSION['user_id'], $vehicleModel, $vehicleNumber, $seatingCapacity, $rentPerDay);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = 'Car added successfully!';
                $_SESSION['message_type'] = 'success';
                header('Location: /pages/available_cars.php');
                exit();
            } else {
                $error = 'Failed to add car. Please try again.';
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
                    <i class="bi bi-plus-circle"></i> Add New Car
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
                               value="<?php echo htmlspecialchars($_POST['vehicle_model'] ?? ''); ?>" 
                               placeholder="e.g., Toyota Camry, Honda Civic" required>
                        <div class="invalid-feedback">
                            Please provide the vehicle model.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="vehicle_number" class="form-label">Vehicle Number</label>
                        <input type="text" class="form-control" id="vehicle_number" 
                               name="vehicle_number" 
                               value="<?php echo htmlspecialchars($_POST['vehicle_number'] ?? ''); ?>" 
                               placeholder="e.g., ABC-1234" required>
                        <div class="invalid-feedback">
                            Please provide the vehicle number.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="seating_capacity" class="form-label">Seating Capacity</label>
                        <input type="number" class="form-control" id="seating_capacity" 
                               name="seating_capacity" 
                               value="<?php echo htmlspecialchars($_POST['seating_capacity'] ?? ''); ?>" 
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
                               value="<?php echo htmlspecialchars($_POST['rent_per_day'] ?? ''); ?>" 
                               min="0.01" step="0.01" required>
                        <div class="invalid-feedback">
                            Please provide a valid rent amount.
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Add Car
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
