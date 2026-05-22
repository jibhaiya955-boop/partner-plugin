<?php
/**
 * Zoho CRM lead sync support.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class PPM_Zoho_Sync
 */
class PPM_Zoho_Sync {

    /** Initialize hooks. */
    public function init() {
        add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
        add_action( 'save_post_partner_lead', array( $this, 'save_lead_meta' ), 10, 3 );
        add_action( 'admin_notices', array( $this, 'admin_notice' ) );
    }

    /** Register lead meta boxes. */
    public function register_meta_boxes() {
        add_meta_box(
            'ppm_lead_zoho_details',
            __( 'Opportunity & Zoho Details', 'partner-portal-manager' ),
            array( $this, 'render_zoho_meta_box' ),
            'partner_lead',
            'normal',
            'high'
        );
        add_meta_box(
            'ppm_lead_internal_details',
            __( 'Internal Details', 'partner-portal-manager' ),
            array( $this, 'render_internal_meta_box' ),
            'partner_lead',
            'side',
            'default'
        );
    }

    /** Render the Zoho lead details admin meta box. */
    public function render_zoho_meta_box( $post ) {
        wp_nonce_field( 'ppm_save_lead_meta', 'ppm_lead_meta_nonce' );

        $values = array(
            'ppm_first_name'      => get_post_meta( $post->ID, 'ppm_first_name', true ),
            'ppm_last_name'       => get_post_meta( $post->ID, 'ppm_last_name', true ),
            'ppm_email'           => get_post_meta( $post->ID, 'ppm_email', true ),
            'ppm_phone'           => get_post_meta( $post->ID, 'ppm_phone', true ),
            'ppm_industry'        => get_post_meta( $post->ID, 'ppm_industry', true ),
            'ppm_revenue_amount'  => get_post_meta( $post->ID, 'ppm_revenue_amount', true ),
            'ppm_missing_lead_type' => get_post_meta( $post->ID, 'ppm_missing_lead_type', true ),
            'ppm_lead_source'     => get_post_meta( $post->ID, 'ppm_lead_source', true ),
            'ppm_business_unit'   => get_post_meta( $post->ID, 'ppm_business_unit', true ),
            'ppm_countries'       => get_post_meta( $post->ID, 'ppm_countries', true ),
            'ppm_currency'        => get_post_meta( $post->ID, 'ppm_currency', true ),
            'ppm_lead_status'     => get_post_meta( $post->ID, 'ppm_lead_status', true ) ?: 'new',
            'ppm_notes'           => get_post_meta( $post->ID, 'ppm_notes', true ),
            'zoho_sync_status'    => get_post_meta( $post->ID, 'zoho_sync_status', true ),
            'zoho_lead_id'        => get_post_meta( $post->ID, 'zoho_lead_id', true ),
            'zoho_sync_date'      => get_post_meta( $post->ID, 'zoho_sync_date', true ),
        );

        $contact_name = get_post_meta( $post->ID, 'ppm_contact_name', true );
        if ( empty( $values['ppm_first_name'] ) && empty( $values['ppm_last_name'] ) && ! empty( $contact_name ) ) {
            $parts = preg_split( '/\s+/', trim( $contact_name ), 2 );
            $values['ppm_first_name'] = $parts[0] ?? '';
            $values['ppm_last_name'] = $parts[1] ?? '';
        }

        $statuses = array(
            'new'             => __( 'New', 'partner-portal-manager' ),
            'converted_to_po' => __( 'Converted to PO', 'partner-portal-manager' ),
        );
        ?>
        <table class="form-table">
            <tbody>
                <tr>
                    <th><label for="ppm_first_name"><?php esc_html_e( 'First Name', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_first_name" name="first_name" value="<?php echo esc_attr( $values['ppm_first_name'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_last_name"><?php esc_html_e( 'Last Name', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_last_name" name="last_name" value="<?php echo esc_attr( $values['ppm_last_name'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_email"><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="email" id="ppm_email" name="email" value="<?php echo esc_attr( $values['ppm_email'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_phone"><?php esc_html_e( 'Phone', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="tel" id="ppm_phone" name="phone" value="<?php echo esc_attr( $values['ppm_phone'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_industry"><?php esc_html_e( 'Industry', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_industry" name="industry" value="<?php echo esc_attr( $values['ppm_industry'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_revenue_amount"><?php esc_html_e( 'Annual Revenue', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="number" id="ppm_revenue_amount" name="annual_revenue" value="<?php echo esc_attr( $values['ppm_revenue_amount'] ); ?>" class="regular-text" step="0.01" min="0"></td>
                </tr>
                <tr>
                    <th><label for="ppm_missing_lead_type"><?php esc_html_e( 'Missing Lead Type', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_missing_lead_type" name="missing_lead_type" value="<?php echo esc_attr( $values['ppm_missing_lead_type'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_lead_source"><?php esc_html_e( 'Lead Source', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_lead_source" name="lead_source" value="<?php echo esc_attr( $values['ppm_lead_source'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_business_unit"><?php esc_html_e( 'Business Unit', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_business_unit" name="business_unit" value="<?php echo esc_attr( $values['ppm_business_unit'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_countries"><?php esc_html_e( 'Countries', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_countries" name="countries" value="<?php echo esc_attr( $values['ppm_countries'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_currency"><?php esc_html_e( 'Currency', 'partner-portal-manager' ); ?></label></th>
                    <td><input type="text" id="ppm_currency" name="currency" value="<?php echo esc_attr( $values['ppm_currency'] ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ppm_lead_status"><?php esc_html_e( 'Opportunity Status', 'partner-portal-manager' ); ?></label></th>
                    <td>
                        <select id="ppm_lead_status" name="lead_status">
                            <?php foreach ( $statuses as $value => $label ) : ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['ppm_lead_status'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Zoho Sync Status', 'partner-portal-manager' ); ?></th>
                    <td>
                        <p><?php echo esc_html( ucfirst( str_replace( '_', ' ', $values['zoho_sync_status'] ) ) ?: __( 'Not synced', 'partner-portal-manager' ) ); ?></p>
                        <?php if ( $values['zoho_lead_id'] ) : ?>
                            <p><strong><?php esc_html_e( 'Zoho Lead ID:', 'partner-portal-manager' ); ?></strong> <?php echo esc_html( $values['zoho_lead_id'] ); ?></p>
                        <?php endif; ?>
                        <?php if ( $values['zoho_sync_date'] ) : ?>
                            <p><strong><?php esc_html_e( 'Last Sync', 'partner-portal-manager' ); ?></strong> <?php echo esc_html( $values['zoho_sync_date'] ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    /** Render internal meta box. */
    public function render_internal_meta_box( $post ) {
        $licenses = get_posts( array( 'post_type' => 'partner_license', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $selected = get_post_meta( $post->ID, 'ppm_licenses', true );
        if ( ! is_array( $selected ) ) {
            $selected = $selected ? array_map( 'absint', explode( ',', $selected ) ) : array();
        }
        $license_numbers = get_post_meta( $post->ID, 'ppm_license_numbers', true );
        if ( ! is_array( $license_numbers ) ) {
            $license_numbers = is_string( $license_numbers ) ? maybe_unserialize( $license_numbers ) : array();
        }
        $partner_owner = get_post_meta( $post->ID, 'partner_owner_id', true );
        $partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
        $notes = get_post_meta( $post->ID, 'ppm_notes', true );
        ?>
        <p><strong><?php esc_html_e( 'Partner Owner', 'partner-portal-manager' ); ?></strong></p>
        <select name="partner_owner_id" style="width:100%;">
            <option value=""><?php esc_html_e( '— Select Partner —', 'partner-portal-manager' ); ?></option>
            <?php foreach ( $partners as $partner ) : ?>
                <option value="<?php echo absint( $partner->ID ); ?>" <?php selected( $partner_owner, $partner->ID ); ?>><?php echo esc_html( $partner->display_name ); ?></option>
            <?php endforeach; ?>
        </select>
        <p style="margin-top:15px;"><strong><?php esc_html_e( 'Notes', 'partner-portal-manager' ); ?></strong></p>
        <textarea name="notes" rows="4" style="width:100%;"><?php echo esc_textarea( $notes ); ?></textarea>
        <p style="margin-top:15px;"><strong><?php esc_html_e( 'License Type', 'partner-portal-manager' ); ?></strong></p>
        <?php if ( $licenses ) : ?>
            <div style="max-height:220px; overflow:auto; padding:4px 0; border:1px solid #ddd;">
                <?php foreach ( $licenses as $license ) : ?>
                    <label style="display:block; margin-bottom:4px;">
                        <input type="checkbox" name="licenses[]" value="<?php echo absint( $license->ID ); ?>" <?php checked( in_array( $license->ID, $selected, true ) ); ?>>
                        <?php echo esc_html( get_the_title( $license ) ); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p><?php esc_html_e( 'No license types available.', 'partner-portal-manager' ); ?></p>
        <?php endif; ?>
        <?php if ( ! empty( $selected ) ) : ?>
            <div style="margin-top:15px;">
                <p><strong><?php esc_html_e( 'License Numbers', 'partner-portal-manager' ); ?></strong></p>
                <?php foreach ( $selected as $license_id ) : ?>
                    <p>
                        <label for="license_numbers_<?php echo absint( $license_id ); ?>"><?php echo esc_html( get_the_title( $license_id ) ); ?>:</label><br>
                        <input type="text" id="license_numbers_<?php echo absint( $license_id ); ?>" name="license_numbers[<?php echo absint( $license_id ); ?>]" value="<?php echo esc_attr( $license_numbers[ $license_id ] ?? '' ); ?>" style="width:100%;">
                    </p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php
    }

    /** Save lead meta from the admin edit screen. */
    public function save_lead_meta( $post_id, $post, $update ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) || 'partner_lead' !== $post->post_type ) {
            return;
        }
        if ( ! isset( $_POST['ppm_lead_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ppm_lead_meta_nonce'] ) ), 'ppm_save_lead_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $first_name = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
        $last_name  = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
        $email      = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $phone      = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        $industry   = sanitize_text_field( wp_unslash( $_POST['industry'] ?? '' ) );
        $annual_revenue = floatval( $_POST['annual_revenue'] ?? 0 );
        $missing_lead_type = sanitize_text_field( wp_unslash( $_POST['missing_lead_type'] ?? '' ) );
        $lead_source = sanitize_text_field( wp_unslash( $_POST['lead_source'] ?? '' ) );
        $business_unit = sanitize_text_field( wp_unslash( $_POST['business_unit'] ?? '' ) );
        $countries = sanitize_text_field( wp_unslash( $_POST['countries'] ?? '' ) );
        $currency = sanitize_text_field( wp_unslash( $_POST['currency'] ?? '' ) );
        $status = ppm_sanitize_status( $_POST['lead_status'] ?? 'new', array( 'new', 'converted_to_po' ), 'new' );
        $partner_owner = absint( $_POST['partner_owner_id'] ?? 0 );
        $notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );

        $licenses_raw = $_POST['licenses'] ?? array();
        $licenses = array();
        if ( is_array( $licenses_raw ) ) {
            foreach ( $licenses_raw as $license_id ) {
                $license_id = absint( $license_id );
                if ( $license_id ) {
                    $licenses[] = $license_id;
                }
            }
        }

        $license_numbers_raw = $_POST['license_numbers'] ?? array();
        $license_numbers = array();
        if ( is_array( $license_numbers_raw ) ) {
            foreach ( $license_numbers_raw as $key => $value ) {
                $key = absint( $key );
                if ( $key && in_array( $key, $licenses, true ) ) {
                    $license_numbers[ $key ] = sanitize_text_field( wp_unslash( $value ) );
                }
            }
        }

        update_post_meta( $post_id, 'ppm_first_name', $first_name );
        update_post_meta( $post_id, 'ppm_last_name', $last_name );
        update_post_meta( $post_id, 'ppm_email', $email );
        update_post_meta( $post_id, 'ppm_phone', $phone );
        update_post_meta( $post_id, 'ppm_industry', $industry );
        update_post_meta( $post_id, 'ppm_revenue_amount', $annual_revenue );
        update_post_meta( $post_id, 'ppm_missing_lead_type', $missing_lead_type );
        update_post_meta( $post_id, 'ppm_lead_source', $lead_source );
        update_post_meta( $post_id, 'ppm_business_unit', $business_unit );
        update_post_meta( $post_id, 'ppm_countries', $countries );
        update_post_meta( $post_id, 'ppm_currency', $currency );
        update_post_meta( $post_id, 'ppm_lead_status', $status );
        update_post_meta( $post_id, 'partner_owner_id', $partner_owner );
        update_post_meta( $post_id, 'ppm_notes', $notes );
        update_post_meta( $post_id, 'ppm_licenses', $licenses );
        update_post_meta( $post_id, 'ppm_license_numbers', $license_numbers );
        update_post_meta( $post_id, 'ppm_contact_name', trim( $first_name . ' ' . $last_name ) );

        if ( ! $update ) {
            $this->sync_lead( $post_id );
        }
    }

    /** Sync a lead to Zoho on first creation. */
    public function sync_lead( $post_id ) {
        if ( ! function_exists( 'ppm_zoho_send_lead' ) ) {
            return;
        }

        $data = array(
            'First_Name'        => get_post_meta( $post_id, 'ppm_first_name', true ),
            'Last_Name'         => get_post_meta( $post_id, 'ppm_last_name', true ),
            'Company_Name'      => get_the_title( $post_id ),
            'Industry'          => get_post_meta( $post_id, 'ppm_industry', true ),
            'Phone'             => get_post_meta( $post_id, 'ppm_phone', true ),
            'Annual_Revenue'    => get_post_meta( $post_id, 'ppm_revenue_amount', true ),
            'Missing_Lead_Type' => get_post_meta( $post_id, 'ppm_missing_lead_type', true ),
            'Lead_Source'       => get_post_meta( $post_id, 'ppm_lead_source', true ),
            'Business_Unit'     => get_post_meta( $post_id, 'ppm_business_unit', true ),
            'Countries'         => get_post_meta( $post_id, 'ppm_countries', true ),
            'currency'          => get_post_meta( $post_id, 'ppm_currency', true ),
            'Lead_Status'       => get_post_meta( $post_id, 'ppm_lead_status', true ) ?: 'new',
            'Email'             => get_post_meta( $post_id, 'ppm_email', true ),
        );

        $result = ppm_zoho_send_lead( $data );
        $sync_status = 'error';
        if ( isset( $result['success'] ) && $result['success'] ) {
            $sync_status = 'success';
        } elseif ( isset( $result['skip'] ) && $result['skip'] ) {
            $sync_status = 'skipped';
        }

        update_post_meta( $post_id, 'zoho_sync_status', $sync_status );
        update_post_meta( $post_id, 'zoho_sync_date', current_time( 'mysql' ) );
        update_post_meta( $post_id, 'zoho_response', wp_json_encode( $result, JSON_UNESCAPED_UNICODE ) );

        if ( 'success' === $sync_status ) {
            $lead_id = $this->parse_zoho_lead_id( $result );
            if ( $lead_id ) {
                update_post_meta( $post_id, 'zoho_lead_id', $lead_id );
            }
        } else {
            delete_post_meta( $post_id, 'zoho_lead_id' );
            if ( ! empty( $result['message'] ) ) {
                set_transient( 'ppm_zoho_sync_error_' . get_current_user_id(), sanitize_text_field( $result['message'] ), MINUTE_IN_SECONDS );
            }
        }
    }

    /** Parse Zoho lead ID from the API response. */
    protected function parse_zoho_lead_id( $result ) {
        if ( empty( $result['response'] ) || ! is_array( $result['response'] ) ) {
            return '';
        }

        if ( isset( $result['response']['data'][0]['details']['id'] ) ) {
            return sanitize_text_field( $result['response']['data'][0]['details']['id'] );
        }

        if ( isset( $result['response']['data'][0]['details'] ) && is_string( $result['response']['data'][0]['details'] ) ) {
            return sanitize_text_field( $result['response']['data'][0]['details'] );
        }

        return '';
    }

    /** Display an admin notice if Zoho sync failed on the last create request. */
    public function admin_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $message = get_transient( 'ppm_zoho_sync_error_' . get_current_user_id() );
        if ( $message ) {
            delete_transient( 'ppm_zoho_sync_error_' . get_current_user_id() );
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Zoho lead sync failed:', 'partner-portal-manager' ) . ' ' . esc_html( $message ) . '</p></div>';
        }
    }
}
