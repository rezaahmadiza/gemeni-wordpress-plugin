<?php
// Handles user data management and export.

if (!defined('ABSPATH')) {
    exit;
}

// Function to get all user data
function gemini_chat_get_users() {
    return get_option('gemini_chat_users', []);
}

// AJAX handler for CSV export
function gemini_chat_export_users_csv() {
    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'gemini_chat_export_nonce')) {
        wp_die('Security check failed.');
    }
    
    if (!current_user_can('manage_options')) {
        wp_die('You do not have sufficient permissions to access this page.');
    }

    $users = gemini_chat_get_users();
    if (empty($users)) {
        wp_die('No user data to export.');
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=gemini-chat-users-' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // Headers
    fputcsv($output, ['Name', 'Family Name', 'Phone', 'Timestamp']);

    // Data
    foreach ($users as $user) {
        fputcsv($output, [
            $user['name'],
            $user['family_name'],
            $user['phone'],
            $user['timestamp']
        ]);
    }

    fclose($output);
    exit;
}
add_action('admin_init', 'gemini_chat_export_users_csv');
