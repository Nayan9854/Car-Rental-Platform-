<?php

function loadEnv($path) {
    if (!file_exists($path)) {
        return false;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
    return true;
}

// Load .env file
loadEnv(__DIR__ . '/../.env');

// Database credentials from environment variables
$host = getenv('DB_HOST') ?: 'localhost';
$port = intval(getenv('DB_PORT') ?: 3306); // Default MySQL port, TiDB uses 4000
$dbname = getenv('DB_NAME') ?: 'car_rental';
$username = getenv('DB_USER') ?: getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: getenv('DB_PASS') ?: '';
$useSSL = filter_var(getenv('DB_SSL'), FILTER_VALIDATE_BOOLEAN) || getenv('DB_SSL') === 'true';

// Check if we're connecting to TiDB Cloud
$isTiDB = (strpos($host, 'tidbcloud.com') !== false || strpos($host, 'tidb') !== false);

// Create connection with SSL support for TiDB Cloud
try {
    // Set connection timeout for remote connections
    if ($isTiDB || $host !== 'localhost') {
        ini_set('default_socket_timeout', 30);
    }
    
    // For TiDB Cloud, we need to use SSL
    if ($useSSL || $isTiDB) {
        // Create connection with SSL
        $conn = mysqli_init();
        
        // Set SSL options for TiDB Cloud
        if ($isTiDB) {
            // TiDB Cloud requires SSL but doesn't need certificate verification
            mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);
            mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
        }
        
        // Connect with port and SSL
        if (!mysqli_real_connect($conn, $host, $username, $password, $dbname, $port, NULL, MYSQLI_CLIENT_SSL)) {
            throw new Exception("Connection failed: " . mysqli_connect_error());
        }
    } else {
        // Regular connection without SSL
        if ($port != 3306) {
            // Connect with custom port
            $conn = new mysqli($host, $username, $password, $dbname, $port);
        } else {
            // Default connection
            $conn = new mysqli($host, $username, $password, $dbname);
        }
    }
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4 for proper character encoding
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    $errorMsg = "Database connection error: " . $e->getMessage();
    
    // Provide helpful error messages
    if ($isTiDB) {
        $errorMsg .= "\n\n⚠️  TiDB Cloud Connection Tips:\n";
        $errorMsg .= "- Verify your TiDB Cloud credentials in .env file\n";
        $errorMsg .= "- Check that your IP is whitelisted in TiDB Cloud dashboard\n";
        $errorMsg .= "- Ensure DB_SSL=true is set in .env\n";
        $errorMsg .= "- Verify DB_PORT=4000 is correct\n";
    } else if (strpos($e->getMessage(), 'getaddrinfo') !== false || 
               strpos($e->getMessage(), 'No address associated') !== false) {
        $errorMsg .= "\n\n⚠️  Cannot resolve hostname.\n";
        $errorMsg .= "Please check your DB_HOST in .env file.\n";
    }
    
    die($errorMsg);
}
