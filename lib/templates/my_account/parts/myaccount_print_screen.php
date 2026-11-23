<?php
    defined( 'ABSPATH' ) || exit;

    // rbtemplate=print_label is rendered as a standalone page (no dashboard chrome)
    // by myaccount_dashboard.php before this template is reached, so there is no
    // print_label branch here.

    // Get current user data
    $user_id = $current_user->ID;

    if ( ! isset( $user_id ) || empty( $user_id ) || ! isset( $_GET['data-security'] ) || ! wp_verify_nonce( $_GET['data-security'], 'wcrb_nonce_printscreen' ) ) {
        echo esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
        exit();
    }
    //$dasboard     = WCRB_MYACCOUNT_DASHBOARD::getInstance();
    if ( ! isset( $_GET['job_id'] ) || ! $dasboard->have_job_access( sanitize_text_field( $_GET['job_id'] ) ) ) {
        echo esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
        exit();
    }
?>
<style type="text/css">
/* ===== Base Invoice Styles ===== */
.invoice-box {
    max-width: 800px;
    margin: auto;
    padding: 30px;
    border: 1px solid #eee;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
    font-size: 12px;
    line-height: 1.4;
    color: #555;
    background-color: #fff;
}
.invoice-box table {
    width: 100%;
    line-height: inherit;
    text-align: left;
}
.invoice-box table td {
    padding: 5px;
    vertical-align: top;
}
.invoice-box table tr td:nth-child(2) {
    text-align: right;
}
.invoice-box table .special_head td:nth-child(2) {
    text-align: left;
}
.invoice-box table tr.top table td {
    padding-bottom: 5px;
}
.invoice-box table tr.top table td.title,
.invoice-box table tr.top table div.title {
    font-size: 45px;
    line-height: 45px;
    color: #333;
}
.invoice-box table tr.information table td {
    padding-bottom: 15px;
}
.invoice-box table tr.heading td,
.invoice-box table tr.heading th {
    background: #eee;
    border-bottom: 1px solid #ddd;
    font-weight: bold;
}

/* ===== Job Details (rich text) ===== */
.invoice-box .wcrb_job_details {
    font-size: 12px;
    line-height: 1.5;
    color: #333;
}
.invoice-box .wcrb_job_details p,
.invoice-box .wcrb_job_details li,
.invoice-box .wcrb_job_details div:not(.special),
.invoice-box .wcrb_job_details span,
.invoice-box .wcrb_job_details strong,
.invoice-box .wcrb_job_details em,
.invoice-box .wcrb_job_details blockquote,
.invoice-box .wcrb_job_details pre,
.invoice-box .wcrb_job_details code,
.invoice-box .wcrb_job_details address {
    font-size: 12px;
    line-height: 1.5;
}
.invoice-box .wcrb_job_details h1 {
    font-size: 16px;
    margin-top: 16px;
    margin-bottom: 8px;
}
.invoice-box .wcrb_job_details h2 {
    font-size: 15px;
    margin-top: 14px;
    margin-bottom: 7px;
}
.invoice-box .wcrb_job_details h3 {
    font-size: 14px;
    margin-top: 12px;
    margin-bottom: 6px;
}
.invoice-box .wcrb_job_details h4 {
    font-size: 13px;
    margin-top: 10px;
    margin-bottom: 5px;
}
.invoice-box .wcrb_job_details h5 {
    font-size: 12.5px;
    margin-top: 8px;
    margin-bottom: 4px;
}
.invoice-box .wcrb_job_details h6 {
    font-size: 12px;
    margin-top: 6px;
    margin-bottom: 3px;
    font-weight: bold;
}
.invoice-box .wcrb_job_details p {
    margin: 0 0 10px;
}
.invoice-box .wcrb_job_details ul,
.invoice-box .wcrb_job_details ol {
    margin: 0 0 10px 20px;
    padding-left: 10px;
}
.invoice-box .wcrb_job_details li {
    margin-bottom: 4px;
}
.invoice-box .wcrb_job_details ul ul,
.invoice-box .wcrb_job_details ol ol,
.invoice-box .wcrb_job_details ul ol,
.invoice-box .wcrb_job_details ol ul {
    margin-bottom: 0;
}
.invoice-box .wcrb_job_details blockquote {
    margin: 10px 20px;
    padding: 5px 15px;
    border-left: 3px solid #ccc;
    font-style: italic;
    background-color: #f9f9f9;
}
.invoice-box .wcrb_job_details code {
    font-family: monospace;
    background: #f4f4f4;
    padding: 2px 4px;
    border-radius: 3px;
}
.invoice-box .wcrb_job_details pre {
    background: #f4f4f4;
    padding: 10px;
    border-radius: 4px;
    overflow-x: auto;
    font-family: monospace;
    font-size: 11px;
    margin: 10px 0;
}
.invoice-box .wcrb_job_details table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
    font-size: 12px;
}
.invoice-box .wcrb_job_details th,
.invoice-box .wcrb_job_details td {
    padding: 4px 0;
    text-align: left;
    vertical-align: top;
}
.invoice-box .wcrb_job_details th {
    background-color: #f2f2f2;
    font-weight: bold;
}
.invoice-box .wcrb_job_details a {
    color: #0066cc;
    text-decoration: underline;
}
.invoice-box .wcrb_job_details a:hover {
    text-decoration: none;
}
.invoice-box .wcrb_job_details img {
    max-width: 100%;
    height: auto;
    margin: 5px 0;
}
.invoice-box .wcrb_job_details hr {
    border: 0;
    height: 1px;
    background: #ddd;
    margin: 15px 0;
}
.invoice-box .wcrb_job_details address {
    font-style: normal;
    margin: 5px 0;
}

/* ===== Estimate / Heading Variants ===== */
.invoice-box table tr.heading.estimate td,
.invoice-box table tr.heading.estimate th {
    background: #000;
    border-bottom: 1px solid #ddd;
    font-weight: bold;
    padding-top: 7.5px;
    padding-bottom: 7.5px;
    text-align: center;
    font-size: 18px;
    color: #fff;
    letter-spacing: 3px;
}
.invoice-box table tr.details td {
    padding-bottom: 20px;
}
.invoice-box table tr.item-row td {
    border-bottom: 1px solid #eee;
}
.invoice-box table tr.total td:nth-child(2) {
    border-top: 2px solid #eee;
    font-weight: bold;
}
.invoice-box table tr.item-row .delme {
    display: none;
}
.invoice-box table tr.item-row td:nth-child(2) {
    text-align: left;
}
.invoice-box table tr.item-row td:last-child {
    text-align: right;
}
.invoice-box table tr.item-row td.text-left:last-child {
    text-align: left;
}
.invoice-box table tr.item-row td input {
    background: transparent;
    margin: 0;
    width: auto;
    padding: 0;
    height: auto;
    border: 0;
    max-width: 70px;
    min-width: auto;
}
.invoice-box table tr.heading .emptyhead {
    background-color: transparent;
}
.invoice-box table tr.item-row:last-child > td {
    border-bottom: 0;
}

/* ===== Totals Section ===== */
.invoice_totals table {
    border: 1px solid #ededed;
    max-width: 250px;
    text-align: right;
    float: right;
    margin-bottom: 15px;
}
.invoice_totals:after {
    clear: both;
    display: table;
    content: "";
}
.invoice-box:after {
    clear: both;
    display: table;
    content: "";
}
.invoice-items,
.invoice_totals,
.invoice_headers {
    font-size: 12px;
    line-height: 1.4;
}

/* ===== Buttons ===== */
.button.hidden-print {
    margin-top: 35px;
    float: right;
}

/* ===== Logo & Images ===== */
div.title img,
td.title img {
    height: 55px;
    width: auto;
}
.paymentReciept div.title img {
    height: 35px;
    width: auto;
}
.invoice-box.ticket-box div.titlelogo img.company_logo,
div.titlelogo img.company_logo {
    max-height: 55px;
    width: auto;
    max-width: auto;
    margin-bottom: 7px;
}
.ticket.titlelogo {
    text-align: center;
}

/* ===== Ticket (Thermal) Specific Styles ===== */
.invoice-box.ticket-box {
    width: 250px;
}
.invoice-box.ticket-box td,
.invoice-box.ticket-box th,
.invoice-box.ticket-box tr,
.invoice-box.ticket-box table {
    border-top: 1px solid #ededed;
    border-collapse: collapse;
}
.invoice-box.ticket-box .centered {
    text-align: center;
    align-content: center;
}
.text-left {
    text-align: left;
}
.text-right {
    text-align: right;
}
.invoice-box.ticket-box .ticket {
    width: 195px;
    max-width: 195px;
    margin: auto;
}
.invoice-box.ticket-box img {
    max-width: inherit;
    width: inherit;
}
.invoice-box.ticket-box .ticket.a5 {
    width: 100%;
    max-width: 100%;
    margin: auto;
}
.invoice-box.ticket-box .ticket.a5 img {
    max-width: 170px;
    width: 170px;
    margin: auto;
    height: auto;
    display: block;
    text-align: center;
}
#current_date {
    text-align: center;
}
.signature {
    background-color: #ededed;
}
.pickup {
    background-color: #ccc;
}
.pickup td,
.signature td {
    padding-top: 15px !important;
    padding-bottom: 15px !important;
}
/* Signature images on invoice: never exceed available width;
   a single signature is capped at half width, extras wrap. */
.signaturesdetails { display: block; width: 100%; }
.signaturesdetails tbody,
.signaturesdetails tr { display: block; width: 100%; }
.signaturesdetails td {
    display: inline-block;
    width: 50%;
    max-width: 50%;
    box-sizing: border-box;
    vertical-align: top;
}
.signaturesdetails img {
    max-width: 100%;
    width: auto;
    height: auto;
    display: block;
}

/* ===== Generic Helpers ===== */
.mb-twenty {
    margin-bottom: 20px !important;
}
.font-size-11,
.invoice-box.ticket-box .font-size-11 {
    font-size: 11px;
}
.address-side h2 {
    font-size: 14px;
}
.wcrb_ticket_head {
    background-color: #000;
    font-size: 15px;
    font-weight: 600;
    color: #fff;
    text-align: center;
    padding: 3px;
    margin: 3px;
    letter-spacing: 1px;
}
.wcrb_invoice_label {
    margin: 0;
    font-size: 19px;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 7px;
    letter-spacing: 1px;
}
p.label_box {
    font-size: 12px;
}
.invoice-box table.paymentRecieptTable td p strong,
.invoice-box table.paymentRecieptTable td p span {
    margin-right: 8px;
}
.invoice-box table.paymentRecieptTable td p {
    padding: 0;
    margin: 0;
    border-bottom: 1px solid #000;
}
.invoice-box table.paymentRecieptTable tr td:nth-child(2) {
    text-align: left;
}
.invoice-box table.paymentRecieptTable td {
    margin: 0;
    padding: 10px;
}

/* ===== Right-to-left (invoice, receipt, work order) =====
 *
 * The invoice markup is built from <table> layouts with physical
 * `text-align: left` / `float: right` rules, so in an RTL locale the columns,
 * the label/value pairs and the totals block all came out mirrored wrongly:
 * column headers stayed in LTR order while the cells were laid out RTL, the
 * "Label: value" pairs reversed around the colon, and the totals table floated
 * to the wrong side.
 *
 * Everything here is scoped to `html[dir="rtl"]`, so LTR invoices are untouched.
 * Numeric columns (prices, quantities, totals) are deliberately kept LTR so the
 * digits and the currency symbol never swap sides.
 */
html[dir="rtl"] .invoice-box {
    direction: rtl;
    text-align: right;
}

/* Tables follow the document direction: the first column starts on the right. */
html[dir="rtl"] .invoice-box table {
    direction: rtl;
    text-align: right;
}

html[dir="rtl"] .invoice-box table td,
html[dir="rtl"] .invoice-box table th {
    text-align: right;
}

/* The second cell of a two-column row is the *value* — in RTL it sits on the
   left, so it is start-aligned on its own side rather than pushed right. */
html[dir="rtl"] .invoice-box table tr td:nth-child(2) {
    text-align: left;
}

html[dir="rtl"] .invoice-box table .special_head td:nth-child(2) {
    text-align: right;
}

/* Item rows must line up under their own header cell. The LTR sheet aligns
   `:nth-child(2)` left and `:last-child` right, which in RTL pushed the values
   under the neighbouring column. Mirror that per position instead. */
html[dir="rtl"] .invoice-box table tr.item-row td:nth-child(2) {
    text-align: right;
}

html[dir="rtl"] .invoice-box table tr.item-row td:last-child {
    text-align: left;
}

html[dir="rtl"] .invoice-box table tr.item-row td.text-left:last-child {
    text-align: left;
}

/* Label/value pairs (`<strong>Label</strong>: value`).
 *
 * Printed as `<span class="wcrb-lv"><span class="wcrb-lv-label">…</span>…`.
 * Note that the print output is run through wp_kses() with the plugin's allow
 * list: <bdi> is stripped and `dir` is dropped from <span>, so bidi isolation
 * attributes are not an option here. A flex box keeps the label (with its
 * colon) and the value as two separate items in document order, which is what
 * actually stops `سفارش #: 0361` from printing as `0361 :# سفارش`.
 */
/*
 * Long values (the postal address is the usual one) must wrap *away* from the
 * label, not push it onto a line of its own — an inline-flex box broke at the
 * gap, stranding `آدرس:` above its value. A block box with the label rendered
 * inline keeps "Label:" and the first line of the value together, and lets the
 * value wrap underneath on its own side.
 */
.invoice-box .wcrb-lv,
.address-side .wcrb-lv {
    display: block;
    max-width: 100%;
}

/*
 * A label/value row is a block, so the markup's trailing <br> is redundant.
 *
 * Each row is emitted as "<span class=wcrb-lv>…</span><br>". Because the span
 * is display:block it already ends the line, and the <br> then adds a second,
 * empty line — the gap seen on printed invoices and PDFs. Hiding the break
 * right after a block row closes that gap while leaving every other <br>
 * (real line breaks inside text) untouched.
 */
.invoice-box .wcrb-lv + br,
.address-side .wcrb-lv + br,
.invoice-box .wcrb-lv-list + br,
.address-side .wcrb-lv-list + br {
    display: none !important;
}

/*
 * Line breaks must not add vertical space inside the invoice text blocks.
 *
 * A <br> is a line box, so it inherits the container's line-height: at
 * line-height 1.4-1.5 on a 12px font each break added ~17px of blank space,
 * and inside the 45px title it added more. Collapsing the line box keeps the
 * break (the text still starts on a new line) without the extra height.
 */
.invoice-box br,
.repair-box br,
.repair_box br {
    line-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
}

.invoice-box .wcrb-lv-label,
.address-side .wcrb-lv-label {
    font-weight: bold;
    white-space: nowrap;
    margin-inline-end: .25em;
}

.invoice-box .wcrb-lv-value,
.address-side .wcrb-lv-value {
    /* Inline (not block) so the value continues on the label's line and only
       wraps after it runs out of room. */
    display: inline;
    min-width: 0;
    overflow-wrap: anywhere;
}

/* In RTL the label still leads from the right; flex keeps that order, so only
   the line alignment has to be set. */
html[dir="rtl"] .invoice-box .wcrb-lv,
html[dir="rtl"] .address-side .wcrb-lv {
    display: inline-flex;
}

/* Headings and section titles. */
html[dir="rtl"] .invoice-box h1,
html[dir="rtl"] .invoice-box h2,
html[dir="rtl"] .invoice-box h3,
html[dir="rtl"] .invoice-box h4,
html[dir="rtl"] .invoice-box h5,
html[dir="rtl"] .invoice-box h6,
html[dir="rtl"] .invoice-box .ticket.titlelogo {
    text-align: right;
}

html[dir="rtl"] .invoice-box .ticket.titlelogo {
    text-align: center;
}

/* Rich-text job details: list bullets and blockquote bars flip sides. */
html[dir="rtl"] .invoice-box .wcrb_job_details {
    text-align: right;
}

html[dir="rtl"] .invoice-box .wcrb_job_details ul,
html[dir="rtl"] .invoice-box .wcrb_job_details ol {
    margin: 0 20px 10px 0;
    padding-right: 10px;
    padding-left: 0;
}

html[dir="rtl"] .invoice-box .wcrb_job_details blockquote {
    border-left: 0;
    border-right: 3px solid #ccc;
}

/* ===== Totals =====
   The block floats to the inline end (left in RTL), as it does in LTR. */
html[dir="rtl"] .invoice_totals table {
    float: left;
    text-align: right;
}

/* Inside the totals table the *last* cell is the amount and must keep its
   digits LTR while sitting on the left; the label stays right-aligned. */
html[dir="rtl"] .invoice_totals table th {
    text-align: right;
}

html[dir="rtl"] .invoice_totals table td {
    text-align: left;
    direction: ltr;
    unicode-bidi: isolate;
}

/* Action buttons follow the content flow instead of hugging the right edge. */
html[dir="rtl"] .button.hidden-print {
    float: left;
}

/* Company / customer block: the address column leads from the right. */
html[dir="rtl"] .address-side,
html[dir="rtl"] .company_info,
html[dir="rtl"] .company_info.large_invoice {
    text-align: right;
}

html[dir="rtl"] .company_logo_wrap {
    text-align: right;
}

/* The logo and the address swap visual sides in RTL. */
html[dir="rtl"] .company_info {
    flex-direction: row-reverse;
}

/* Thermal receipt: keep the narrow ticket centred but align its text RTL. */
html[dir="rtl"] .invoice-box.ticket-box .centered {
    text-align: center;
}

/* Money values: digits and symbol stay LTR as one isolated run, so
   "1,000,000 تومان" cannot reorder into "تومان 1,000,000" per fragment. */
html[dir="rtl"] .invoice-box .price,
html[dir="rtl"] .invoice-box td.price,
html[dir="rtl"] .invoice-box .invoice_totals td {
    direction: ltr;
    unicode-bidi: isolate;
}

/* Terms / disclaimer block: follows the document direction so it reads from the
   right instead of sitting flush-left in an otherwise RTL sheet. */
html[dir="rtl"] .invoice-box .wcrb_print_terms_conditions,
html[dir="rtl"] .invoice-box .wcrb_print_terms_conditions p,
html[dir="rtl"] .invoice-box .wcrb_print_terms_conditions ul,
html[dir="rtl"] .invoice-box .wcrb_print_terms_conditions ol {
    text-align: right;
    direction: rtl;
}

html[dir="rtl"] .invoice-box .signatureblock,
html[dir="rtl"] .invoice-box .wcrb_job_qrcode_wrap {
    text-align: center;
}

/* Device list on the receipt: bullets follow the text direction. */
.invoice-box .wcrb-lv-list {
    margin: 2px 0 0;
    padding-inline-start: 1.1em;
    padding-inline-end: 0;
    list-style-position: outside;
}

html[dir="rtl"] .invoice-box .wcrb-lv-list {
    padding-right: 1.1em;
    padding-left: 0;
    text-align: right;
}

.invoice-box .wcrb-lv-list li {
    margin: 0;
}

/* ===== Print Styles ===== */
@media print {
    @page {
        margin: 2cm;
    }
    body {
        padding: 20px;
    }
    .invoice-box {
        box-shadow: none !important;
        border: 0 !important;
        padding: 0 !important;
    }
    .wcrb_print_terms_conditions {
        padding: 20px;
        page-break-before: always;
    }
    .dashboard-content.wcrb_print_template {
        padding: 0 !important;
    }
    #screen-meta,
    #wpfooter,
    #adminmenuwrap,
    #adminmenuwrap *,
    #adminmenuback,
    #adminmenuback * {
        display: none !important;
        width: 0;
    }
    #wpcontent {
        padding: 0 !important;
        margin-left: 0 !important;
    }
    .invoice-box,
    .invoice-box.ticket-box,
    .invoice-box.ticket-box .ticket {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        border: 0 !important;
        box-shadow: none !important;
        background-color: transparent;
        float: left;
    }
    #wpbody-content {
        padding-bottom: 0;
    }
    body {
        min-width: auto;
        max-width: 100%;
        min-height: unset;
        height: auto;
    }
    #wpwrap {
        min-height: unset;
    }
    html.wp-toolbar {
        padding-top: 0;
    }
    .hidden-print,
    .hidden-print * {
        display: none !important;
    }
}
</style>
<!-- Dashboard Content -->
<main class="dashboard-content container-fluid py-4 wcrb_print_template">
<?php
    $the_order_id = sanitize_text_field( $_GET['job_id'] );

    if ( isset( $_GET["email_customer"] ) && $_GET["email_customer"] == 'yes' ) {
        // Estimates send their own email (estimate template + approve/reject
        // links). The job-status sender refuses rep_estimates, which is why this
        // screen used to say "sent" while nothing went out.
        if ( 'rep_estimates' === get_post_type( $the_order_id ) && ! empty( $GLOBALS['WCRB_ESTIMATES_OBJ'] ) ) {
            $email_result = $GLOBALS['WCRB_ESTIMATES_OBJ']->wcrb_send_estimate_email( $the_order_id );
            $email_notice = $email_result['message'];
        } else {
            $email_sent   = wc_cr_send_customer_update_email( $the_order_id, true );
            $email_notice = $email_sent
                ? esc_html__( 'Email have been sent to the customer.', 'computer-repair-shop' )
                : esc_html__( 'Email could not be sent. Please check the mail settings.', 'computer-repair-shop' );
        }
        echo '<h2>' . esc_html( $email_notice ) . '</h2>';
    }
    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'print-invoice' ) {
        if ( isset( $_GET['print_size'] ) && $_GET['print_size'] == 'thermal_invoice' ) {
			//Thermal Invoice to print.
			$generatedHTML 	= wc_print_thermal_invoice( $the_order_id, 'print' );
		} else {
			//Let's call or Print our order Invoice Here.
			$generatedHTML 	= wc_print_order_invoice( $the_order_id, 'print' );
        }

        if ( isset( $_GET['dl_pdf'] ) && $_GET['dl_pdf'] == 'yes' ) {
            $WCRB_PDF_MAKER = WCRB_PDF_MAKER::getInstance();
            $WCRB_PDF_MAKER->generate_repair_estimate_invoice( $the_order_id, '' );
        }
        echo wp_kses( $generatedHTML, $allowedHTML );
    }

    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'work-order' ) {
        // Repair Order route (mirrors admin.php?page=wc_computer_repair_print&print_type=repair_order).
        // repair_order_type=invoice_type renders the invoice-style work order, anything
        // else (pos_type / thermal) renders the customer-signed Job Contract.
        $allowed = wc_return_allowed_tags();
        $repair_order_type = get_option( 'repair_order_type' );
        $repair_order_type = isset( $_GET['repair_order_type'] ) ? sanitize_text_field( $_GET['repair_order_type'] ) : $repair_order_type;

        // Download the work order as a PDF (invoice-type work order only — the
        // contract has no PDF render). Streams and exits.
        if ( 'invoice_type' === $repair_order_type
            && isset( $_GET['dl_pdf'] ) && 'yes' === $_GET['dl_pdf']
            && class_exists( 'WCRB_PDF_MAKER' ) ) {
            WCRB_PDF_MAKER::getInstance()->generate_repair_estimate_invoice( $the_order_id, '', 'work_order' );
        }

        if ( 'invoice_type' === $repair_order_type && function_exists( 'wcrb_print_large_work_order' ) ) {
            $generatedHTML = wcrb_print_large_work_order( $the_order_id, 'print' );
        } elseif ( function_exists( 'wc_print_repair_order' ) ) {
            $generatedHTML = wc_print_repair_order( $the_order_id );
        } else {
            $generatedHTML = '';
        }

        echo wp_kses( $generatedHTML, $allowed );
        // No extra Print button here: both work-order renderers already output their
        // own #btnPrint (bound in wcrb_ajax.js), so appending another duplicated it.
    }

    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'print-ticket' ) {
        // Repair Ticket (mirrors admin.php?page=wc_computer_repair_print&print_type=repair_ticket).
        $allowed = wc_return_allowed_tags();

        if ( class_exists( 'WCRB_REPAIR_TICKET' ) ) {
            $ticket_obj    = WCRB_REPAIR_TICKET::getInstance();
            $generatedHTML = $ticket_obj->print_repair_ticket( $the_order_id );
            echo wp_kses( $generatedHTML, $allowed );
            // No extra Print button here: print_repair_ticket() already outputs its own
            // #btnPrint (bound in wcrb_ajax.js), so appending another duplicated it.
        }
    }

    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'evaluation_report' ) {
        $eval_action   = ( isset( $_GET['eval_action'] ) && $_GET['eval_action'] === 'email' ) ? 'email' : 'print';
        $generatedHTML = wc_print_evaluation_report( $the_order_id, 'print' === $eval_action );
        echo wp_kses( $generatedHTML, $allowedHTML );
    }

    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'payment_receipt' ) {
        global $wpdb, $WCRB_EMAILS, $PAYMENT_STATUS_OBJ;

        $payment_id     = isset( $_GET['payment_id'] ) ? intval( $_GET['payment_id'] ) : 0;
        $receipt_action = ( isset( $_GET['receipt'] ) && $_GET['receipt'] === 'email' ) ? 'email' : 'print';

        $payment_row = $payment_id
            ? $wpdb->get_row( $wpdb->prepare( "SELECT order_id FROM {$wpdb->prefix}wc_cr_payments WHERE payment_id = %d", $payment_id ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            : null;

        if ( $payment_row && (int) $payment_row->order_id === (int) $the_order_id && $PAYMENT_STATUS_OBJ ) {
            $receipt_html = $PAYMENT_STATUS_OBJ->print_reciept( $payment_id );

            if ( 'email' === $receipt_action ) {
                $customer_id = get_post_meta( $the_order_id, '_customer', true );
                $user        = $customer_id ? get_user_by( 'id', $customer_id ) : false;
                $user_email  = $user ? $user->user_email : '';

                if ( ! empty( $user_email ) ) {
                    $WCRB_EMAILS->send_email( $user_email, esc_html__( 'Thank you for your payment', 'computer-repair-shop' ), wp_kses( $receipt_html, $allowedHTML ), '' );
                    echo wp_kses( $receipt_html, $allowedHTML );
                    echo '<h2>' . esc_html__( 'Email sent', 'computer-repair-shop' ) . '</h2>';
                } else {
                    echo esc_html__( 'No email found for the customer.', 'computer-repair-shop' );
                }
            } else {
                echo wp_kses( $receipt_html, $allowedHTML );
                echo '<div style="max-width:800px;margin:auto;padding:15px;"><button id="btnPrint" class="hidden-print btn btn-primary" onclick="window.print();">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button></div>';
            }
        } else {
            echo esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' );
        }
    }

    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'customer_job' ) {
        $the_order_id     = sanitize_text_field( $_GET["order_id"] );
		$case_number      = get_post_meta( $the_order_id, '_case_number', true );
		$curr_case_number = ( isset( $_GET["wc_case_number"] ) ) ? sanitize_text_field( $_GET["wc_case_number"] ) : "";

        if($case_number != $curr_case_number) {
            $generatedHTML = esc_html__("You do not have permission to view this record.", "computer-repair-shop");
        } else {
            $order_id = $the_order_id;
            $_GET['my_account'] = 'yes';
            $generatedHTML = "<div class='callout success'><div class='orderstatusholder'>";
            $generatedHTML .= wcrb_return_job_history_bootstrap( $order_id, 'active' );
            $generatedHTML .= '</div></div>';
            $generatedHTML .= wc_computer_repair_print_functionality(TRUE);
        }
        $permalink = get_permalink(); // Gets current post's URL
        $url_with_args = add_query_arg( array( 'screen' => 'jobs' ), $permalink );
        $print_url     = add_query_arg( array(
                                            'wc_case_number' => $case_number,
                                            'screen'         => 'print-screen',
                                            'job_id'         => $the_order_id,
                                            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                                            'rbtemplate'       => 'print-invoice'
                                        ), $permalink );
        
        $generatedHTML .= '<div class="aligncenter mt-25">
                            <a class="hidden-print btn btn-primary" href="' . esc_url( $print_url ) . '">' . esc_html__( 'Print Job Invoice', 'computer-repair-shop' ) . '</a>
                            <a class="hidden-print btn btn-primary" href="' . esc_url( $url_with_args ) . '">' . esc_html__( 'Go Back', 'computer-repair-shop' ) . '</a>
                          </div>';

        echo wp_kses( $generatedHTML, $allowedHTML );
    } //End template customer job add msg and timeline

    //Next service date tags (integrated next service search tab).
    if ( isset( $_GET['rbtemplate'] ) && $_GET['rbtemplate'] == 'nextcleandate' && function_exists( 'wcrb_find_customers_by_zip_address' ) ) { ?>
    <style type="text/css">
        /* ===== Next Service Date Tags ===== */
.wcrb_print_tags_wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    justify-content: flex-start;
    padding: 20px;
}

.wcrb_clean_tag {
    width: 380px;
    min-height: 190px;
    background: #ffffff;
    border: 2px solid #000;
    border-radius: 8px;
    padding: 12px 14px;
    box-sizing: border-box;
    page-break-inside: avoid;
    break-inside: avoid;
    position: relative;
    color: #222;
    font-size: 12px;
    line-height: 1.35;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.wcrb_tag_header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #000;
    padding-bottom: 6px;
    margin-bottom: 8px;
}

.wcrb_tag_title {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.wcrb_tag_jobid {
    font-size: 12px;
    font-weight: 700;
    background: #000;
    color: #fff;
    padding: 2px 8px;
    border-radius: 4px;
}

.wcrb_tag_body {
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.wcrb_tag_qr {
    flex: 0 0 110px;
    text-align: center;
}

.wcrb_tag_qr img {
    width: 105px;
    height: 105px;
    display: block;
    margin: 0 auto;
}

.wcrb_tag_qr_label {
    font-size: 9px;
    color: #555;
    margin-top: 3px;
    line-height: 1.2;
    text-align: center;
}

.wcrb_tag_info {
    flex: 1 1 auto;
    min-width: 0;
}

.wcrb_tag_line {
    margin-bottom: 3px;
    word-wrap: break-word;
    overflow-wrap: anywhere;
}

.wcrb_tag_label {
    color: #666;
    font-weight: 600;
}

.wcrb_tag_device strong,
.wcrb_tag_next strong {
    font-size: 13px;
    color: #000;
}

.wcrb_tag_next {
    margin-top: 4px;
    padding-top: 4px;
    border-top: 1px dashed #ccc;
}

.wcrb_tag_footer {
    position: absolute;
    bottom: 6px;
    right: 12px;
    font-size: 10px;
    color: #777;
    letter-spacing: 0.5px;
}

/* Print behaviour */
@media print {
    .wcrb_print_tags_wrap {
        display: block;
        padding: 0;
        gap: 0;
    }
    .wcrb_clean_tag {
        width: 100%;
        max-width: 100%;
        margin-bottom: 12px;
        box-shadow: none;
        page-break-inside: avoid;
        page-break-after: always;
    }
    .wcrb_clean_tag:last-child {
        page-break-after: auto;
    }
    .hidden-print,
    .hidden-print * {
        display: none !important;
    }
}
</style>
<?php
        $clean_zip     = isset( $_GET['clean_zip'] )     ? sanitize_text_field( $_GET['clean_zip'] )     : '';
        $clean_address = isset( $_GET['clean_address'] ) ? sanitize_text_field( $_GET['clean_address'] ) : '';
        $tags_job_id   = isset( $_GET['job_id'] )        ? absint( $_GET['job_id'] )                     : 0;

        // Use the configured labels so the tags match the rest of the plugin.
        $wc_device_label       = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $next_service_label    = ( function_exists( 'wcrb_get_label' ) ) ? wcrb_get_label( 'nextservice_date', 'first' ) : esc_html__( 'Next service date', 'computer-repair-shop' );
        $next_service_label_lc = ( function_exists( 'wcrb_get_label' ) ) ? wcrb_get_label( 'nextservice_date', 'none' ) : esc_html__( 'next service date', 'computer-repair-shop' );

        // Show the Pro activation banner on the tags until the plugin is activated.
        $wcrb_tag_pro_banner = ( function_exists( 'wc_rs_license_state' ) && ! wc_rs_license_state() )
            ? wcrb_pro_required_notice( esc_html__( 'Pro Feature Plugin Activation Required', 'computer-repair-shop' ) )
            : '';

        /*
         * Opened from a job: work out what is missing and say so, instead of printing
         * a blank tag. The job screen keeps a single, always-visible button.
         */
        $wcrb_tags_finished = false;

        if ( $tags_job_id ) {
            $wcrb_ns_problem = wcrb_next_service_tags_problem( $tags_job_id );

            if ( '' !== $wcrb_ns_problem ) {
                $my_account_page_id = get_option( 'wc_rb_my_account_page_id' );
                $my_account_url     = $my_account_page_id ? get_permalink( $my_account_page_id ) : home_url();

                $repair_label_url = add_query_arg(
                    array(
                        'rbtemplate'    => 'print_label',
                        'screen'        => 'print-screen',
                        'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                        'job_id'        => $tags_job_id,
                    ),
                    $my_account_url
                );

                echo '<div class="wcrb_tags_problem" style="max-width:620px;margin:40px auto;padding:24px;border:1px solid #f0c36d;background:#fff8e5;border-radius:8px;text-align:left;">';
                echo '<h2 style="margin-top:0;">' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'Cannot print %s tags', 'computer-repair-shop' ), strtolower( $next_service_label ) ) ) . '</h2>';
                echo '<p style="font-size:15px;line-height:1.6;">' . esc_html( $wcrb_ns_problem ) . '</p>';
                echo '<p><a class="button button-primary" href="' . esc_url( $repair_label_url ) . '" target="_blank">' . esc_html__( 'Print Repair Label instead', 'computer-repair-shop' ) . '</a></p>';
                echo '</div>';

                /*
                 * A `return` in an included template only leaves the include, so mark
                 * the render as finished and skip the tag markup below explicitly.
                 */
                $wcrb_tags_finished = true;
            }

            if ( empty( $wcrb_tags_finished ) ) {
                // Valid: use this job's customer directly, no address lookup needed.
                $ns_customer = (int) get_post_meta( $tags_job_id, '_customer', true );
                if ( $ns_customer ) {
                    $customers = array( $ns_customer );
                    // Keep the QR/link args populated when the details exist.
                    $clean_zip     = (string) get_user_meta( $ns_customer, 'billing_postcode', true );
                    $clean_address = (string) get_user_meta( $ns_customer, 'billing_address_1', true );
                }
            }
        }

        // Opened from a job: the customer is already known.
        if ( $tags_job_id && empty( $customers ) && ! empty( $ns_customer ) ) {
            $customers = array( (int) $ns_customer );
        }

        if ( empty( $wcrb_tags_finished ) && ( ! empty( $customers ) || ( ! empty( $clean_zip ) && ! empty( $clean_address ) ) ) ) {

            // Build the base URL for the QR code
            $my_account_page_id = get_option( 'wc_rb_my_account_page_id' );
            $my_account_url     = $my_account_page_id ? get_permalink( $my_account_page_id ) : home_url();

            /*
             * QR code target: link back to the public search tab with the details
             * the shop actually asks for. Only the enabled fields are included, so
             * the link matches the My Account settings instead of the old
             * zip + address behaviour.
             */
            $qr_args       = array( 'next_service' => 'yes' );
            $ns_fields_cfg = function_exists( 'wcrb_next_service_search_fields' ) ? wcrb_next_service_search_fields() : array();
            $ns_cust       = ! empty( $customers ) ? (int) $customers[0] : 0;

            if ( $ns_cust ) {
                $ns_user  = get_userdata( $ns_cust );
                $ns_email = $ns_user ? (string) $ns_user->user_email : '';
                $ns_phone = (string) get_user_meta( $ns_cust, 'billing_phone', true );

                if ( 'yes' === ( $ns_fields_cfg['email'] ?? 'no' ) && '' !== $ns_email ) {
                    $qr_args['clean_email'] = $ns_email;
                }
                if ( 'yes' === ( $ns_fields_cfg['phone'] ?? 'no' ) && '' !== $ns_phone ) {
                    $qr_args['clean_phone'] = $ns_phone;
                }
                if ( 'yes' === ( $ns_fields_cfg['address'] ?? 'no' ) ) {
                    $qr_args['clean_address'] = (string) get_user_meta( $ns_cust, 'billing_address_1', true );
                }
                if ( 'yes' === ( $ns_fields_cfg['zip'] ?? 'no' ) ) {
                    $qr_args['clean_zip'] = (string) get_user_meta( $ns_cust, 'billing_postcode', true );
                }
            }

            $qr_base_url = add_query_arg( $qr_args, $my_account_url );

            // Only look up by address when the page was opened without a job.
            if ( empty( $customers ) ) {
                $customers = wcrb_find_customers_by_zip_address( $clean_zip, $clean_address );
            }

            if ( empty( $customers ) ) {
                echo '<h2 class="text-center">' . esc_html__( 'No customers found for this address.', 'computer-repair-shop' ) . '</h2>';
            } else {

                $today    = current_time( 'Y-m-d' );
                $max_days = 365;
                $tags_html = '';
                $tag_count = 0;

                foreach ( $customers as $customer_id ) {

                    $user = get_userdata( $customer_id );
                    if ( ! $user ) {
                        continue;
                    }

                    $first_name   = $user->first_name ?? '';
                    $last_name    = $user->last_name  ?? '';
                    $theFullName  = trim( $first_name . ' ' . $last_name );
                    $email        = $user->user_email ?? '';
                    $phone_number = get_user_meta( $customer_id, 'billing_phone', true );
                    $company      = get_user_meta( $customer_id, 'billing_company', true );
                    $tax          = get_user_meta( $customer_id, 'billing_tax', true );

                    $customer_address = get_user_meta( $customer_id, 'billing_address_1', true );
                    $customer_city    = get_user_meta( $customer_id, 'billing_city', true );
                    $customer_zip     = get_user_meta( $customer_id, 'billing_postcode', true );
                    $state            = get_user_meta( $customer_id, 'billing_state', true );
                    $country          = get_user_meta( $customer_id, 'billing_country', true );

                    // Full customer address for tag
                    $full_address = trim(
                        $customer_address . ', ' .
                        $customer_zip
                    );

                    // Get jobs for this customer with a next_service_date
                    $jobs = get_posts(
                        array(
                            'post_type'      => 'rep_jobs',
                            'posts_per_page' => -1,
                            'post_status'    => array( 'publish', 'pending', 'draft', 'private', 'future' ),
                            'meta_query'     => array(
                                array(
                                    'key'     => '_customer',
                                    'value'   => $customer_id,
                                    'compare' => '=',
                                ),
                                array(
                                    'key'     => '_next_service_date',
                                    'compare' => 'EXISTS',
                                ),
                                array(
                                    'key'     => '_next_service_date',
                                    'value'   => '',
                                    'compare' => '!=',
                                ),
                            ),
                        )
                    );

                    if ( empty( $jobs ) ) {
                        continue;
                    }

                    foreach ( $jobs as $job ) {

                        $job_id       = $job->ID;
                        $next_service = get_post_meta( $job_id, '_next_service_date', true );

                        if ( empty( $next_service ) ) {
                            continue;
                        }

                        // Only show if next service is within the next 365 days
                        $diff = strtotime( $next_service ) - strtotime( $today );
                        $days = round( $diff / DAY_IN_SECONDS );
                        if ( $days < 0 || $days > $max_days ) {
                            continue;
                        }

                        // Job display data
                        $formatted_job_id = $job_id;
                        if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
                            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                            $job_data     = $jobs_manager->get_job_display_data( $job_id );
                            if ( ! empty( $job_data['formatted_job_number'] ) ) {
                                $formatted_job_id = $job_data['formatted_job_number'];
                            }
                        }

                        $case_number = get_post_meta( $job_id, '_case_number', true );

                        // Loop through devices
                        $current_devices = get_post_meta( $job_id, '_wc_device_data', true );
                        if ( ! is_array( $current_devices ) || empty( $current_devices ) ) {
                            continue;
                        }

                        foreach ( $current_devices as $device_data ) {

                            $device_post_id = isset( $device_data['device_post_id'] ) ? $device_data['device_post_id'] : 0;
                            $device_label   = $device_post_id ? return_device_label( $device_post_id ) : esc_html__( 'Device', 'computer-repair-shop' );

                            $next_service_display = date_i18n( get_option( 'date_format' ), strtotime( $next_service ) );

                            // QR code points back to the Clean Date tab for this address
                            $qr_text  = rawurlencode( $qr_base_url );
                            $qr_image = 'https://quickchart.io/qr?text=' . $qr_text . '&size=150&margin=1';

                            // Optional: QR code for the job status check link if available
                            $status_check_link = '';
                            if ( function_exists( 'wc_rb_return_status_check_link' ) ) {
                                $status_check_link = wc_rb_return_status_check_link( $job_id );
                            }

                            // ---- Build the tag markup ----
                            $tags_html .= '<div class="wcrb_clean_tag">';

                            // Pro activation banner on top of the tag.
                            if ( ! empty( $wcrb_tag_pro_banner ) ) {
                                $tags_html .= $wcrb_tag_pro_banner;
                            }

                            $tags_html .= '<div class="wcrb_tag_header">';
                            $tags_html .= '<div class="wcrb_tag_title">' . esc_html( sprintf( /* translators: %s: next service date label from Settings */ __( '%s Reminder', 'computer-repair-shop' ), $next_service_label ) ) . '</div>';
                            $tags_html .= '<div class="wcrb_tag_jobid">' . esc_html( $formatted_job_id ) . '</div>';
                            $tags_html .= '</div>';

                            $tags_html .= '<div class="wcrb_tag_body">';

                            // Left: QR code
                            $tags_html .= '<div class="wcrb_tag_qr">';
                            $tags_html .= '<img src="' . esc_url( $qr_image ) . '" alt="QR Code" />';
                            $tags_html .= '<div class="wcrb_tag_qr_label">' . esc_html__( 'Scan for upcoming services', 'computer-repair-shop' ) . '</div>';
                            $tags_html .= '</div>';

                            // Right: details
                            $tags_html .= '<div class="wcrb_tag_info">';

                            if ( ! empty( $theFullName ) ) {
                                $tags_html .= '<div class="wcrb_tag_line"><span class="wcrb_tag_label">' . esc_html__( 'Customer', 'computer-repair-shop' ) . ':</span> ' . esc_html( $theFullName ) . '</div>';
                            }
                            if ( ! empty( $company ) ) {
                                $tags_html .= '<div class="wcrb_tag_line"><span class="wcrb_tag_label">' . esc_html__( 'Company', 'computer-repair-shop' ) . ':</span> ' . esc_html( $company ) . '</div>';
                            }
                            if ( ! empty( $full_address ) ) {
                                $tags_html .= '<div class="wcrb_tag_line wcrb_tag_address"><span class="wcrb_tag_label">' . esc_html__( 'Address', 'computer-repair-shop' ) . ':</span> ' . esc_html( $full_address ) . '</div>';
                            }

                            $tags_html .= '<div class="wcrb_tag_line wcrb_tag_device"><span class="wcrb_tag_label">' . esc_html( $wc_device_label ) . ':</span> <strong>' . esc_html( $device_label ) . '</strong></div>';

                            $tags_html .= '<div class="wcrb_tag_line wcrb_tag_next"><span class="wcrb_tag_label">' . esc_html( $next_service_label ) . ':</span> <strong>' . esc_html( $next_service_display ) . '</strong></div>';

                            if ( ! empty( $case_number ) ) {
                                $tags_html .= '<div class="wcrb_tag_line"><span class="wcrb_tag_label">' . esc_html__( 'Case Number', 'computer-repair-shop' ) . ':</span> ' . esc_html( $case_number ) . '</div>';
                            }

                            $tags_html .= '</div>'; // .wcrb_tag_info
                            $tags_html .= '</div>'; // .wcrb_tag_body

                            $tags_html .= '<div class="wcrb_tag_footer">';
                            $tags_html .= esc_html( get_bloginfo( 'name' ) );
                            $tags_html .= '</div>';

                            $tags_html .= '</div>'; // .wcrb_clean_tag

                            $tag_count++;
                        }
                    }
                }

                // Output
                if ( $tag_count > 0 ) {
                    echo '<div class="wcrb_print_tags_wrap">';

                    echo '<div class="hidden-print text-center mb-4">';
                    echo '<button type="button" class="btn btn-primary btn-lg" onclick="window.print();">';
                    echo '<i class="bi bi-printer"></i> ' . esc_html__( 'Print Tags', 'computer-repair-shop' );
                    echo '</button>';
                    echo '</div>';

                    // Wrap output in wp_kses with a permissive tag list
                    $allowed = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : array();
                    echo wp_kses( $tags_html, $allowed );

                    echo '</div>';
                } else {
                    echo '<h2 class="text-center">' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'No upcoming %s found for this address.', 'computer-repair-shop' ), $next_service_label_lc ) ) . '</h2>';
                }
            }
        } elseif ( empty( $wcrb_tags_finished ) ) {
            /*
             * Only half-wrong input lands here: a manual visit with no job opened and
             * no address details. When a job was opened, its own explanation above is
             * the only message the user should see.
             */
            echo '<h2 class="text-center">' . esc_html__( 'Missing zip code or address.', 'computer-repair-shop' ) . '</h2>';
        }
    }
    //Next service date tags - End
?>
</main>