<?php
// فایل تنظیمات افزونه برای مدیریت کلید API و سایر تنظیمات

// اضافه کردن منوی تنظیمات
function gemini_chat_add_admin_menu() {
    add_options_page(
        'Gemini Chat Settings',
        'Gemini Chat',
        'manage_options',
        'gemini-chat',
        'gemini_chat_settings_page'
    );
}
add_action('admin_menu', 'gemini_chat_add_admin_menu');

// ایجاد صفحه تنظیمات
function gemini_chat_settings_page() {
    ?>
    <div class="wrap">
        <h1>تنظیمات افزونه Gemini Chat</h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('gemini_chat_options_group');
            do_settings_sections('gemini-chat');
            submit_button();
            ?>
        </form>
        
        <hr class="my-8">
        
        <h2>مدیریت اطلاعات کاربران</h2>
        <p>در اینجا می‌توانید اطلاعات کاربران ثبت‌شده را مشاهده و دانلود کنید.</p>
        
        <?php
        $users = get_option('gemini_chat_users', []);
        if (!empty($users)):
        ?>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>نام خانوادگی</th>
                        <th>تلفن</th>
                        <th>تاریخ و زمان ثبت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo esc_html($user['name']); ?></td>
                            <td><?php echo esc_html($user['family_name']); ?></td>
                            <td><?php echo esc_html($user['phone']); ?></td>
                            <td><?php echo esc_html($user['timestamp']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="mt-4">
                <a href="<?php echo esc_url(add_query_arg(['action' => 'gemini_chat_export_users_csv', 'nonce' => wp_create_nonce('gemini_chat_export_nonce')], admin_url('admin.php'))); ?>" class="button button-primary">
                    دانلود CSV
                </a>
            </p>
        <?php else: ?>
            <p>هنوز اطلاعاتی از کاربران ثبت نشده است.</p>
        <?php endif; ?>
    </div>
    <?php
}

// ثبت تنظیمات
function gemini_chat_settings_init() {
    register_setting(
        'gemini_chat_options_group',
        'gemini_chat_options',
        'gemini_chat_options_validate'
    );

    add_settings_section(
        'gemini_chat_main_section',
        'تنظیمات اصلی',
        'gemini_chat_main_section_callback',
        'gemini-chat'
    );

    // فیلد کلید API
    add_settings_field(
        'gemini_chat_api_key',
        'کلید API Gemini',
        'gemini_chat_api_key_callback',
        'gemini-chat',
        'gemini_chat_main_section'
    );

    // فیلد پرامپت اولیه
    add_settings_field(
        'gemini_chat_pre_prompt',
        'پرامپت اولیه (System Prompt)',
        'gemini_chat_pre_prompt_callback',
        'gemini-chat',
        'gemini_chat_main_section'
    );
    
    // فیلد مدل پیش‌فرض
    add_settings_field(
        'gemini_chat_default_model',
        'مدل پیش‌فرض',
        'gemini_chat_default_model_callback',
        'gemini-chat',
        'gemini_chat_main_section'
    );
}
add_action('admin_init', 'gemini_chat_settings_init');

// Callbacks
function gemini_chat_main_section_callback() {
    echo '<p>لطفا کلید API و سایر تنظیمات را وارد کنید.</p>';
}

function gemini_chat_api_key_callback() {
    $options = get_option('gemini_chat_options');
    $api_key = isset($options['api_key']) ? $options['api_key'] : '';
    echo '<input type="text" id="gemini_chat_api_key" name="gemini_chat_options[api_key]" value="' . esc_attr($api_key) . '" class="regular-text">';
    echo '<p class="description">کلید API خود را از Google AI Studio وارد کنید.</p>';
}

function gemini_chat_pre_prompt_callback() {
    $options = get_option('gemini_chat_options');
    $pre_prompt = isset($options['pre_prompt']) ? $options['pre_prompt'] : '';
    echo '<textarea id="gemini_chat_pre_prompt" name="gemini_chat_options[pre_prompt]" rows="5" class="large-text code">' . esc_textarea($pre_prompt) . '</textarea>';
    echo '<p class="description">این پرامپت در ابتدای هر مکالمه برای تعریف شخصیت یا دستورالعمل به مدل ارسال می‌شود.</p>';
}

function gemini_chat_default_model_callback() {
    $options = get_option('gemini_chat_options');
    $default_model = isset($options['default_model']) ? $options['default_model'] : 'gemini-2.5-flash-lite';
    ?>
    <input type="text" id="gemini_chat_default_model" name="gemini_chat_options[default_model]" value="<?php echo esc_attr($default_model); ?>" class="regular-text">
    <p class="description">نام مدل پیش‌فرض را از Google AI Studio وارد کنید. (مانند gemini-2.5-flash-lite)</p>
    <?php
}

// اعتبارسنجی داده‌ها
function gemini_chat_options_validate($input) {
    $new_input = array();
    $new_input['api_key'] = sanitize_text_field($input['api_key']);
    $new_input['pre_prompt'] = sanitize_textarea_field($input['pre_prompt']);
    $new_input['default_model'] = sanitize_text_field($input['default_model']);
    return $new_input;
}
