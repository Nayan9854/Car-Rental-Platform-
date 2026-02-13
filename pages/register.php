<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Register';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /pages/available_cars.php');
    exit();
}

$error = '';
$success = '';

// Default to customer
$userType = $_GET['type'] ?? 'customer';
if (!in_array($userType, ['customer', 'agency'])) {
    $userType = 'customer';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $userType = sanitize($_POST['user_type'] ?? 'customer');
    
    // Validation
    if (empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($userType, ['customer', 'agency'])) {
        $error = 'Invalid user type selected.';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email address already registered. Please login instead.';
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (email, password, user_type) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $email, $hashedPassword, $userType);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = 'Registration successful! Please login to continue.';
                $_SESSION['message_type'] = 'success';
                header('Location: /pages/login.php');
                exit();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        $stmt->close();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="card-title text-center mb-4">
                    <i class="bi bi-person-plus"></i> Register
                </h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- User Type Toggle -->
                <div class="user-type-toggle mb-4">
                    <a href="?type=customer" 
                       class="btn <?php echo $userType === 'customer' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <i class="bi bi-person"></i> Register as Customer
                    </a>
                    <a href="?type=agency" 
                       class="btn <?php echo $userType === 'agency' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <i class="bi bi-building"></i> Register as Agency
                    </a>
                </div>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="user_type" value="<?php echo htmlspecialchars($userType); ?>">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please provide a valid email address.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               minlength="6" required>
                        <div class="form-text">Password must be at least 6 characters long.</div>
                        <div class="invalid-feedback">
                            Please provide a password (minimum 6 characters).
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" 
                               name="confirm_password" required>
                        <div class="invalid-feedback">
                            Passwords must match.
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-person-plus"></i> Register as <?php echo ucfirst($userType); ?>
                        </button>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <p class="text-center text-muted mb-0">
                    Already have an account? 
                    <a href="/pages/login.php">Login here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Validate password match
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePasswordMatch() {
        if (confirmPassword.value !== password.value) {
            confirmPassword.setCustomValidity('Passwords do not match.');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    password.addEventListener('input', validatePasswordMatch);
    confirmPassword.addEventListener('input', validatePasswordMatch);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
