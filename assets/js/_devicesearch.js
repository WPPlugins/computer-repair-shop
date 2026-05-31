/**
 * Computer Repair Shop Booking System JavaScript - Optimized with Translation Support
 */

/**
 * Standalone Device Search - Redirects to booking page with preselected device
 */
(function($) {
    'use strict';
    
    let searchTimeout = null;
    
    // Initialize when DOM is ready
    $(function() {
        initDeviceSearch();
    });
    
    function initDeviceSearch() {
        const $container = $('.wcrb-device-search-container');
        if (!$container.length) return;
        
        const $input = $container.find('.wcrb-device-search-input');
        const $clearBtn = $container.find('.wcrb-search-clear-btn');
        const $dropdown = $container.find('.wcrb-search-results-dropdown');
        const $resultsList = $dropdown.find('.wcrb-results-list');
        const $loading = $dropdown.find('.wcrb-loading-results');
        const $noResults = $dropdown.find('.wcrb-no-results');
        const $resultsCount = $dropdown.find('.wcrb-results-count');
        const $searchBtn = $container.find('.wcrb-device-search-btn');
        
        // Localized data
        const i18n = window.wcrb_device_search || {};
        const ajaxUrl = i18n.ajax_url;
        const searchNonce = i18n.search_nonce;
        const bookingPageUrl = i18n.booking_page_url;
        
        // Input event with debounce
        $input.on('keyup', function() {
            const query = $(this).val().trim();
            
            if (query.length > 0) {
                $clearBtn.show();
            } else {
                $clearBtn.hide();
                closeDropdown();
                return;
            }
            
            if (query.length < 3) {
                closeDropdown();
                return;
            }
            
            // Debounce search
            if (searchTimeout) clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                performSearch(query);
            }, 300);
        });
        
        // Clear button
        $clearBtn.on('click', function() {
            $input.val('').focus();
            $(this).hide();
            closeDropdown();
        });
        
        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.wcrb-device-search-box').length) {
                closeDropdown();
            }
        });
        
        // Close dropdown button
        $dropdown.find('.wcrb-close-dropdown').on('click', function() {
            closeDropdown();
        });
        
        // Search button (if enabled)
        if ($searchBtn.length) {
            $searchBtn.on('click', function() {
                const query = $input.val().trim();
                if (query.length >= 3) {
                    performSearch(query);
                }
            });
        }
        
        // Handle result item click (device selection)
        $resultsList.on('click', '.wcrb-search-result-item', function() {
            const $item = $(this);
            const deviceId = $item.data('device-id');
            const typeId = $item.data('type-id');
            const brandId = $item.data('brand-id');
            
            if (!deviceId) return;
            
            // Build redirect URL with query parameters
            let redirectUrl = bookingPageUrl;
            const params = new URLSearchParams();
            
            if (typeId && typeId !== '') {
                params.set('wcrb_selected_type', typeId);
            }
            if (brandId && brandId !== '') {
                params.set('wcrb_selected_brand', brandId);
            }
            if (deviceId && deviceId !== '') {
                params.set('wcrb_selected_device', deviceId);
            }
            
            const queryString = params.toString();
            if (queryString) {
                redirectUrl += (redirectUrl.includes('?') ? '&' : '?') + queryString;
            }
            
            // Redirect to booking page
            window.location.href = redirectUrl;
        });
        
        function performSearch(query) {
            if (!ajaxUrl) return;
            
            // Show dropdown with loading state
            $dropdown.show();
            $loading.show();
            $resultsList.empty().hide();
            $noResults.hide();
            $resultsCount.text(i18n.results || 'Results');
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wcrb_search_devices',
                    nonce: searchNonce,
                    query: query
                },
                dataType: 'json',
                success: function(response) {
                    $loading.hide();
                    
                    if (response.success && response.data.results && response.data.results.length > 0) {
                        displayResults(response.data.results);
                        $resultsCount.text((i18n.results || 'Results') + ' (' + response.data.count + ')');
                        $resultsList.show();
                    } else {
                        $noResults.show();
                        $noResults.find('p').text(i18n.no_results || 'No devices found');
                    }
                },
                error: function() {
                    $loading.hide();
                    $noResults.show();
                    $noResults.find('p').text('Error loading results. Please try again.');
                }
            });
        }
        
        function displayResults(results) {
            $resultsList.empty();
            
            results.forEach(function(device) {
                const hasImage = device.featured_image && device.featured_image !== '';
                const imageHtml = hasImage 
                    ? '<div class="wcrb-result-image"><img src="' + device.featured_image + '" alt="' + escapeHtml(device.name) + '"></div>'
                    : '<div class="wcrb-result-icon">' + getDeviceIcon() + '</div>';
                
                // Build brand/type/model line
                let metaParts = [];
                if (device.type) metaParts.push(device.type);
                if (device.brand) metaParts.push(device.brand);
                if (device.model) metaParts.push(device.model);
                const metaHtml = metaParts.length ? '<div class="wcrb-result-brand">' + escapeHtml(metaParts.join(' | ')) + '</div>' : '';
                
                const resultHtml = `
                    <div class="wcrb-search-result-item" 
                         data-device-id="${escapeHtml(device.id)}"
                         data-type-id="${escapeHtml(device.type_id || '')}"
                         data-brand-id="${escapeHtml(device.brand_id || '')}">
                        <div class="wcrb-result-item-content">
                            ${imageHtml}
                            <div class="wcrb-result-details">
                                <div class="wcrb-result-name">${escapeHtml(device.name)}</div>
                                ${metaHtml}
                            </div>
                        </div>
                        <svg class="wcrb-result-select-arrow" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                `;
                $resultsList.append(resultHtml);
            });
        }
        
        function getDeviceIcon() {
            return `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect>
                        <line x1="9" y1="20" x2="15" y2="20"></line>
                        <line x1="12" y1="16" x2="12" y2="20"></line>
                    </svg>`;
        }
        
        function closeDropdown() {
            $dropdown.hide();
            $loading.hide();
            $noResults.hide();
            $resultsList.empty().hide();
        }
        
        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
    }
})(jQuery);