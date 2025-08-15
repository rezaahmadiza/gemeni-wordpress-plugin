<?php
/**
 * Plugin Name:       پنل گفتگوی Gemini
 * Plugin URI:        https://example.com/gemini-chat-plugin
 * Description:       یک پنل گفتگوی مدرن با استفاده از Google Gemini API.
 * Version:           1.0.8
 * Author:            Your Name
 * Author URI:        https://example.com
 * License:           GPLv2 or later
 * Text Domain:       gemini-chat-plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

// Including settings file and data management
require_once plugin_dir_path(__FILE__) . 'includes/settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/data-manager.php';

// Enqueue scripts and styles only on pages with the shortcode
function gemini_chat_enqueue_scripts() {
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'gemini_chat')) {
        wp_register_style('gemini-chat-tailwind', 'https://cdn.tailwindcss.com', array(), '3.0.0');
        wp_enqueue_style('gemini-chat-tailwind');

        wp_register_style('gemini-chat-style', plugin_dir_url(__FILE__) . 'public/css/style.css', array(), '1.0.0');
        wp_enqueue_style('gemini-chat-style');

        wp_register_script('gemini-chat-front-js', plugin_dir_url(__FILE__) . 'public/js/front.js', array('jquery'), '1.0.8', true);
        wp_enqueue_script('gemini-chat-front-js');
        
        $options = get_option('gemini_chat_options');
        $pre_prompt = isset($options['pre_prompt']) ? $options['pre_prompt'] : '';
        $default_model = isset($options['default_model']) ? $options['default_model'] : 'gemini-2.5-flash-lite';

        wp_localize_script('gemini-chat-front-js', 'geminiChatSettings', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gemini_chat_nonce'),
            'pre_prompt' => $pre_prompt,
            'default_model' => $default_model,
        ));
    }
}
add_action('wp_enqueue_scripts', 'gemini_chat_enqueue_scripts');

// Shortcode to display chat panel
function gemini_chat_shortcode() {
    ob_start();
    $options = get_option('gemini_chat_options');
    $default_model = isset($options['default_model']) ? $options['default_model'] : 'gemini-2.5-flash-lite';
    $models = array(
        'gemini-1.5-pro' => 'Gemini 1.5 Pro',
        'gemini-1.5-flash' => 'Gemini 1.5 Flash',
        'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash Lite',
        'imagen-3.0-generate-002' => 'Image Generation'
    );
    if (!isset($models[$default_model])) {
        $models[$default_model] = $default_model;
    }
    ?>
    <div class="gemini-chat-container flex flex-col h-screen max-h-[90vh] bg-white rounded-3xl shadow-xl overflow-hidden">
        <header class="chat-header p-6 border-b border-gray-200 flex justify-between items-center bg-gray-50">
            <h1 id="welcome-message" class="text-xl font-bold text-gray-900"></h1>
            <div class="flex items-center gap-4">
                <select id="model-select" class="p-2 border border-gray-300 rounded-lg">
                    <?php foreach ($models as $value => $label): ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($default_model, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button id="clear-chat-btn" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-full text-sm font-semibold transition-colors hover:bg-gray-300">
                    پاک‌کردن
                </button>
            </div>
        </header>
        <main id="chat-window" class="chat-window flex-grow p-6 overflow-y-auto flex flex-col gap-4"></main>

        <!-- The form to be displayed after the first message -->
        <div id="user-form-container" class="chat-footer p-6 border-t border-gray-200 bg-gray-50 hidden">
            <h3 class="text-center text-lg font-bold mb-4">برای ادامه گفتگو، لطفاً اطلاعات خود را وارد کنید:</h3>
            <form id="user-info-form" class="flex flex-col gap-4">
                <input type="text" id="user-name" name="name" placeholder="نام" required class="p-3 rounded-xl border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-blue-500">
                <input type="text" id="user-family" name="family_name" placeholder="نام خانوادگی" required class="p-3 rounded-xl border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-blue-500">
                <input type="tel" id="user-phone" name="phone" placeholder="تلفن (اختیاری)" class="p-3 rounded-xl border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit" id="form-submit-btn" class="send-button px-6 py-3">
                    ثبت و ادامه گفتگو
                </button>
            </form>
        </div>

        <!-- The main chat input area -->
        <footer id="chat-input-area" class="chat-footer p-6 border-t border-gray-200 bg-gray-50">
            <div id="quick-prompts" class="quick-prompts"></div>
            <div class="message-input-container flex gap-4 items-end">
                <textarea id="message-input" placeholder="پیام خود را بنویسید..." rows="1" class="placeholder-gray-400 p-3 rounded-xl border border-gray-300 w-full resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                <button id="send-button" class="send-button px-6 py-3">
                    ارسال
                </button>
            </div>
        </footer>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('gemini_chat', 'gemini_chat_shortcode');

// New AJAX endpoint for API communication
function gemini_chat_handle_request() {
    check_ajax_referer('gemini_chat_nonce', 'security');

    $options = get_option('gemini_chat_options');
    $api_key = isset($options['api_key']) ? $options['api_key'] : '';
    $pre_prompt = isset($options['pre_prompt']) ? $options['pre_prompt'] : '';

    if (empty($api_key)) {
        wp_send_json_error('API Key is not set in plugin settings.');
        return;
    }

    $user_message = isset($_POST['message']) ? sanitize_text_field($_POST['message']) : '';
    $model_name = isset($_POST['model']) ? sanitize_text_field($_POST['model']) : 'gemini-2.5-flash-lite';
    
    if (empty($user_message)) {
        wp_send_json_error('Message cannot be empty.');
        return;
    }

    $is_image_model = ($model_name == 'imagen-3.0-generate-002');
    
    $payload_contents = array();
    if (!empty($pre_prompt)) {
        $payload_contents[] = array('role' => 'user', 'parts' => array(array('text' => $pre_prompt)));
        $payload_contents[] = array('role' => 'model', 'parts' => array(array('text' => 'Ok.')));
    }
    $payload_contents[] = array('role' => 'user', 'parts' => array(array('text' => $user_message)));

    $apiUrl = '';
    $payload = array();

    if ($is_image_model) {
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model_name}:predict?key={$api_key}";
        $payload = array(
            'instances' => array('prompt' => $user_message),
            'parameters' => array('sampleCount' => 1)
        );
    } else {
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model_name}:generateContent?key={$api_key}";
        $payload = array(
            'contents' => $payload_contents,
        );
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    $response = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($http_status === 200) {
        wp_send_json_success(json_decode($response));
    } else {
        error_log("Gemini Chat API Error - HTTP Status: {$http_status}, cURL Error: {$curl_error}, Response: {$response}");
        wp_send_json_error('API returned an error. Check logs for details.');
    }
}
add_action('wp_ajax_gemini_chat_request', 'gemini_chat_handle_request');
add_action('wp_ajax_nopriv_gemini_chat_request', 'gemini_chat_handle_request');

// New AJAX endpoint for saving user data
function gemini_chat_save_user_data() {
    check_ajax_referer('gemini_chat_nonce', 'security');

    $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
    $family_name = isset($_POST['family_name']) ? sanitize_text_field($_POST['family_name']) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';

    if (empty($name) || empty($family_name)) {
        wp_send_json_error('Name and Family Name are required.');
        return;
    }

    $existing_data = get_option('gemini_chat_users', []);
    $new_user_data = [
        'name' => $name,
        'family_name' => $family_name,
        'phone' => $phone,
        'timestamp' => current_time('mysql'),
    ];
    $existing_data[] = $new_user_data;
    update_option('gemini_chat_users', $existing_data);

    wp_send_json_success('User data saved successfully.');
}
add_action('wp_ajax_gemini_chat_save_user_data', 'gemini_chat_save_user_data');
add_action('wp_ajax_nopriv_gemini_chat_save_user_data', 'gemini_chat_save_user_data');
