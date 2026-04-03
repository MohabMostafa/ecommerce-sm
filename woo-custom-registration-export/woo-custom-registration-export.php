<?php
/**
 * Plugin Name: WooCommerce Custom Registration & Export (Dynamic Builder)
 * Description: Dynamically add custom fields to WooCommerce registration via Dashboard and provides a CSV export.
 * Version: 2.0
 * Author: Antigravity
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * -------------------------------------------------------------------
 * PART 0: HELPER TO GET FIELDS
 * -------------------------------------------------------------------
 */
function wcre_get_custom_fields() {
    $fields = get_option( 'wcre_custom_fields', array() );
    if ( ! is_array( $fields ) ) {
        $fields = array();
    }
    return $fields;
}

/**
 * -------------------------------------------------------------------
 * PART 1: ADMIN PAGE (FIELD MANAGER & EXPORT)
 * -------------------------------------------------------------------
 */

// Add submenu page under WooCommerce
add_action( 'admin_menu', 'wcre_add_admin_menu' );
function wcre_add_admin_menu() {
    add_submenu_page(
        'woocommerce',
        __( 'Registration Fields', 'woocommerce' ),
        __( 'Registration Fields', 'woocommerce' ),
        'manage_woocommerce',
        'wcre-fields-manager',
        'wcre_admin_page_html'
    );
}

// Handle Admin Page Save Actions
add_action( 'admin_init', 'wcre_handle_admin_saves' );
function wcre_handle_admin_saves() {
    if ( isset( $_POST['wcre_save_fields_nonce'] ) && wp_verify_nonce( $_POST['wcre_save_fields_nonce'], 'wcre_save_fields' ) ) {
        if ( current_user_can( 'manage_woocommerce' ) ) {
            $raw_fields = isset( $_POST['wcre_fields'] ) ? $_POST['wcre_fields'] : array();
            $clean_fields = array();
            
            foreach ( $raw_fields as $index => $field ) {
                if ( empty( trim( $field['label'] ) ) ) continue;
                
                $id = 'wcre_' . sanitize_title_with_dashes( $field['label'] );
                // Ensure IDs are unique
                $original_id = $id;
                $counter = 1;
                while ( in_array_column( $clean_fields, 'id', $id ) ) {
                    $id = $original_id . '_' . $counter;
                    $counter++;
                }

                $clean_fields[] = array(
                    'id'       => $id,
                    'label'    => sanitize_text_field( $field['label'] ),
                    'type'     => sanitize_text_field( $field['type'] ),
                    'options'  => sanitize_text_field( $field['options'] ),
                    'required' => isset( $field['required'] ) && $field['required'] == '1' ? '1' : '0',
                );
            }
            update_option( 'wcre_custom_fields', $clean_fields );
            add_settings_error( 'wcre_messages', 'wcre_updated', __( 'Settings Saved.', 'woocommerce' ), 'updated' );
        }
    }
}

// Helper to check in_array associative
function in_array_column($array, $column_name, $value) {
    foreach ($array as $item) {
        if (isset($item[$column_name]) && $item[$column_name] === $value) return true;
    }
    return false;
}

// HTML for Admin Page
function wcre_admin_page_html() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    $fields = wcre_get_custom_fields();
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <?php settings_errors( 'wcre_messages' ); ?>
        
        <div style="display:flex; gap: 40px; margin-top:20px;">
            <!-- Column 1: Builder -->
            <div style="flex:2; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px;">
                <h2>1. Manage Custom Fields</h2>
                <p>Define custom fields that users must fill out during registration.</p>
                <form method="post" action="">
                    <?php wp_nonce_field( 'wcre_save_fields', 'wcre_save_fields_nonce' ); ?>
                    
                    <table class="wp-list-table widefat fixed striped" id="wcre-fields-table">
                        <thead>
                            <tr>
                                <th>Label Name</th>
                                <th>Field Type</th>
                                <th>Options (if Select)</th>
                                <th>Required?</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="wcre-fields-body">
                            <?php if ( empty( $fields ) ) : ?>
                                <tr class="wcre-empty-row"><td colspan="5">No custom fields defined yet.</td></tr>
                            <?php else : ?>
                                <?php foreach ( $fields as $index => $field ) : ?>
                                    <tr>
                                        <td><input type="text" name="wcre_fields[<?php echo $index; ?>][label]" value="<?php echo esc_attr( $field['label'] ); ?>" required /></td>
                                        <td>
                                            <select name="wcre_fields[<?php echo $index; ?>][type]">
                                                <option value="text" <?php selected( $field['type'], 'text' ); ?>>Text</option>
                                                <option value="textarea" <?php selected( $field['type'], 'textarea' ); ?>>Text Area</option>
                                                <option value="select" <?php selected( $field['type'], 'select' ); ?>>Select (Dropdown)</option>
                                                <option value="tel" <?php selected( $field['type'], 'tel' ); ?>>Phone / Tel</option>
                                                <option value="date" <?php selected( $field['type'], 'date' ); ?>>Date</option>
                                                <option value="number" <?php selected( $field['type'], 'number' ); ?>>Number</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="wcre_fields[<?php echo $index; ?>][options]" value="<?php echo esc_attr( $field['options'] ); ?>" placeholder="Comma separated..." /></td>
                                        <td><input type="checkbox" name="wcre_fields[<?php echo $index; ?>][required]" value="1" <?php checked( $field['required'], '1' ); ?> /></td>
                                        <td><button type="button" class="button remove-row">Remove</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <p style="margin-top:15px;">
                        <button type="button" id="wcre-add-row" class="button button-secondary">Add New Field</button>
                        <?php submit_button( 'Save Fields', 'primary', 'submit', false, ['style' => 'float:right;'] ); ?>
                    </p>
                </form>
            </div>
            
            <!-- Column 2: Exporter -->
            <div style="flex:1; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px;">
                <h2>2. Export Customers</h2>
                <p>Download an Excel/CSV spreadsheet of all customers, which automatically includes all fields defined here.</p>
                <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
                    <input type="hidden" name="action" value="wcre_export_customers">
                    <?php submit_button( 'Download CSV', 'primary', 'download_csv' ); ?>
                </form>
            </div>
        </div>
    </div>

    <!-- JS for Repeater -->
    <script>
    jQuery(document).ready(function($) {
        var rowCount = <?php echo count($fields); ?>;
        $('#wcre-add-row').click(function() {
            $('.wcre-empty-row').remove();
            var html = '<tr>' +
                '<td><input type="text" name="wcre_fields[' + rowCount + '][label]" value="" required placeholder="e.g. Tax ID" /></td>' +
                '<td>' +
                    '<select name="wcre_fields[' + rowCount + '][type]">' +
                        '<option value="text">Text</option>' +
                        '<option value="textarea">Text Area</option>' +
                        '<option value="select">Select (Dropdown)</option>' +
                        '<option value="tel">Phone / Tel</option>' +
                        '<option value="date">Date</option>' +
                        '<option value="number">Number</option>' +
                    '</select>' +
                '</td>' +
                '<td><input type="text" name="wcre_fields[' + rowCount + '][options]" value="" placeholder="Comma separated..." /></td>' +
                '<td><input type="checkbox" name="wcre_fields[' + rowCount + '][required]" value="1" /></td>' +
                '<td><button type="button" class="button remove-row">Remove</button></td>' +
            '</tr>';
            $('#wcre-fields-body').append(html);
            rowCount++;
        });

        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
        });
    });
    </script>
    <?php
}


/**
 * -------------------------------------------------------------------
 * PART 2: DYNAMIC REGISTRATION & CHECKOUT FIELDS
 * -------------------------------------------------------------------
 */

// 2A. ADD TO MAIN CHECKOUT BILLING FORM (For all users)
add_filter( 'woocommerce_checkout_fields' , 'wcre_add_checkout_fields' );
function wcre_add_checkout_fields( $fields ) {
    $custom_fields = wcre_get_custom_fields();
    foreach ( $custom_fields as $f ) {
        $fields['billing'][$f['id']] = array(
            'type'        => $f['type'],
            'label'       => $f['label'],
            'required'    => $f['required'] == '1',
            'class'       => array('form-row-wide'),
            'clear'       => true
        );
        if ( $f['type'] === 'select' ) {
            $options = explode( ',', $f['options'] );
            $formatted_opts = array('' => __( 'Select an option', 'woocommerce' ));
            foreach ( $options as $opt ) {
                $opt = trim( $opt );
                if ( !empty($opt) ) {
                    $formatted_opts[$opt] = $opt;
                }
            }
            $fields['billing'][$f['id']]['options'] = $formatted_opts;
        }
    }
    return $fields;
}

// 2B. SAVE CHECKOUT DATA TO USER META
add_action( 'woocommerce_checkout_update_user_meta', 'wcre_save_checkout_fields_to_user', 10, 2 );
function wcre_save_checkout_fields_to_user( $customer_id, $posted ) {
    $custom_fields = wcre_get_custom_fields();
    foreach ( $custom_fields as $f ) {
        if ( isset( $posted[$f['id']] ) ) {
            $val = sanitize_textarea_field( wp_unslash( $posted[$f['id']] ) );
            update_user_meta( $customer_id, $f['id'], $val );
        }
    }
}

// 2C. ADD TO STANDARD "MY ACCOUNT" REGISTRATION FORM
add_action( 'woocommerce_register_form', 'wcre_render_registration_fields' );
function wcre_render_registration_fields() {
    $fields = wcre_get_custom_fields();
    
    foreach ( $fields as $field ) {
        $req_html = $field['required'] == '1' ? ' <span class="required">*</span>' : '';
        $value = isset( $_POST[$field['id']] ) ? esc_html( wp_unslash( $_POST[$field['id']] ) ) : '';
        
        echo '<p class="form-row form-row-wide">';
        echo '<label for="' . esc_attr( $field['id'] ) . '">' . esc_html( $field['label'] ) . $req_html . '</label>';
        
        if ( $field['type'] === 'textarea' ) {
            echo '<textarea name="' . esc_attr( $field['id'] ) . '" id="' . esc_attr( $field['id'] ) . '" class="input-text" rows="3">' . $value . '</textarea>';
        } 
        elseif ( $field['type'] === 'select' ) {
            $options = explode( ',', $field['options'] );
            echo '<select name="' . esc_attr( $field['id'] ) . '" id="' . esc_attr( $field['id'] ) . '" class="input-text">';
            echo '<option value="">' . __( 'Select an option', 'woocommerce' ) . '</option>';
            foreach ( $options as $opt ) {
                $opt = trim( $opt );
                $selected = ( $value === $opt ) ? 'selected="selected"' : '';
                echo '<option value="' . esc_attr( $opt ) . '" ' . $selected . '>' . esc_html( $opt ) . '</option>';
            }
            echo '</select>';
        } 
        else { 
            // text, tel, date, number
            echo '<input type="' . esc_attr( $field['type'] ) . '" class="input-text" name="' . esc_attr( $field['id'] ) . '" id="' . esc_attr( $field['id'] ) . '" value="' . esc_attr( $value ) . '" />';
        }
        
        echo '</p>';
    }
}

// 2D. VALIDATE STANDARD REGISTRATION FORM
add_action( 'woocommerce_register_post', 'wcre_validate_dynamic_fields', 10, 3 );
function wcre_validate_dynamic_fields( $username, $email, $validation_errors ) {
    $fields = wcre_get_custom_fields();
    foreach ( $fields as $field ) {
        if ( $field['required'] == '1' ) {
            if ( ! isset( $_POST[$field['id']] ) || empty( trim( $_POST[$field['id']] ) ) ) {
                $validation_errors->add( 
                    $field['id'] . '_error', 
                    sprintf( __( '<strong>Error</strong>: %s is required.', 'woocommerce' ), esc_html( $field['label'] ) ) 
                );
            }
        }
    }
}

// 2E. SAVE FROM STANDARD REGISTRATION FORM
add_action( 'woocommerce_created_customer', 'wcre_save_dynamic_fields', 10, 1 );
function wcre_save_dynamic_fields( $customer_id ) {
    $fields = wcre_get_custom_fields();
    foreach ( $fields as $field ) {
        if ( isset( $_POST[$field['id']] ) ) {
            $val = sanitize_textarea_field( wp_unslash( $_POST[$field['id']] ) );
            update_user_meta( $customer_id, $field['id'], $val );
        }
    }
}

/**
 * -------------------------------------------------------------------
 * PART 3: DYNAMIC ADMIN CSV EXPORT
 * -------------------------------------------------------------------
 */

add_action( 'admin_post_wcre_export_customers', 'wcre_handle_dynamic_export_request' );
function wcre_handle_dynamic_export_request() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( 'Unauthorized user' );
    }

    $fields = wcre_get_custom_fields();

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="customers_export_' . date("Y-m-d") . '.csv"' );

    $output = fopen( 'php://output', 'w' );
    
    // Core headers output stream
    $headers = array( 
        'ID', 'Email', 'Registration Date', 
        'First Name', 'Last Name', 'Phone Number', 
        'Billing Address 1', 'Billing Address 2', 'Billing City', 'Billing State', 'Billing Postcode', 'Billing Country',
        'Shipping First Name', 'Shipping Last Name', 'Shipping Address 1', 'Shipping Address 2', 'Shipping City', 'Shipping State', 'Shipping Postcode', 'Shipping Country'
    );
    
    // Add dynamic headers
    foreach ( $fields as $f ) {
        $headers[] = $f['label'] . ' (Custom)';
    }

    fputcsv( $output, $headers );

    // Fetch customers
    $args = array(
        'role'    => 'customer',
        'orderby' => 'ID',
        'order'   => 'ASC',
    );
    $users = get_users( $args );

    foreach ( $users as $user ) {
        $user_id = $user->ID;
        $row = array(
            $user_id,
            $user->user_email,
            $user->user_registered,
            get_user_meta( $user_id, 'billing_first_name', true ) ?: get_user_meta( $user_id, 'first_name', true ),
            get_user_meta( $user_id, 'billing_last_name', true ) ?: get_user_meta( $user_id, 'last_name', true ),
            get_user_meta( $user_id, 'billing_phone', true ),
            get_user_meta( $user_id, 'billing_address_1', true ),
            get_user_meta( $user_id, 'billing_address_2', true ),
            get_user_meta( $user_id, 'billing_city', true ),
            get_user_meta( $user_id, 'billing_state', true ),
            get_user_meta( $user_id, 'billing_postcode', true ),
            get_user_meta( $user_id, 'billing_country', true ),
            get_user_meta( $user_id, 'shipping_first_name', true ),
            get_user_meta( $user_id, 'shipping_last_name', true ),
            get_user_meta( $user_id, 'shipping_address_1', true ),
            get_user_meta( $user_id, 'shipping_address_2', true ),
            get_user_meta( $user_id, 'shipping_city', true ),
            get_user_meta( $user_id, 'shipping_state', true ),
            get_user_meta( $user_id, 'shipping_postcode', true ),
            get_user_meta( $user_id, 'shipping_country', true ),
        );

        // Fetch dynamic meta data columns
        foreach ( $fields as $f ) {
            $meta_val = get_user_meta( $user_id, $f['id'], true );
            $row[] = $meta_val;
        }

        fputcsv( $output, $row );
    }

    fclose( $output );
    exit;
}

/**
 * -------------------------------------------------------------------
 * PART 4: CHECKOUT GATE (FORCE LOGIN)
 * -------------------------------------------------------------------
 */
add_action( 'template_redirect', 'wcre_enforce_checkout_login_gate' );
function wcre_enforce_checkout_login_gate() {
    if ( is_checkout() && ! is_user_logged_in() && ! is_wc_endpoint_url( 'order-pay' ) && ! is_wc_endpoint_url( 'order-received' ) ) {
        wc_add_notice( __( 'Please sign in or register an account to place your order.', 'woocommerce' ), 'notice' );
        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }
}

/**
 * -------------------------------------------------------------------
 * PART 5: CORE REGISTRATION FORM OVERRIDE (Billing Fields)
 * -------------------------------------------------------------------
 */
// Render them *before* the dynamic fields
add_action( 'woocommerce_register_form_start', 'wcre_render_core_registration_fields', 5 );
function wcre_render_core_registration_fields() {
    ?>
    <p class="form-row form-row-first">
        <label for="reg_billing_first_name"><?php _e( 'First Name', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_first_name" id="reg_billing_first_name" value="<?php if ( ! empty( $_POST['billing_first_name'] ) ) esc_attr_e( wp_unslash( $_POST['billing_first_name'] ) ); ?>" required />
    </p>
    <p class="form-row form-row-last">
        <label for="reg_billing_last_name"><?php _e( 'Last Name', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_last_name" id="reg_billing_last_name" value="<?php if ( ! empty( $_POST['billing_last_name'] ) ) esc_attr_e( wp_unslash( $_POST['billing_last_name'] ) ); ?>" required />
    </p>
    <div class="clear"></div>
    <p class="form-row form-row-wide">
        <label for="reg_billing_address_1"><?php _e( 'Detailed Address', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_address_1" id="reg_billing_address_1" value="<?php if ( ! empty( $_POST['billing_address_1'] ) ) esc_attr_e( wp_unslash( $_POST['billing_address_1'] ) ); ?>" required />
    </p>
    <?php
}

// Validate Core
add_action( 'woocommerce_register_post', 'wcre_validate_core_registration_fields', 5, 3 );
function wcre_validate_core_registration_fields( $username, $email, $validation_errors ) {
    if ( isset( $_POST['billing_first_name'] ) && empty( trim($_POST['billing_first_name']) ) ) {
        $validation_errors->add( 'billing_first_name_error', __( '<strong>Error</strong>: First name is required.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_last_name'] ) && empty( trim($_POST['billing_last_name']) ) ) {
        $validation_errors->add( 'billing_last_name_error', __( '<strong>Error</strong>: Last name is required.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_address_1'] ) && empty( trim($_POST['billing_address_1']) ) ) {
        $validation_errors->add( 'billing_address_1_error', __( '<strong>Error</strong>: Detailed address is required.', 'woocommerce' ) );
    }
}

// Save Core
add_action( 'woocommerce_created_customer', 'wcre_save_core_registration_fields', 5, 1 );
function wcre_save_core_registration_fields( $customer_id ) {
    if ( isset( $_POST['billing_first_name'] ) ) {
        update_user_meta( $customer_id, 'first_name', sanitize_text_field( wp_unslash($_POST['billing_first_name']) ) );
        update_user_meta( $customer_id, 'billing_first_name', sanitize_text_field( wp_unslash($_POST['billing_first_name']) ) );
    }
    if ( isset( $_POST['billing_last_name'] ) ) {
        update_user_meta( $customer_id, 'last_name', sanitize_text_field( wp_unslash($_POST['billing_last_name']) ) );
        update_user_meta( $customer_id, 'billing_last_name', sanitize_text_field( wp_unslash($_POST['billing_last_name']) ) );
    }
    if ( isset( $_POST['billing_address_1'] ) ) {
        update_user_meta( $customer_id, 'billing_address_1', sanitize_text_field( wp_unslash($_POST['billing_address_1']) ) );
    }
}

/**
 * -------------------------------------------------------------------
 * PART 6: SPLIT MOBILE PHONE WITH VALIDATION
 * -------------------------------------------------------------------
 */

// Hide default phone field via CSS
add_action( 'wp_head', 'wcre_hide_default_phone_css' );
function wcre_hide_default_phone_css() {
    echo '<style>.wcre-hidden { display: none !important; }</style>';
}

function wcre_get_country_dial_codes() {
    return array(
        '+1'   => 'USA/Canada (+1)',
        '+7'   => 'Russia (+7)',
        '+20'  => 'Egypt (+20)',
        '+27'  => 'South Africa (+27)',
        '+31'  => 'Netherlands (+31)',
        '+33'  => 'France (+33)',
        '+34'  => 'Spain (+34)',
        '+39'  => 'Italy (+39)',
        '+41'  => 'Switzerland (+41)',
        '+44'  => 'UK (+44)',
        '+46'  => 'Sweden (+46)',
        '+49'  => 'Germany (+49)',
        '+52'  => 'Mexico (+52)',
        '+55'  => 'Brazil (+55)',
        '+60'  => 'Malaysia (+60)',
        '+61'  => 'Australia (+61)',
        '+62'  => 'Indonesia (+62)',
        '+64'  => 'New Zealand (+64)',
        '+65'  => 'Singapore (+65)',
        '+81'  => 'Japan (+81)',
        '+86'  => 'China (+86)',
        '+90'  => 'Turkey (+90)',
        '+91'  => 'India (+91)',
        '+212' => 'Morocco (+212)',
        '+213' => 'Algeria (+213)',
        '+216' => 'Tunisia (+216)',
        '+962' => 'Jordan (+962)',
        '+965' => 'Kuwait (+965)',
        '+966' => 'Saudi Arabia (+966)',
        '+968' => 'Oman (+968)',
        '+971' => 'UAE (+971)',
        '+973' => 'Bahrain (+973)',
        '+974' => 'Qatar (+974)',
    );
}

// Phone validator (7 to 15 digits strictly)
function wcre_validate_phone_number($number) {
    return preg_match('/^[0-9]{7,15}$/', trim($number));
}

// 6A. Checkout Side Injection
add_filter( 'woocommerce_checkout_fields', 'wcre_split_phone_checkout_fields', 9999 );
function wcre_split_phone_checkout_fields( $fields ) {
    // Hide standard billing phone
    if ( isset( $fields['billing']['billing_phone'] ) ) {
        $fields['billing']['billing_phone']['required'] = false;
        $fields['billing']['billing_phone']['class'] = array('wcre-hidden'); 
    }

    $countries = wcre_get_country_dial_codes();

    $fields['billing']['wcre_phone_code'] = array(
        'type'        => 'select',
        'label'       => __( 'Country Code', 'woocommerce' ),
        'required'    => true,
        'class'       => array( 'form-row-first', 'update_totals_on_change' ),
        'input_class' => array( 'wc-enhanced-select' ), // Searchable dropdown
        'options'     => array_merge(array('' => 'Select Code'), $countries),
        'priority'    => 90,
    );

    $fields['billing']['wcre_phone_number'] = array(
        'type'        => 'tel',
        'label'       => __( 'Mobile Phone Number (Numbers only)', 'woocommerce' ),
        'required'    => true,
        'class'       => array( 'form-row-last' ),
        'priority'    => 91,
    );
    
    return $fields;
}

// 6B. Checkout Validation
add_action( 'woocommerce_after_checkout_validation', 'wcre_validate_split_phone_checkout', 10, 2 );
function wcre_validate_split_phone_checkout( $data, $errors ) {
    if ( isset( $_POST['wcre_phone_number'] ) ) {
        if ( ! wcre_validate_phone_number( $_POST['wcre_phone_number'] ) ) {
            $errors->add( 'validation', __( '<strong>Error</strong>: The mobile phone number must be between 7 and 15 digits (numbers only, no spaces or dashes).', 'woocommerce' ) );
        }
    }
}

// 6C. Registration Side Injection
add_action( 'woocommerce_register_form_start', 'wcre_render_split_phone_registration_fields', 10 );
function wcre_render_split_phone_registration_fields() {
    $countries = wcre_get_country_dial_codes();
    ?>
    <p class="form-row form-row-first">
        <label for="reg_wcre_phone_code"><?php _e( 'Country Code', 'woocommerce' ); ?> <span class="required">*</span></label>
        <select name="wcre_phone_code" id="reg_wcre_phone_code" class="wc-enhanced-select" required>
            <option value=""><?php _e('Select Code', 'woocommerce'); ?></option>
            <?php foreach($countries as $code => $label): ?>
                <option value="<?php echo esc_attr($code); ?>" <?php selected(isset($_POST['wcre_phone_code']) ? $_POST['wcre_phone_code'] : '', $code); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p class="form-row form-row-last">
        <label for="reg_wcre_phone_number"><?php _e( 'Mobile Phone Number', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="tel" class="input-text" name="wcre_phone_number" id="reg_wcre_phone_number" placeholder="Numbers only" value="<?php if ( ! empty( $_POST['wcre_phone_number'] ) ) esc_attr_e( wp_unslash( $_POST['wcre_phone_number'] ) ); ?>" required />
    </p>
    <div class="clear"></div>
    <?php
    wp_enqueue_script( 'selectWoo' );
    wp_enqueue_style( 'select2' );
    wc_enqueue_js( "jQuery('#reg_wcre_phone_code').selectWoo();" );
}

// 6D. Registration Validation
add_action( 'woocommerce_register_post', 'wcre_validate_split_phone_registration', 10, 3 );
function wcre_validate_split_phone_registration( $username, $email, $validation_errors ) {
    if ( isset( $_POST['wcre_phone_number'] ) ) {
        if ( ! wcre_validate_phone_number( $_POST['wcre_phone_number'] ) ) {
            $validation_errors->add( 'wcre_phone_number_error', __( '<strong>Error</strong>: The mobile phone number must be between 7 and 15 digits (numbers only).', 'woocommerce' ) );
        }
    }
}

// 6E. Phone Combination Logic (Syncs to Standard WooCommerce Billing Phone)
add_action( 'woocommerce_checkout_update_order_meta', 'wcre_combine_phone_on_checkout', 10, 1 );
function wcre_combine_phone_on_checkout( $order_id ) {
    if ( ! empty( $_POST['wcre_phone_code'] ) && ! empty( $_POST['wcre_phone_number'] ) ) {
        $combined = sanitize_text_field( $_POST['wcre_phone_code'] . trim($_POST['wcre_phone_number']) );
        $order = wc_get_order( $order_id );
        $order->set_billing_phone( $combined );
        $order->save();
        update_user_meta( $order->get_customer_id(), 'billing_phone', $combined );
    }
}

add_action( 'woocommerce_created_customer', 'wcre_combine_phone_on_registration', 10, 1 );
function wcre_combine_phone_on_registration( $customer_id ) {
    if ( ! empty( $_POST['wcre_phone_code'] ) && ! empty( $_POST['wcre_phone_number'] ) ) {
        $combined = sanitize_text_field( $_POST['wcre_phone_code'] . trim($_POST['wcre_phone_number']) );
        update_user_meta( $customer_id, 'billing_phone', $combined );
    }
}
