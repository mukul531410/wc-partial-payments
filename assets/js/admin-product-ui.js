jQuery(function($){
    var animationSpeed = 180;

    // Elements (selectors used by WooCommerce helper functions too)
    var $panel          = $('#kcgpartial_deposit_panel');
    var $enableInput    = $('#_kcgpartial_enable_deposit');
    var $typeField      = $('#_kcgpartial_deposit_type').closest('.form-field');
    var $valueField     = $('#_kcgpartial_deposit_value').closest('.form-field');
    var $planField      = $('#_kcgpartial_payment_plan').closest('.form-field');
    var $valueInput     = $('#_kcgpartial_deposit_value');
    var $planSelect     = $('#_kcgpartial_payment_plan');

    // --- UI: convert checkbox to toggle switch (visually) ---
    function buildToggle() {
        if ($enableInput.length === 0) return;

        // make sure we only build once
        if ($enableInput.data('kcgpartial-toggle-built')) return;
        $enableInput.data('kcgpartial-toggle-built', true);

        // Hide original checkbox but keep it for form submit
        $enableInput.css({position:'absolute', left:'-9999px'});

        // Create toggle wrapper
        var $wrap = $('<div class="kcgpartial-toggle-wrap" />');
        var $switch = $('<button type="button" class="kcgpartial-toggle-switch" aria-pressed="false" tabindex="0"><span class="kcgpartial-toggle-knob"></span></button>');
        var $label = $enableInput.closest('.form-field').find('label').first();

        // Insert switch before label text
        $enableInput.closest('.form-field').find('label').prepend($wrap.append($switch));

        // init state
        var checked = $enableInput.is(':checked');
        setToggleState(checked);

        // click handler
        $switch.on('click', function(e){
            e.preventDefault();
            var newState = !$enableInput.is(':checked');
            $enableInput.prop('checked', newState).trigger('change');
            setToggleState(newState);
        });

        // sync when native change occurs (in case WP toggles via keyboard)
        $enableInput.on('change', function(){
            setToggleState($(this).is(':checked'));
        });

        function setToggleState(on){
            if(on){
                $switch.addClass('on').attr('aria-pressed','true');
            } else {
                $switch.removeClass('on').attr('aria-pressed','false');
            }
        }
    }

    // --- Show/hide fields logic ---
    function updateVisibility(animated){
        animated = (typeof animated === 'undefined') ? true : animated;
        var enabled = $enableInput.is(':checked');
        var type = $('#_kcgpartial_deposit_type').val();

        // When tab first opened we want only checkbox visible.
        // Hide all fields first (we will show as required)
        if(animated){
            $typeField.stop(true,true).slideUp(animationSpeed);
            $valueField.stop(true,true).slideUp(animationSpeed);
            $planField.stop(true,true).slideUp(animationSpeed);
        } else {
            $typeField.hide();
            $valueField.hide();
            $planField.hide();
        }

        if(enabled){
            // show deposit type
            if(animated) $typeField.stop(true,true).slideDown(animationSpeed);
            else $typeField.show();

            // show appropriate input depending on type
            if(type === 'plan'){
                if(animated) $planField.stop(true,true).slideDown(animationSpeed);
                else $planField.show();
            } else if(type === 'fixed' || type === 'percentage'){
                if(animated) $valueField.stop(true,true).slideDown(animationSpeed);
                else $valueField.show();
            }
        }
    }

    // --- Inline error handling ---
    function clearErrors(){
        $panel.find('.kcgpartial-error').remove();
        $panel.find('.kcgpartial-field-error').removeClass('kcgpartial-field-error');
    }
    function showError($field, message){
        clearErrors();
        var $container = $field.closest('.form-field');
        if($container.length === 0) $container = $field;
        $container.addClass('kcgpartial-field-error');
        var $err = $('<p class="kcgpartial-error" />').text(message);
        $container.append($err);
        // scroll to error if panel visible
        if($panel.is(':visible')){
            $('html, body').animate({ scrollTop: $container.offset().top - 80 }, 250);
        }
    }

    // --- Validation on product save ---
    // Product edit form has id="post" — validate on submit
    $('#post').on('submit', function(e){
        // Only validate when deposit tab is enabled
        if(!$enableInput.is(':checked')) {
            clearErrors();
            return true;
        }

        clearErrors();
        var type = $('#_kcgpartial_deposit_type').val();

        // deposit type required
        if(!type || type === ''){
            e.preventDefault();
            showError($('#_kcgpartial_deposit_type'), 'Please select a deposit type.');
            return false;
        }

        if(type === 'fixed' || type === 'percentage'){
            var val = $valueInput.val();
            val = val.replace('%','').replace(/[^0-9.\-]/g,'').trim();
            if(val === '' || isNaN(val)){
                e.preventDefault();
                showError($valueInput, 'Please enter a valid numeric deposit amount.');
                return false;
            }
            var num = parseFloat(val);
            if(num <= 0){
                e.preventDefault();
                showError($valueInput, 'Deposit amount must be greater than zero.');
                return false;
            }
            if(type === 'percentage' && (num <= 0 || num > 100)){
                e.preventDefault();
                showError($valueInput, 'Percentage must be between 0 and 100.');
                return false;
            }
        }

        if(type === 'plan'){
            var plan = $planSelect.val();
            if(!plan || plan === ''){
                e.preventDefault();
                showError($planSelect, 'Please select a payment plan.');
                return false;
            }
        }

        return true;
    });

    // --- Helpers: format placeholder and display symbol ---
    function updateValuePlaceholder(){
        var type = $('#_kcgpartial_deposit_type').val();
        if(type === 'percentage'){
            $valueInput.attr('placeholder','e.g. 20%');
        } else {
            $valueInput.attr('placeholder','e.g. 20.00');
        }
    }

    // Build toggle
    buildToggle();

    // Initial update (no animation)
    updateVisibility(false);
    updateValuePlaceholder();

    // When tab is clicked: listen to the product data tabs
    $('body').on('click', '.product_data_tabs li, .product_data_tabs li a', function(){
        setTimeout(function(){
            // if our panel is visible now, ensure visibility rules run with animation
            if($('#kcgpartial_deposit_panel').is(':visible')){
                updateVisibility(true);
            }
        }, 60);
    });

    // Checkbox change
    $enableInput.on('change', function(){
        updateVisibility(true);
    });

    // Type change
    $('#_kcgpartial_deposit_type').on('change', function(){
        updateVisibility(true);
        updateValuePlaceholder();
    });

    // Format input on blur (keep raw value in input but show symbol styling)
    $valueInput.on('blur', function(){
        var v = $(this).val().toString().trim();
        // remove invalid chars except dot
        var clean = v.replace(/[^0-9.]/g,'');
        $(this).val(clean);
    });

    // small UX: remove error when user focuses field
    $panel.on('focus', 'input, select', function(){
        $(this).closest('.form-field').removeClass('kcgpartial-field-error');
        $(this).closest('.form-field').find('.kcgpartial-error').remove();
    });

    // ensure visibility when the page first loads and product data panels are initialized
    $(document).ready(function(){
        // If panel is already visible on load, animate
        if($('#kcgpartial_deposit_panel').is(':visible')){
            updateVisibility(true);
        } else {
            updateVisibility(false);
        }
    });

});
