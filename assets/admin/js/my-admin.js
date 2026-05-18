// JavaScript Document
(function($) {
    "use strict";
	
	//calling foundation js
	jQuery(document).foundation();
	
	jQuery.fn.exists = function(){ return this.length > 0; }

	jQuery(document).ready(function($) {
		// Enable/disable time selects based on day toggle
		$(".day-toggle").on("change", function() {
			var dayRow = $(this).closest(".working-day-row");
			var isEnabled = $(this).is(":checked");
			
			dayRow.find(".time-select").prop("disabled", !isEnabled);
			
			if (isEnabled) {
				dayRow.find(".day-label").css("opacity", "1");
			} else {
				dayRow.find(".day-label").css("opacity", "0.5");
			}
		});
		
		// Initialize day toggles
		$(".day-toggle").each(function() {
			var dayRow = $(this).closest(".working-day-row");
			var isEnabled = $(this).is(":checked");
			
			if (!isEnabled) {
				dayRow.find(".day-label").css("opacity", "0.5");
			}
		});
	});

	jQuery(document).on("keyup", "#wc_price, #wc_cost, .wc_validate_number", function(){
		var valid = /^-?[0-9]\d*(\.\d+)?$/.test(this.value),
		//var valid = /^\d{0,8}(\.\d{0,2})?$/.test(this.value),
		val = this.value;

		if(!valid){
			this.value = val.substring(0, val.length - 1);
		}
	});

	jQuery("#btnPrint").on("click", function() {
		window.print();
	});

	jQuery(document).ready(function() {
		$('#customer, #technician, #select_rep_products, #select_product, #rep_devices, #select_rep_services, #job_technician, #wcrb_default_technician, #job_customer, #selectjob_id, .select-repair-products').select2();
		
		if($('#updateUserFormReveal').exists()) {
			$('#updateUserFormReveal').foundation('open');
		}

		$("#current_date").text(return_date());
	});

	function return_time() {
		var d = new Date();
		var time = d.getHours() + ":" + d.getMinutes() + ":" + d.getSeconds();

		return time;
	}

	function return_date() {
		var d 		= new Date();
		var date 	= d.toLocaleString();   

		return date;
	}

	if ($('#updateStatus').length) {
		$('#statusFormReveal').foundation('toggle');
	}

	if ($('#updatePaymentStatus').length) {
		$('#paymentStatusFormReveal').foundation('toggle');
	}

	// Toggle evaluation row visibility
    jQuery(document).ready(function($) {
		$(document).on('click', '.toggle-eval-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var deviceId = $btn.data('device-identifier');
			var $evalRow = $('.evaluation-row[data-device-identifier="' + deviceId + '"]');
			var $arrowSpan = $btn.find('.toggle-arrow');
			
			$evalRow.slideToggle(200, function() {
				// After animation, update arrow and button class
				if ($evalRow.is(':visible')) {
					$arrowSpan.html('▲');
					$btn.removeClass('button-primary').addClass('button-secondary');
				} else {
					$arrowSpan.html('▼');
					$btn.removeClass('button-secondary').addClass('button-primary');
				}
			});
		});
	});

	jQuery(document).on('click', '[checkbox-toggle-group]', function(e) {
		e.preventDefault();

		var $toToggle = $(this).attr('checkbox-toggle-group');
		var $action  = $(this).attr('class');

		if ( $action == 'unselect' ) {
			//Unselect all
			$('[name="'+$toToggle+'[]"]').prop( 'checked', false );
			//Change class to select
			$(this).toggleClass("unselect select");
		} else {
			//Select All 
			$('[name="'+$toToggle+'[]"]').prop( 'checked', true );

			//change class to unselect
			$(this).toggleClass("select unselect");
		}
	});
})(jQuery); //jQuery main function ends strict Mode on