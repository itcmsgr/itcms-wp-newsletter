<?php // Neutral settings for the public screenshots.
update_option( 'itcmsgr_nl_general_options', array( 'sender_email_address' => 'news@example.com', 'sender_name' => 'Test Shop', 'reply_to' => 'help@example.com', 'enable_email_sending' => '1', 'welcome_email_content' => '' ) );
update_option( 'itcmsgr_nl_gdpr_options', array( 'enable_double_optin' => '1' ) );
update_option( 'itcmsgr_nl_form_options', array( 'block_subtitle' => '{coupon_amount} έκπτωση με την εγγραφή', 'terms_agree_content' => 'Επιθυμώ να λαμβάνω το newsletter και έχω διαβάσει την <a href="/privacy/">Πολιτική Απορρήτου</a>.', 'block_note' => 'Για αγορές από {coupon_minimum}, για {coupon_days} ημέρες.', 'accent' => '#1f4fa3' ) );
update_option( 'itcmsgr_nl_popup_options', array( 'enabled' => '1' ) );
update_option( 'itcmsgr_nl_coupon_options', array( 'enabled' => '1', 'amount' => '5', 'minimum' => '35', 'first_order' => '', 'exclude_sale' => '1' ) );
update_option( 'itcmsgr_nl_woocommerce_options', array( 'enable_subscribe_on_order' => '1' ) );
