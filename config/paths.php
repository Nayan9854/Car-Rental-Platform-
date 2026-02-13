<?php
/**
 * Path Configuration
 * Helper functions for generating URLs and paths
 */

// Get base URL (works for both root and subdirectory installations)
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);
    
    // If in root, return just /
    if ($path === '/' || $path === '\\') {
        return '/';
    }
    
    return $path . '/';
}

// Base path for the application
define('BASE_PATH', getBaseUrl());

// Helper function to generate URLs
function url($path = '') {
    $base = BASE_PATH;
    if ($base === '/') {
        return '/' . ltrim($path, '/');
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
