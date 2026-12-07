<?php
/**
 * Plugin Name: Paid Memberships Pro - Payment Plans Add On
 * Plugin URI: https://www.paidmembershipspro.com/add-ons/pmpro-payment-plans/
 * Description: Integrates with Paid Memberships Pro to provide payment plans for membership levels.
 * Version: 0.6.4
 * Author: Paid Memberships Pro
 * Author URI: https://www.paidmembershipspro.com
 * Text Domain: pmpro-payment-plans
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMPROPP_VERSION', '0.6.4' );

/**
 * Includes the cleanup script on uninstall.
 */
include plugin_dir_path( __FILE__ ) . 'includes/uninstall.php';

/**
 * Admin display: Payment Plan columns and sections on PMPro admin screens.
 */
if ( is_admin() ) {
	include plugin_dir_path( __FILE__ ) . 'includes/admin.php';
}

/**
 * Activation hook to register the uninstall hook.
 */
function pmpropp_activate() {
    register_uninstall_hook( __FILE__, 'pmpropp_uninstall' );
}
register_activation_hook( __FILE__, 'pmpropp_activate' );

/**
 * Load required scripts for admin settings.
 *
 * @since 0.1
 */
function pmpropp_load_admin_scripts() {

	// Only load plan data for users who can edit levels.
	if ( ! current_user_can( 'pmpro_membershiplevels' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check to decide which admin scripts to enqueue.
	if ( ! empty( $_REQUEST['page'] ) && $_REQUEST['page'] == 'pmpro-membershiplevels' && ! empty( $_REQUEST['edit'] ) ) {

		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-accordion' );
		wp_enqueue_script( 'jquery-ui-sortable' );

		wp_enqueue_script( 'pmpro-payment-plans-admin', plugins_url( 'js/admin.js', __FILE__ ), array( 'jquery' ), PMPROPP_VERSION, array( 'in_footer' => true ) );

		global $pmpro_currency_symbol;

		$gateway = get_option( 'pmpro_gateway' );

		ob_start();
		include plugin_dir_path( __FILE__ ) . 'includes/admin-payment-plan.php';
		$output = ob_get_contents();
		ob_end_clean();

		$stored_plans = pmpropp_render_plans( $output, true );
		$plan_data = pmpropp_return_payment_plans( intval( $_REQUEST['edit'] ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; loads plans for display on the level edit screen.

		$template_plan       = new StdClass();
		$template_plan->name = __( 'New Payment Plan', 'pmpro-payment-plans' );

		$output = pmpropp_replace_template_values( $output, $template_plan );

		wp_localize_script(
			'pmpro-payment-plans-admin',
			'pmpropp_plans',
			array(
				'stored_plans' => $stored_plans,
				'template'     => $output,
				'plan_data'    => $plan_data,
			)
		);

		wp_enqueue_style( 'pmpro-payment-plans-admin-styles', plugins_url( 'css/admin.css', __FILE__ ), array(), PMPROPP_VERSION, 'all' );
	}

}
add_action( 'admin_enqueue_scripts', 'pmpropp_load_admin_scripts' );

/**
 * Load required frontend scripts
 *
 * @since 0.1
 */
function pmpropp_load_frontend_scripts() {
	global $pmpro_pages, $post;

	// Require PMPro
	if ( ! defined( 'PMPRO_VERSION' ) ) {
		return;
	}

	if ( ! empty( $pmpro_pages['checkout'] ) && ! empty( $post->ID ) ) {
		if ( $pmpro_pages['checkout'] == $post->ID ) {

			// Get the level for checkout.
			$level = pmpro_getLevelAtCheckout();

			// Get the level ID.
			if ( ! empty( $level->id ) ) {
				$level_id = intval( $level->id );
			} else {
				$level_id = 0;
			}

			// Do we have a level ID and payment plans for that level?
			if ( empty( $level_id ) || empty( pmpropp_return_payment_plans( $level_id ) ) ) {
				return;
			}

			wp_enqueue_script( 'pmpro-payment-plans-frontend-js', plugins_url( 'js/frontend.js', __FILE__ ), array( 'jquery' ), PMPROPP_VERSION, array( 'in_footer' => true ) );

			// The checkout JS only needs each plan's id, default flag and HTML. Don't print the level confirmation message into the page.
			$plans = array();
			foreach ( pmpropp_return_payment_plans( $level_id ) as $plan ) {
				$plan = clone $plan;
				unset( $plan->confirmation );
				$plans[] = $plan;
			}

			wp_localize_script(
				'pmpro-payment-plans-frontend-js',
				'payment_plans',
				array(
					'plans'        => $plans,
					'ajaxurl'      => admin_url( 'admin-ajax.php' ),
					'parent_level' => $level_id,
				)
			);

			wp_enqueue_style( 'pmpro-payment-plans-frontend-css', plugins_url( 'css/frontend.css', __FILE__ ), array(), PMPROPP_VERSION, 'all' );

		}
	}
}
add_action( 'wp_enqueue_scripts', 'pmpropp_load_frontend_scripts' );

/**
 * Load text domain for localizations.
 *
 * @since 0.1
 */
function pmpropp_load_text_domains() {

	load_plugin_textdomain( 'pmpro-payment-plans', false, basename( dirname( __FILE__ ) ) . '/languages' );

}
add_action( 'init', 'pmpropp_load_text_domains' );

/**
 * Add options to level settings to add payment plans.
 *
 * @since 0.1
 */
function pmpropp_membership_level_after_other_settings() {
	?>
	<hr />
	<h3><?php esc_html_e( 'Payment Plans', 'pmpro-payment-plans' ); ?></h3>
	<?php if( $_REQUEST['edit'] !== "-1" ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Read-only display check; this hook only fires on the level edit screen, where edit is always set. ?>	   
	   	<p>
			<?php esc_html_e( 'Create multiple payment plans for this level, giving your members multiple options to pay for a membership.', 'pmpro-payment-plans' ); ?>
			<?php
			$payment_plans_link = '<a title="' . esc_attr__( 'Payment Plans Add On Documentation', 'pmpro-payment-plans' ) . '" target="_blank" rel="nofollow noopener" href="https://www.paidmembershipspro.com/add-ons/pmpro-payment-plans/?utm_source=plugin&utm_medium=pmpro-payment-plans&utm_campaign=add-ons">' . esc_html__( 'Payment Plans', 'pmpro-payment-plans' ) . '</a>';
			printf( esc_html__( 'Learn more about %s.', 'pmpro-payment-plans' ), $payment_plans_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</p>	
		<div class='pmpro_payment_plan_level_container'>
			<div class='pmpro_payment_plan_level_inner'>
				<div id="accordion"></div> 
			</div>
			<div>
				<button class='button button-secondary' id='pmpropp_add_payment_plan'><?php esc_html_e( 'Add Payment Plan', 'pmpro-payment-plans' ); ?></button>
			</div>
		</div>
	<?php } else { ?>
		<p><?php esc_html_e( 'Please save your level first before creating a payment plan', 'pmpro-payment-plans' ); ?></p>
	<?php }	
}
add_action( 'pmpro_membership_level_after_trial_settings', 'pmpropp_membership_level_after_other_settings', 1 );

/**
 * Save the payment plan settings when the level is saved.
 *
 * @since 0.1
 */
function pmpropp_membership_level_save( $level_id ) {

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Runs on pmpro_save_membership_level; PMPro core verifies the pmpro_membershiplevels_nonce and capability in adminpages/membershiplevels.php before saving.
	$payment_plans = pmpropp_pair_plan_fields( $_REQUEST );

	// If all plans were removed, delete the saved plans.
	// Only do this if the payment plans UI loaded, so a JS failure or a programmatic save doesn't wipe saved plans.
	if ( empty( $payment_plans ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		if ( ! empty( $_REQUEST['pmpropp_plans_ui_loaded'] ) ) {
			delete_pmpro_membership_level_meta( $level_id, 'payment_plan' );
		}
		return;
	}

	update_pmpro_membership_level_meta( $level_id, 'payment_plan', $payment_plans );
}
add_action( 'pmpro_save_membership_level', 'pmpropp_membership_level_save' );

/**
 * Helper function to convert the settings into Membership Level Objects.
 *
 * @param array $request The $_REQUEST parameters passed through to handle it.
 * @return array $payment_plans An array containing level objects for each payment plan.
 * @since 0.1
 */
function pmpropp_pair_plan_fields( $request ) {

	$payment_plans = array();

	if ( ! empty( $request['pmpropp_plan_name'] ) ) {

		$pmpropp_plan_name         = $request['pmpropp_plan_name'];
		$pmpropp_initial_amount    = $request['pmpropp_initial_amount'];
		$pmpropp_billing_amount    = $request['pmpropp_billing_amount'];
		$pmpropp_cycle_number      = $request['pmpropp_cycle_number'];
		$pmpropp_cycle_period      = $request['pmpropp_cycle_period'];
		$pmpropp_billing_limit     = $request['pmpropp_billing_limit'];
		$pmpropp_trial_amount      = $request['pmpropp_trial_amount'];
		$pmpropp_trial_limit       = $request['pmpropp_trial_limit'];
		$pmpropp_expiration_number = $request['pmpropp_expiration_number'];
		$pmpropp_expiration_period = $request['pmpropp_expiration_period'];
		$pmpropp_display_order     = $request['pmpropp_display_order'];
		$pmpropp_plan_status       = $request['pmpropp_plan_status'];
		$pmpropp_plan_default      = $request['pmpropp_plan_default'];

		// Checkboxes hidden values to see if these options are selected or not.
		$pmpropp_plan_expiration   = $request['pmpropp_plan_expiration'];
		$pmpropp_custom_trial = $request['pmpropp_custom_trial'];
		$pmpropp_recurring = $request['pmpropp_recurring']; // Remove the last value as it's a stray value.
		
		$size = count( $pmpropp_plan_name );

		// Keep each saved plan's ID so links to a plan still work after plans are reordered or deleted.
		// New plans get a number above every ID posted or currently saved for this level.
		$pmpropp_plan_id = isset( $request['pmpropp_plan_id'] ) ? (array) $request['pmpropp_plan_id'] : array();
		$plan_id_prefix  = 'L-' . intval( $request['saveid'] ) . '-P-';
		$saved_plans     = get_pmpro_membership_level_meta( intval( $request['saveid'] ), 'payment_plan', true );
		$known_plan_ids  = array_merge( $pmpropp_plan_id, is_array( $saved_plans ) ? wp_list_pluck( $saved_plans, 'id' ) : array() );
		$next_plan_index = 0;
		foreach ( $known_plan_ids as $known_plan_id ) {
			$known_plan_index = substr( (string) $known_plan_id, strlen( $plan_id_prefix ) );
			if ( 0 === strpos( (string) $known_plan_id, $plan_id_prefix ) && ctype_digit( $known_plan_index ) ) {
				$next_plan_index = max( $next_plan_index, intval( $known_plan_index ) + 1 );
			}
		}
		$used_plan_ids = array();

		for ( $i = 0; $i < $size; $i++ ) {

			// Clear out all recurring information if checkbox isn't selected or billing amount is empty.
			if ( empty( $pmpropp_recurring[$i] ) ) {
				$pmpropp_billing_amount[$i] = '';
				$pmpropp_cycle_number[$i] = '';
				$pmpropp_cycle_period[$i] = '';
				$pmpropp_billing_limit[$i] = '';
				$request['pmpropp_custom_trial'][$i] = ''; //Make sure we clear this out if recurring option is deselected.
			}

			// Clear out if trial checkbox isn't selected or trial amount is blanked out.
			if ( empty( $pmpropp_custom_trial[$i] ) ) {
				$pmpropp_trial_amount[$i] = '';
				$pmpropp_trial_limit[$i] = '';
			}

			// // Clear out the expiration data if checkbox isn't selected or the expiration number is blank/empty.
			if ( empty( $pmpropp_plan_expiration[$i] ) ) {
				$pmpropp_expiration_number[$i] = '';
				$pmpropp_expiration_period[$i] = '';
			}			

			$plan_id = isset( $pmpropp_plan_id[ $i ] ) ? sanitize_text_field( wp_unslash( $pmpropp_plan_id[ $i ] ) ) : '';
			if ( ! isset( $request['pmpropp_plan_id'] ) ) {
				// The form didn't send plan IDs (e.g. it was loaded before this update), so number plans by position as before.
				$plan_id = $plan_id_prefix . $i;
			} elseif ( 0 !== strpos( $plan_id, $plan_id_prefix ) || ! ctype_digit( substr( $plan_id, strlen( $plan_id_prefix ) ) ) || in_array( $plan_id, $used_plan_ids, true ) ) {
				$plan_id = $plan_id_prefix . $next_plan_index;
				$next_plan_index++;
			}
			$used_plan_ids[] = $plan_id;

			$level                    = new stdClass();
			$level->id                = $plan_id;
			$level->name              = sanitize_text_field( $pmpropp_plan_name[$i] );
			$level->description       = wp_kses_post( wp_unslash( $request['description'] ) );
			$level->confirmation      = wp_kses_post( wp_unslash( $request['confirmation'] ) );
			$level->billing_amount    = floatval( $pmpropp_billing_amount[ $i ] );
			$level->trial_amount      = floatval( $pmpropp_trial_amount[ $i ] );
			$level->initial_payment   = floatval( $pmpropp_initial_amount[ $i ] );
			$level->billing_limit     = intval( $pmpropp_billing_limit[ $i ] );
			$level->trial_limit       = intval( $pmpropp_trial_limit[ $i ] );
			$level->expiration_number = intval( $pmpropp_expiration_number[ $i ] );
			$level->expiration_period = $pmpropp_expiration_period[ $i ];
			$level->cycle_period      = $pmpropp_cycle_period[ $i ];
			$level->cycle_number      = intval( $pmpropp_cycle_number[ $i ] );
			$level->display_order     = intval( $pmpropp_display_order[ $i ] );
			$level->type              = 'payment_plan';
			$level->status            = $pmpropp_plan_status[ $i ];
			$level->default           = $pmpropp_plan_default[ $i ];

			$payment_plans[] = $level;

		}
	}

	return $payment_plans;

}

/**
 * Get a single plan by id.
 * @since 0.2
 * @param int    $level_id The membership level ID.
 * @param string $plan_id  The plan ID.
 * 
 * @return object|false $plan The plan if found. False if not.
 */
function pmpropp_get_plan( $level_id, $plan_id ) {
    $plans = pmpropp_return_payment_plans( $level_id );
    
    if ( ! empty( $plans ) ) {
        foreach ( $plans as $plan ) {
            if ( $plan->id === $plan_id ) {
                return $plan;
            }
        }
    }
    
    return false;
}

/**
 * Return payment plan array or single object if plan_id is specified
 *
 * @since 0.1
 * @param int $level_id The membership level ID.
 *
 * @return array $plan An array of the plans.
 */
function pmpropp_return_payment_plans( $level_id, $is_admin = false ) {
	global $pmpro_pages, $pmpro_currency_symbol;

	if ( empty( $level_id ) ) {
        return array();
    }    


	$currency_position = pmpro_getCurrencyPosition();

	$payment_plans = get_pmpro_membership_level_meta( $level_id, 'payment_plan', true );

    if ( empty( $payment_plans ) ) {
        return array();
    }

	$ordered_plans = array();

	/**
	 * Include the default level billing price at checkout as a radio checkbox.
	 * 
	 * @param bool $include_level_price Should the levels default pricing be automatically included at checkout.
	 * @param int $level_id The level ID value of current checkout/level in question.
	 */
	$level_pricing_at_checkout = apply_filters( 'pmpropp_include_level_pricing_option_at_checkout', true, $level_id );
    
    if ( $level_pricing_at_checkout && ( pmpro_is_checkout() || wp_doing_ajax() ) && is_array( $payment_plans ) ) {
		$level = pmpro_getLevel( $level_id );
		$level->status = 'active';
		$level->default = 'yes'; //Default to yes, as it can be adjusted by "real" plans later on.
		$level->display_order = 0;
		array_unshift( $payment_plans, $level );
	}
			
	foreach ( $payment_plans as $plan ) {				
		/**
		 * Show plans that are active, or if we're on the level edit page show all
		 */
		if ( $plan->status === 'active' || $is_admin ) {
		
			$ordered_plans[] = $plan;

			// Assign the HTML output to a variable to make it easier to work with.
			$plan_name_raw = $plan->name . ' - ' . trim( pmpro_no_quotes( pmpro_getLevelCost( $plan, true, true ) . ' ' . pmpro_getLevelExpiration( $plan ) ) );

			/**
			 * Allow filtering of each plan cost text at checkout (Includes the plan name - cost text)
			 * 
			 * @since 0.3
			 * 
			 * @param $plan_name_raw The raw plan name and cost text/expiration text.
			 * @param $plan The plan object, this is allowed to obtain further information about the plan when filtering.
			 */
			$plan_name = pmpro_kses( apply_filters( 'pmpropp_plan_cost_text_checkout', $plan_name_raw, $plan ) ); 

			$plan->html = sprintf(
				'<div class="%6$s"><input type="radio" name="pmpropp_chosen_plan" class="%5$s" value="%1$s" id="%2$s" %3$s /> <label for="%2$s" class="%7$s">%4$s</label></div>',
				esc_attr( $plan->id ),
				esc_attr( 'pmpropp_chosen_plan_choice_' . $plan->id ),
				checked( 'yes', $plan->default, false ),
				$plan_name, // escaped above with pmpro_kses.
				esc_attr( pmpro_get_element_class( 'pmpropp_chosen_plan pmpro_form_input pmpro_form_input-radio', 'pmpropp_chosen_plan_choice_-' . $plan->id ) ),
				esc_attr( pmpro_get_element_class( 'pmpro_form_field pmpro_form_field-radio-item' ) ),
				esc_attr( pmpro_get_element_class( 'pmpro_form_label pmpro_form_label-inline pmpro_clickable', 'pmpropp_chosen_plan_label_-' . $plan->id ) )
			);

			/**
			 * Allow filtering the plan HTML input.
			 *
			 * @since 0.1
			 *
			 * @param string $html     The plan HTML input.
			 * @param object $plan     The plan object.
			 * @param int    $level_id The level ID.
			 */
			$plan->html = apply_filters( 'pmpropp_plan_html_template', $plan->html, $plan, $level_id );
		}
	}

	//Lets order by the display order value
	array_multisort(
		array_column($ordered_plans, 'display_order'), 
		SORT_ASC, 
		$ordered_plans
	);

	return $ordered_plans;
}

/**
 * Perform registration checks to make sure a valid plan is being selected.
 *
 * @since 0.3
 */
function pmpropp_registration_checks( $okay ) {

	global $pmpro_msg, $pmpro_msgt;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checkout submission; PMPro core verifies pmpro_checkout_nonce in preheaders/checkout.php.
	if( empty( $_REQUEST['pmpropp_chosen_plan'] ) ) {
		// If the level pricing option is hidden and plans are shown, a plan must be chosen.
		$level = pmpro_getLevelAtCheckout();
		if ( ! empty( $level->id )
			&& ! isset( $level->code_id )
			&& ! ( ! empty( $_REQUEST['ap'] ) && pmpro_hasMembershipLevel( $level->id ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for Add On Packages, matching pmpropp_render_payment_plans_checkout().
			&& ! apply_filters( 'pmpropp_include_level_pricing_option_at_checkout', true, intval( $level->id ) )
			&& ! empty( pmpropp_return_payment_plans( intval( $level->id ) ) ) ) {
			$pmpro_msg  = __( 'Please select a payment plan.', 'pmpro-payment-plans' );
			$pmpro_msgt = 'pmpro_error';
			$okay       = false;
		}

		return $okay;
	}

	$level = pmpro_getLevelAtCheckout();
	$plan = pmpropp_get_plan( intval( $level->id ), sanitize_text_field( wp_unslash( $_REQUEST['pmpropp_chosen_plan'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checkout submission; PMPro core verifies pmpro_checkout_nonce in preheaders/checkout.php.

	if( !empty( $plan ) ) {
		$okay = true;
	} else {
		$pmpro_msg = __( 'Please select a valid payment plan.', 'pmpro-payment-plans' );
		$pmpro_msgt = "pmpro_error";
		$okay = false;
	}

	return $okay;

}
add_filter( 'pmpro_registration_checks', 'pmpropp_registration_checks', 10, 1);


/**
 * Display payment plans section on checkout page.
 *
 * @since 0.1
 */
function pmpropp_render_payment_plans_checkout() {

	//Add in support for Add On Packages
	$level = pmpro_getLevelAtCheckout();
	if ( ! empty( $_REQUEST['ap'] ) && ! empty( $level->id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display check for Add On Packages.
		if ( pmpro_hasMembershipLevel( $level->id ) ) {
			/**
			 * Purchasing an add on package and have the required level 
			 * so don't show the payment plan options
			 */
			return;
		}
	}

	//Bail if empty level.
	if ( empty( $level->id ) ) {
		return;
	}


	$plans = pmpropp_return_payment_plans( intval( $level->id ) );

	//Bail if no plans.
	if ( empty( $plans ) ) {
		return;
	}

	//Bail if discount code is being used.
	if ( isset( $level->code_id ) ) {
		return;
	}

	?>
	<fieldset id="pmpropp_select_payment_plan" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fieldset', 'pmpropp_select_payment_plan' ) ); ?>">
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card' ) ); ?>">
			<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ); ?>">
				<legend class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_legend' ) ); ?>">
					<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_heading pmpro_font-large' ) ); ?>"><?php esc_html_e( 'Select a Payment Plan', 'pmpro-payment-plans' ); ?></h2>
				</legend>
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ); ?>">
					<div id="pmpropp_payment_plans" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field-radio-items', 'pmpropp_payment_plans' ) ); ?>">
						<!-- JavaScript populates plan options here -->
					</div>
				</div>
			</div>
		</div>
	</fieldset>
	<?php

}
add_action( 'pmpro_checkout_boxes', 'pmpropp_render_payment_plans_checkout', 10 );

/**
 * Override levels object with a payment plan - if chosen by the customer at checkout.
 *
 * @since 0.1
 */
function pmpropp_override_checkout_level( $level ) {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only lookup of the chosen plan to build the checkout level; submissions are verified by pmpro_checkout_nonce in PMPro core preheaders/checkout.php.
	if ( ! empty( $_REQUEST['pmpropp_chosen_plan'] ) ) {

		$chosen_plan = sanitize_text_field( wp_unslash( $_REQUEST['pmpropp_chosen_plan'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$plan = pmpropp_get_plan( intval( $level->id ), $chosen_plan );

		// No plan chosen, return the 'normal' level.
		if ( empty( $plan ) ) {
			return $level;
		}

		// If the plan ID is exactly same as the level ID just bail and return the current level object.
		if ( $plan->id === $level->id ) {
			return $level;
		}

		$level->name = $level->name . ' - ' . $plan->name;

		$level->type         = 'payment_plan';
		$level->payment_plan = $chosen_plan;

		$level->initial_payment   = $plan->initial_payment;
		$level->billing_amount    = $plan->billing_amount;
		$level->cycle_number      = $plan->cycle_number;
		$level->cycle_period      = $plan->cycle_period;
		$level->billing_limit     = $plan->billing_limit;
		$level->trial_amount      = $plan->trial_amount;
		$level->trial_limit       = $plan->trial_limit;
		$level->expiration_number = $plan->expiration_number;
		$level->expiration_period = $plan->expiration_period;

	}

	return $level;

}
add_filter( 'pmpro_checkout_level', 'pmpropp_override_checkout_level', 5 );

/**
 * After checkout - Add note and meta of plan
 *
 * @since 0.1
 */
function pmpropp_after_checkout( $user_id, $morder ) {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Runs on pmpro_after_checkout; the checkout submission is verified by pmpro_checkout_nonce in PMPro core preheaders/checkout.php, and the plan ID is only matched against the level's saved plans.
	if ( ! empty( $_REQUEST['pmpropp_chosen_plan'] ) ) {

		$plan = pmpropp_get_plan( $morder->membership_id, sanitize_text_field( wp_unslash( $_REQUEST['pmpropp_chosen_plan'] ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! empty( $plan ) ) {
			update_pmpro_membership_order_meta( intval( $morder->id ), 'payment_plan', $plan );

			// Also store on the subscription so reports can group by plan across recurring orders.
			$subscription = is_callable( array( $morder, 'get_subscription' ) ) ? $morder->get_subscription() : null;
			if ( ! empty( $subscription ) ) {
				update_pmpro_subscription_meta( $subscription->get_id(), 'payment_plan', $plan );
			}
		}

	}

}
add_action( 'pmpro_after_checkout', 'pmpropp_after_checkout', 10, 2 );

// Admin display callbacks (column rendering, single-sub view section) live in includes/admin.php.

/**
 * Slow-patch: backfill the `payment_plan` subscription meta from the
 * subscription's original order on first read.
 *
 * Older checkouts only stored the plan on the first order. WP fires
 * `default_pmpro_subscription_metadata` only when the meta row is missing, so
 * each subscription is patched at most once, the next time something reads it.
 *
 * @since 0.6
 */
function pmpropp_migrate_payment_plan_subscription_meta( $value, $subscription_id, $meta_key, $single ) {

	if ( 'payment_plan' !== $meta_key ) {
		return $value;
	}

	$subscription = new PMPro_Subscription( $subscription_id );
	if ( empty( $subscription->get_id() ) ) {
		return $value;
	}

	$orders = $subscription->get_orders( array(
		'orderby' => '`timestamp` ASC, `id` ASC',
		'limit'   => 1,
	) );

	$plan = empty( $orders ) ? '' : get_pmpro_membership_order_meta( $orders[0]->id, 'payment_plan', true );

	// Persist a row either way so this filter doesn't refire on every read for
	// subscriptions that genuinely have no plan (pre-plugin or planless checkouts).
	update_pmpro_subscription_meta( $subscription_id, 'payment_plan', empty( $plan ) ? '' : $plan );

	if ( empty( $plan ) ) {
		return $value;
	}

	return $single ? $plan : array( $plan );
}
add_filter( 'default_pmpro_subscription_metadata', 'pmpropp_migrate_payment_plan_subscription_meta', 10, 4 );

/**
 * Ajax request to handle price change on checkout.
 *
 * @since 0.1
 */
function pmpropp_request_price_change() {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only AJAX endpoint that returns the price text for a public payment plan; no state changes.
	// Bail if it's  not an ajax  price change request.
	if ( empty( $_REQUEST['action'] ) || $_REQUEST['action'] != 'pmpropp_request_price_change' ) {
		wp_die();
	}

	// Let's bail if these values are empty. We can assume the plan is available if the pmpro_level is available.
	if ( empty( $_REQUEST['pmpro_level'] ) || empty( $_REQUEST['plan'] ) ) {
		wp_die();
	}

	$level_id = intval( $_REQUEST['pmpro_level'] );
	$plan = pmpropp_get_plan( $level_id, sanitize_text_field( wp_unslash( $_REQUEST['plan'] ) ) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	//Bail if the plan is empty
	if ( empty( $plan ) ) {
		wp_die();
	}

	//If prorate is set, we need to calculate the prorated amount
	if( function_exists( 'pmprorate_pmpro_checkout_level') ) {
		$plan->id = $level_id;
		pmprorate_pmpro_checkout_level( $plan );
	}

	// Return the changed level cost text and expiration, structured to match core's checkout markup.
	$level_cost_text       = pmpro_no_quotes( pmpro_getLevelCost( $plan, array( '"', "'", "\n", "\r" ) ) );
	$level_expiration_text = pmpro_no_quotes( pmpro_getLevelExpiration( $plan ) );

	if ( ! empty( $level_cost_text ) ) {
		?>
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_level_cost_text' ) ); ?>">
			<?php echo wp_kses_post( wpautop( $level_cost_text ) ); ?>
		</div>
		<?php
	}

	if ( ! empty( $level_expiration_text ) ) {
		?>
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_level_expiration_text' ) ); ?>">
			<?php echo wp_kses_post( wpautop( $level_expiration_text ) ); ?>
		</div>
		<?php
	}

	wp_die();

}
add_action( 'wp_ajax_pmpropp_request_price_change', 'pmpropp_request_price_change' );
add_action( 'wp_ajax_nopriv_pmpropp_request_price_change', 'pmpropp_request_price_change' );

/**
 * Render admin plans in HTML
 *
 * @since 0.1
 */
function pmpropp_render_plans( $template, $is_admin = false ) {

	$ret = '';

	global $pmpro_currency_symbol;

	$plans = pmpropp_return_payment_plans( intval( $_REQUEST['edit'] ), $is_admin ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Read-only; only called from pmpropp_load_admin_scripts() after it checks that edit is not empty.

	if ( ! empty( $plans ) ) {
		foreach ( $plans as $plan ) {
			$temp = '';

			$temp = pmpropp_replace_template_values( $template, $plan );

			$ret .= $temp;

		}
	}

	return $ret;
}

/**
 * Helper function to str_replace variables with plan values.
 *
 * @param string $template The template content to replace.
 * @param string $values The dynamic values to replace the template variables with.
 * @return string The formatted data for the template values. String replaced for the dynamic content.
 * 
 * @since 0.1
 */
function pmpropp_replace_template_values( $template, $values ) {

	$template = str_replace( '!!plan_id!!', ( ! empty( $values->id ) ) ? esc_attr( $values->id ) : '', $template );

	$template = str_replace( '!!plan_name!!', ( ! empty( $values->name ) ) ? esc_html( $values->name ) : '', $template );
	$template = str_replace( '!!display_order!!', ( ! empty( $values->display_order ) ) ? esc_html( $values->display_order ) : '', $template );
	$template = str_replace( '!!billing_amount!!', ( ! empty( $values->billing_amount ) ) ? esc_html( $values->billing_amount ) : '', $template );
	$template = str_replace( '!!plan_status!!', ( ! empty( $values->status ) ) ? esc_html( $values->status ) : '', $template );
	$template = str_replace( '!!initial_amount!!', ( ! empty( $values->initial_payment ) ) ? esc_html( $values->initial_payment ) : '', $template );
	$template = str_replace( '!!cycle_number!!', ( ! empty( $values->cycle_number ) ) ? esc_html( $values->cycle_number ) : '', $template );
	$template = str_replace( '!!cycle_period!!', ( ! empty( $values->cycle_period ) ) ? esc_html( $values->cycle_period ) : '', $template );
	$template = str_replace( '!!billing_limit!!', ( ! empty( $values->billing_limit ) ) ? esc_html( $values->billing_limit ) : '', $template );
	$template = str_replace( '!!trial_amount!!', ( ! empty( $values->trial_amount ) ) ? esc_html( $values->trial_amount ) : '', $template );
	$template = str_replace( '!!trial_limit!!', ( ! empty( $values->trial_limit ) ) ? esc_html( $values->trial_limit ) : '', $template );
	$template = str_replace( '!!expiration_number!!', ( ! empty( $values->expiration_number ) ) ? esc_html( $values->expiration_number ) : '', $template );
	$template = str_replace( '!!expiration_period!!', ( ! empty( $values->expiration_period ) ) ? esc_html( $values->expiration_period ) : '', $template );
	$template = str_replace( '!!plan_default!!', ( ! empty( $values->default ) ) ? esc_html( $values->default ) : '', $template );


	return $template;

}

/**
 * Filters the member's level and pairs it with a payment plan if need be
 *
 * @param string $levels The levels the user holds
 * @param string $user_id The user's ID
 * 
 * @since 0.3
 */
function pmpropp_levels_for_user_with_plans( $levels, $user_id ) {
	global $pmpro_pages;
	 
	// Don't load if pages global isn't ready.
	if ( empty( $pmpro_pages ) ) {
		return $levels;
	}

	// Pages we want to make this change on.
	$allowed_pmpro_pages = array( $pmpro_pages['account'], $pmpro_pages['billing'] );

	if ( is_page( $allowed_pmpro_pages ) ) {

		foreach( $levels as $level ) {

			// Get the member's last order for this level.
			$order = new MemberOrder();
			$order->getLastMemberOrder( $user_id, 'success', $level->ID );

			if( ! empty( $order->id ) ) {
				//Lets see if this level was a plan. Renewal orders don't store the plan, so check the subscription first.
				$plan         = null;
				$subscription = is_callable( array( $order, 'get_subscription' ) ) ? $order->get_subscription() : null;
				if ( ! empty( $subscription ) ) {
					$plan = get_pmpro_subscription_meta( $subscription->get_id(), 'payment_plan', true );
				}
				if ( empty( $plan ) ) {
					$plan = get_pmpro_membership_order_meta( intval( $order->id ), 'payment_plan', true );
				}

				if( ! empty( $plan ) ) {
					
					$level->name 			  = $plan->name;					
					$level->initial_payment   = $plan->initial_payment;
					$level->billing_amount    = $plan->billing_amount;
					$level->cycle_number      = $plan->cycle_number;
					$level->cycle_period      = $plan->cycle_period;
					$level->billing_limit     = $plan->billing_limit;
					$level->trial_amount      = $plan->trial_amount;
					$level->trial_limit       = $plan->trial_limit;
					$level->expiration_number = $plan->expiration_number;
					$level->expiration_period = $plan->expiration_period;
				}
			}	
		}

	}

	return $levels;
}
add_filter( 'pmpro_get_membership_levels_for_user', 'pmpropp_levels_for_user_with_plans', 99, 2 );

/**
 * Store the checkout variables to the order meta before sending the user
 * to Payfast
 *
 * @param object $morder The member order
 * 
 * @since 0.3
 */
function pmpropp_payfast_before_send_to_payfast( $user_id, $morder ) {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Runs on pmpro_before_send_to_payfast during checkout; PMPro core verifies pmpro_checkout_nonce in preheaders/checkout.php.
	// Don't run this code when no plan is chosen.
	if ( empty( $_REQUEST['pmpropp_chosen_plan'] ) ) {
		return;
	}

	// Don't save passwords or other sensitive checkout fields.
	$checkout_vars = $_REQUEST;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( function_exists( 'pmpro_get_sensitive_checkout_request_vars' ) ) {
		foreach ( pmpro_get_sensitive_checkout_request_vars() as $key ) {
			unset( $checkout_vars[ $key ] );
		}
	}

	update_pmpro_membership_order_meta( $morder->id, 'checkout_vars', $checkout_vars );

}
add_action( 'pmpro_before_send_to_payfast', 'pmpropp_payfast_before_send_to_payfast', 1, 2 );

/**
 * Remove sensitive checkout fields from checkout variables saved by older versions.
 *
 * @since 0.6.1
 */
function pmpropp_clean_sensitive_checkout_vars() {
	global $wpdb;

	// Only run once, and only when PMPro is active.
	if ( get_option( 'pmpropp_db_version' ) || ! function_exists( 'pmpro_get_sensitive_checkout_request_vars' ) ) {
		return;
	}

	$order_ids = $wpdb->get_col( "SELECT pmpro_membership_order_id FROM $wpdb->pmpro_membership_ordermeta WHERE meta_key = 'checkout_vars'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Static one-time query; the table name comes from $wpdb.
	foreach ( $order_ids as $order_id ) {
		$checkout_vars = get_pmpro_membership_order_meta( $order_id, 'checkout_vars', true );
		if ( ! is_array( $checkout_vars ) ) {
			continue;
		}

		foreach ( pmpro_get_sensitive_checkout_request_vars() as $key ) {
			unset( $checkout_vars[ $key ] );
		}
		update_pmpro_membership_order_meta( $order_id, 'checkout_vars', $checkout_vars );
	}

	update_option( 'pmpropp_db_version', 1 );
}
add_action( 'admin_init', 'pmpropp_clean_sensitive_checkout_vars' );

/**
 * We need to merge the chekout variables sooner rather than later.
 * Doing this separately due to priority changes.
 *
 * @param object $morder The member order
 * 
 * @since 0.3
 */
function pmpropp_merge_checkout_after_checkout( $user_id, $morder ) {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Runs on pmpro_after_checkout; only checks for a chosen plan and restores this plugin's own saved order meta. Checkout submissions are verified by pmpro_checkout_nonce in PMPro core.
	// Don't run this code when no plan is chosen.
	if ( empty( $_REQUEST['pmpropp_chosen_plan'] ) ) {
		return;
	}

	$checkout_vars = get_pmpro_membership_order_meta( $morder->id, 'checkout_vars', true );

	if ( ! empty( $checkout_vars ) ) {
		$_REQUEST = array_merge( array_map( 'sanitize_text_field', $_REQUEST ), $checkout_vars );	
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// Delete the checkout var order meta as we no longer need it.
	delete_pmpro_membership_order_meta( $morder->id, 'checkout_vars' );
	
}
add_action( 'pmpro_after_checkout', 'pmpropp_merge_checkout_after_checkout', 1, 2 );

/**
 *  Remove payment plans when a discount code is applied.
 *
 * @param string $discount_code The discount code.
 * @param int    $discount_code_id The discount code ID.
 * @param int    $level_id The level ID.
 * @param object $code_level The level object.
 * @return void
 * @since 0.5
 *
 */
function pmpropp_remove_payment_plans_when_discount_code_applied( $discount_code, $discount_code_id, $level_id,
	$code_level ) {
	// If a valid discount code is applied, remove payment plans.
	if ( ! empty( $code_level ) ) {
		// Remove the payment plans from the checkout page.
		echo "jQuery( '#pmpropp_select_payment_plan' ).remove();";
	}
}
add_action( 'pmpro_applydiscountcode_return_js', 'pmpropp_remove_payment_plans_when_discount_code_applied', 10, 4 );

/**
 * Add payment plans to site health info
 *
 * @param object $membership_level The membership level object.
 * @return object $membership_level The membership level object with payment plans added if they exist.
 * @since 0.5
 *
 */
function pmpropp_add_payment_plans_to_site_health( $membership_level ) {
	//unset payment plan from level meta
	unset( $membership_level->meta[ 'payment_plan' ] );

	$payment_plans =  pmpropp_return_payment_plans( $membership_level->id );
	// If no payment plans, return the level as is.
	if ( empty( $payment_plans ) ) {
		return $membership_level;
	}
	$membership_level->payment_plans = $payment_plans;
	return $membership_level;
}
add_filter( 'pmpro_site_health_info_membership_level', 'pmpropp_add_payment_plans_to_site_health', 1, 1 );

/**
 * Function to add links to the plugin row meta
 */
function pmpropp_plugin_row_meta( $links, $file ) {
	if ( strpos( $file, 'pmpro-payment-plans.php' ) !== false ) {
		$new_links = array(
			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/add-ons/pmpro-payment-plans/' ) . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-payment-plans' ) ) . '">' . __( 'Docs', 'pmpro-payment-plans' ) . '</a>',
			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/support/' ) . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-payment-plans' ) ) . '">' . __( 'Support', 'pmpro-payment-plans' ) . '</a>',
		);
		$links     = array_merge( $links, $new_links );
	}
	return $links;
}
add_filter( 'plugin_row_meta', 'pmpropp_plugin_row_meta', 10, 2 );
