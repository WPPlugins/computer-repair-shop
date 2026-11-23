<?php
ob_start();
/**
 * This file handles the functions related to Reviews
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */
defined( 'ABSPATH' ) || exit;

use Dompdf\Dompdf;
use Dompdf\Options;

class WCRB_PDF_MAKER {

	private static $instance = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL )
			self::$instance = new WCRB_PDF_MAKER();
		return self::$instance;
	}

    function return_styles() {
        $the_styles = "<style>
            /* Import fonts for multi-language support */
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;700&display=swap');
            @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Hebrew:wght@400;700&display=swap');
            
            /* Base styles with better language support */
            * { 
                font-family: 'Noto Sans', 'Noto Sans Arabic', sans-serif; 
                box-sizing: border-box;
            }
            
            body, h1, h2, h3, h4, h5, h6, p, table, tr, td { 
                color: #2a2a2a; 
            }
            
            /* Invoice container */
            .invoice-box { 
                max-width: 800px; 
                margin: auto; 
                padding: 30px; 
                border: 1px solid #eee; 
                box-shadow: 0 0 10px rgba(0, 0, 0, .15); 
                font-size: 12px; 
                line-height: 1.1; 
                color: #555; 
                background-color: #FFF; 
            }
            
            /* Table styles */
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
            
            /*
             * Keep line breaks from adding vertical space.
             *
             * A <br> is a line box and inherits the container's line-height, so
             * each break added a blank ~13px line below the label rows and
             * inflated the space around the title. Collapsing the break's own
             * line box keeps the break itself (text still starts on a new
             * line) without the extra gap.
             *
             * Nothing structural is changed here: the label/value spans stay
             * inline in the PDF and the <br> is still what starts each row.
             */
            .invoice-box br,
            .repair-box br,
            .repair_box br {
                line-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
            }
            
            .invoice-box table .special_head td:nth-child(2) { 
                text-align: left; 
            }
            
            /* Table header styles */
            .invoice-box table tr.heading td,
            .invoice-box table tr.heading th { 
                background: #eee; 
                border-bottom: 1px solid #ddd; 
                font-weight: bold; 
            }
            
            /* Base container for job details inside invoice */
            .invoice-box .wcrb_job_details {
                font-size: 12px;
                line-height: 1.5;
                color: #333;
            }

            /* All text-based elements inherit font size */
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

            /* Headings – smallest possible, gradually larger */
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

            /* Paragraphs */
            .invoice-box .wcrb_job_details p {
                margin: 0 0 10px 0;
            }

            /* Lists */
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

            /* Blockquotes */
            .invoice-box .wcrb_job_details blockquote {
                margin: 10px 20px;
                padding: 5px 15px;
                border-left: 3px solid #ccc;
                font-style: italic;
                background-color: #f9f9f9;
            }

            /* Inline code & preformatted text */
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

            /* Tables */
            .invoice-box .wcrb_job_details table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
                font-size: 12px;
            }
            .invoice-box .wcrb_job_details th,
            .invoice-box .wcrb_job_details td {
                padding: 4px 0px;
                text-align: left;
                vertical-align: top;
            }
            .invoice-box .wcrb_job_details th {
                background-color: #f2f2f2;
                font-weight: bold;
            }

            /* Links */
            .invoice-box .wcrb_job_details a {
                color: #0066cc;
                text-decoration: underline;
            }
            .invoice-box .wcrb_job_details a:hover {
                text-decoration: none;
            }

            /* Images */
            .invoice-box .wcrb_job_details img {
                max-width: 100%;
                height: auto;
                margin: 5px 0;
            }

            /* Horizontal rule */
            .invoice-box .wcrb_job_details hr {
                border: 0;
                height: 1px;
                background: #ddd;
                margin: 15px 0;
            }

            /* Address */
            .invoice-box .wcrb_job_details address {
                font-style: normal;
                margin: 5px 0;
            }


            .invoice-box table tr.heading.estimate td,
            .invoice-box table tr.heading.estimate th { 
                background: #000; 
                border-bottom: 1px solid #ddd; 
                font-weight: bold; 
                padding-top: 7.5px; 
                padding-bottom: 7.5px; 
                text-align: center; 
                font-size: 18px; 
                color: #FFF; 
                letter-spacing: 3px; 
            }
            
            /* Item row styles */
            .invoice-box table tr.item-row td { 
                border-bottom: 1px solid #eee; 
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
            
            /* Total row */
            .invoice-box table tr.total td:nth-child(2) { 
                border-top: 2px solid #eee; 
                font-weight: bold; 
            }
            
            /* Title and logo styles */
            div.title img, 
            td.title img { 
                height: 55px; 
                width: auto; 
            }
            
            .paymentReciept div.title img { 
                height: 35px; 
                width: auto; 
            }
            
            .invoice-box table tr.top table td.title, 
            .invoice-box table tr.top table div.title { 
                font-size: 45px; 
                line-height: 1; 
                color: #333; 
            }
            
            /* Payment receipt styles */
            .invoice-box table.paymentRecieptTable td p strong, 
            .invoice-box table.paymentRecieptTable td p span { 
                margin-right: 8px; 
            }
            
            .invoice-box table.paymentRecieptTable td p { 
                padding: 0px; 
                margin: 0px; 
                border-bottom: 1px solid #000; 
            }
            
            .invoice-box table.paymentRecieptTable tr td:nth-child(2) { 
                text-align: left; 
            }
            
            .invoice-box table.paymentRecieptTable td { 
                margin: 0px; 
                padding: 10px; 
            }
            
            /* Form elements */
            .invoice-box table tr.item-row td input { 
                background: transparent; 
                margin: 0px; 
                width: auto; 
                padding: 0px; 
                height: auto; 
                border: 0px; 
                max-width: 70px; 
                min-width: auto; 
            }
            
            /* Layout utilities */
            .invoice_totals table { 
                border: 1px solid #ededed; 
                width: 250px; 
                max-width: 250px; 
                text-align: right; 
                float: right; 
                margin-bottom: 15px; 
            }
            
            .invoice_totals:after,
            .invoice-box:after { 
                clear: both; 
                display: table; 
                content: ''; 
            }
            
            .invoice-items, 
            .invoice_totals, 
            .invoice_headers { 
                font-size: 12px; 
                line-height: 1.2; 
            }
            
            /* Text styles */
            .wcrb_invoice_label { 
                margin: 0px; 
                font-size: 19px; 
                font-weight: 700; 
                text-transform: uppercase; 
                margin-bottom: 7px; 
                letter-spacing: 1px; 
            }
            
            .invoice-box .address-side h2, 
            .invoice-box .address-side p, 
            .report-container .company_info .address-side h2, 
            .report-container .company_info .address-side p { 
                margin-top: 0px; 
                margin-bottom: 5px; 
            }
            
            /* Flexbox utilities */
            .company_logo_wrap, 
            .address-side { 
                flex: 1; 
                align-self: center; 
            }
            
            /* Spacing utilities */
            .mb-twenty { 
                margin-bottom: 20px; 
            }
            
            .text-center { 
                text-align: center; 
            }
            
            /* RTL (Right-to-Left) Support - Consolidated */
            .rtl,
            .lang-ar,
            [dir='rtl'] {
                direction: rtl;
                text-align: right;
                font-family: 'Noto Sans Arabic', 'Noto Sans', sans-serif !important;
            }
            
            .rtl table,
            .lang-ar table,
            [dir='rtl'] table { 
                text-align: right; 
            }
            
            .rtl .invoice-box table tr td:nth-child(2),
            .lang-ar .invoice-box table tr td:nth-child(2),
            [dir='rtl'] .invoice-box table tr td:nth-child(2) { 
                text-align: left; 
            }
            
            .rtl .invoice-box table tr.item-row td:last-child,
            .lang-ar .invoice-box table tr.item-row td:last-child,
            [dir='rtl'] .invoice-box table tr.item-row td:last-child { 
                text-align: left; 
            }
            
            .rtl .invoice_totals table,
            .lang-ar .invoice_totals table,
            [dir='rtl'] .invoice_totals table { 
                text-align: left; 
                float: left;
            }
            
            .rtl .invoice-box table.paymentRecieptTable tr td:nth-child(2),
            .lang-ar .invoice-box table.paymentRecieptTable tr td:nth-child(2),
            [dir='rtl'] .invoice-box table.paymentRecieptTable tr td:nth-child(2) { 
                text-align: right; 
            }
            
            .rtl .invoice-box table.paymentRecieptTable td p strong,
            .rtl .invoice-box table.paymentRecieptTable td p span,
            .lang-ar .invoice-box table.paymentRecieptTable td p strong,
            .lang-ar .invoice-box table.paymentRecieptTable td p span,
            [dir='rtl'] .invoice-box table.paymentRecieptTable td p strong,
            [dir='rtl'] .invoice-box table.paymentRecieptTable td p span { 
                margin-right: 0;
                margin-left: 8px; 
            }

            /* Language-specific font classes */
            .lang-ar {
                font-family: 'Noto Sans Arabic', 'Noto Sans', sans-serif !important;
            }
            
            .lang-zh {
                font-family: 'Noto Sans SC', 'Noto Sans', sans-serif;
            }
            
            .lang-ja {
                font-family: 'Noto Sans JP', 'Noto Sans', sans-serif;
            }
            
            .lang-ko {
                font-family: 'Noto Sans KR', 'Noto Sans', sans-serif;
            }
            
            .lang-hi {
                font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
            }
            
            .lang-he {
                font-family: 'Noto Sans Hebrew', 'Noto Sans', sans-serif;
            }
            /* For PDF generation (like with dompdf, TCPDF, etc.) */
            .button.btn.btn-primary.btn-sm.button-primary.expanded.wcrb {
                background: #2271b1 !important;
                color: white !important;
                width:100%;
                border: 1px solid #2271b1 !important;
                padding: 8px 0px !important;
                border-radius: 4px !important;
                font-size: 14px !important;
                font-weight: 500 !important;
                text-decoration: none !important;
                display: block !important;
                text-align: center !important;
            }

            /* Print styles */
            @media print {
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                .button.btn.btn-primary.btn-sm.button-primary.expanded.wcrb {
                    background: #2271b1 !important;
                    color: white !important;
                    border-color: #2271b1 !important;
                }
                .invoice-box {
                    box-shadow: none;
                    border: none;
                }
                
                .invoice-box table tr.heading.estimate td,
                .invoice-box table tr.heading.estimate th {
                    background: #000 !important;
                    -webkit-print-color-adjust: exact;
                    color-adjust: exact;
                }
            }
        </style>";

        return $the_styles;
    }

    // Update your PDF generation methods to use better font configuration:
    /**
     * Build and stream a PDF for a job.
     *
     * @param int    $job_id      Job / order post ID.
     * @param string $case_number Optional case number for the permission check.
     * @param string $thetype     'invoice' (default) or 'work_order'.
     */
    function generate_repair_estimate_invoice( $job_id, $case_number = '', $thetype = 'invoice' ) {
        if ( empty( $job_id ) ) {
            wp_die( 'Job ID is required' );
        }
        
        // Check permissions
        if ( ! current_user_can( 'read' ) ) {
            if ( empty( $case_number ) || $case_number != get_the_title( $job_id ) ) {
                wp_die( 'You do not have permission to view this invoice' );
            }
        }

        try {
            // Get WordPress language attributes
            $language_attributes = get_language_attributes();
            
            // Get language classes
            $language_classes = $this->get_language_classes();
            
            $pdfHTML  = "<!DOCTYPE html><html $language_attributes><head><meta http-equiv='Content-Type' content='text/html; charset=utf-8'/>";
            $pdfHTML .= $this->return_styles() . "</head>";
            $pdfHTML .= '<body class="' . esc_attr($language_classes) . '">'
                . ( ( 'work_order' === $thetype ) ? wcrb_print_large_work_order( $job_id, 'pdf' ) : wc_print_order_invoice( $job_id, 'pdf' ) )
                . '</body></html>';

            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', false);
            $options->set('defaultFont', 'dejavusans'); // Keep this but ensure it supports Arabic
            $options->set('isFontSubsettingEnabled', true); // Enable font subsetting
            $options->set('chroot', get_template_directory()); // Set chroot for better resource loading

            $dompdf = new Dompdf( $options );
            $dompdf->loadHtml( $pdfHTML, 'UTF-8' );
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            while ( ob_get_level() ) {
                ob_end_clean();
            }

            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $job_data 	  = $jobs_manager->get_job_display_data( $job_id );
            $_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $job_id;

            $file_prefix = ( 'work_order' === $thetype ) ? 'work-order-' : 'invoice-';
            $dompdf->stream( $file_prefix . $_job_id . '.pdf', array('Attachment' => false));
            exit;

        } catch ( Exception $e ) {
            wp_die( esc_html( 'PDF generation failed: ' . $e->getMessage() ) );
        }
    }

    //Function $thetype can be 'invoice' or 'work_order' for now
    function return_repair_estimate_invoice( $job_id, $thetype = 'invoice' ) {
        if ( empty( $job_id ) ) {
            return false;
        }

        global $wp_filesystem;

        try {
            // Get WordPress language attributes
            $language_attributes = get_language_attributes();
            
            // Get language classes
            $language_classes = $this->get_language_classes();
            
            $pdfHTML  = "<!DOCTYPE html><html $language_attributes><head><meta http-equiv='Content-Type' content='text/html; charset=utf-8'/>";
            $pdfHTML .= $this->return_styles() . "</head>";
            $pdfHTML .= '<body class="' . esc_attr( $language_classes ) . '">';

            $pdfHTML .= ( $thetype == 'work_order' ) ? wcrb_print_large_work_order( $job_id, 'pdf' ) : wc_print_order_invoice( $job_id, 'pdf' );  
            $pdfHTML .= '</body></html>';

            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', false);
            $options->set('defaultFont', 'dejavusans');

            $dompdf = new Dompdf( $options );
            $dompdf->loadHtml( $pdfHTML, 'UTF-8' );
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Initialize filesystem
            if ( empty( $wp_filesystem ) ) {
                require_once ( ABSPATH . '/wp-admin/includes/file.php' );
                WP_Filesystem();
            }

            $upload_dir = wp_upload_dir();
            $directory = $upload_dir['basedir'] . '/repairbuddy_uploads/attachments/';

            if ( ! $wp_filesystem->is_dir( $directory ) ) {
                if ( ! $wp_filesystem->mkdir( $directory, 0755 ) ) {
                    return false;
                }
            }

            $customer = get_post_meta( $job_id, "_customer", true );
            $customer = empty( $customer ) ? 'unknown' : sanitize_file_name( $customer );
            
            $fileName = $directory . 'attachment_' . $customer . '_' . $job_id . '.pdf';
            
            if ( $wp_filesystem->put_contents( $fileName, $dompdf->output(), 0644 ) ) {
                return $fileName;
            } else {
                return false;
            }
        } catch ( Exception $e ) {
            return false;
        }
    }

    /**
     * Get language classes for body tag
     */
    private function get_language_classes() {
        $classes = array();
        
        $locale = get_locale();
        $language = get_bloginfo('language');
        
        
        $lang_class = 'lang-' . strtok($language, '-');
        $classes[] = $lang_class;
        
        $locale_class = 'locale-' . strtolower(str_replace('_', '-', $locale));
        $classes[] = $locale_class;
        
        if (is_rtl()) {
            $classes[] = 'rtl';
        }
        
        $direction_class = is_rtl() ? 'dir-rtl' : 'dir-ltr';
        $classes[] = $direction_class;
        
        return implode(' ', $classes);
    }

    /**
     * Generate PDF from HTML content
     */
    public function generate_pdf_from_html($html_content, $filename = 'document') {
        try {
            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', false);
            $options->set('defaultFont', 'dejavusans');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('chroot', get_template_directory());

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html_content, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            return $dompdf->output();
            
        } catch (Exception $e) {
            return false;
        }
    }
}