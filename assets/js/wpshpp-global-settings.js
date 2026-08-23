(function($) {
    "use strict";
    
    // Glogal settings save
    $('.wc-partial-payments-global-settings form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.wpshpp-partial-deposit-global-save').attr('disabled', true);
        var form = $(this).closest('.wc-partial-payments-global-settings').find('form');
        var formData = new FormData(form[0]);

        if(form.find('input[name="wpshpp-partial-deposit-global-status"]').prop('checked') == true){
            var status = 1;
        } else {
            var status = 0;
        }

        var error = wpshppPartialValidation( form );
        
        formData.append('action', 'wpshpp_submission_global_data_callback');
        formData.append('nonce', object_wpshpp.nonce);
        formData.append('status', status);
        
        if(error !== false) {
            $.ajax({
                type       : 'POST',
                dataType   : 'json',
                url        : object_wpshpp.ajax_url,
                data       : formData,
                cache      : false,
                contentType: false,
                processData: false,
                beforeSend: function(xhr) {
                    form.find('.wc-partial-payments-field-submission').append('<div class="wpshpp-partial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wpshpp-partial-deposit-global-save').attr('disabled', false);
                if(response['status'] == true) {
                    form.find('.wpshpp-partial-processing-text').html(response['message']);

                    setTimeout(function() {
                        form.find('.wpshpp-partial-processing-text').remove();
                    }, 3000);
                } else {
                    form.find('.wpshpp-partial-processing-text').remove();
                }
            }).fail(function(response) {
                console.log(response);
                form.find('.wpshpp-partial-processing-text').remove();
                $(document).find('.wpshpp-partial-deposit-global-save').attr('disabled', false);
            });
        } else {
            form.find('.wpshpp-partial-processing-text').remove();
            $(this).find('.wpshpp-partial-deposit-global-save').attr('disabled', false);
        }
    });

    // Change deposit status
    $(document).on('change', '.wc-partial-payments-global-settings input[name="wpshpp-partial-deposit-global-status"]', function(e){
        e.preventDefault();
        let status = $(this).prop('checked');

        if($(this).prop('checked') == true) {
            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_load_global_settings_options',
                    nonce: object_wpshpp.nonce,
                    'status' : status,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wc-partial-payments-global-settings').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wc-partial-payments-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.wpshpp-partial-payments-additional-fields').append(response['fields']);
                }
                // location.reload();
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            $(document).find('.wpshpp-partial-payments-additional-fields').html('');
        }
    });

    // Change field based on type
    $(document).on('change', '.wc-partial-payments-global-settings select[name="wpshpp-partial-deposit-global-type"]', function(e){
        e.preventDefault();
        // $(this).closest('.wc-partial-payments-global-settings').find('.wc-partial-payments-field').attr('style', '');
        let type = $(this).val();
        if(type != '') {
            $('.wpshpp-partial-payments-additional-fields .wc-partial-payments-field').not(function () {
                return $(this).find('select[name="wpshpp-partial-deposit-global-type"]').closest('.wc-partial-payments-field').length == 1;
            }).remove();

            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_load_fields_based_on_type',
                    nonce: object_wpshpp.nonce,
                    'type' : type,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wc-partial-payments-global-settings').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wc-partial-payments-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.wpshpp-partial-payments-additional-fields').append(response['fields']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_load_global_settings_options',
                    nonce: object_wpshpp.nonce,
                    'status' : 1,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wc-partial-payments-global-settings').addClass('loader');
                }
            }).done(function(response) {
                $(document).find('.wc-partial-payments-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.wpshpp-partial-payments-additional-fields').html(response['fields']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });
    
    // Reminder settings save
    $('.wpshpp-partial-reminder-configuration-settings form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.wpshpp-partial-deposit-global-save').attr('disabled', true);
        var form = $(this);
        var formData = new FormData(form[0]);

        if(form.find('input[name="wpshpp-partial-reminder-status"]').prop('checked') == true){
            var status = 1;
        } else {
            var status = 0;
        }

        var error = wpshppPartialValidation( form );
        
        formData.append('action', 'wpshpp_submission_reminder_data_callback');
        formData.append('nonce', object_wpshpp.nonce);
        formData.append('status', status);
        
        if(error !== false) {
            $.ajax({
                type       : 'POST',
                dataType   : 'json',
                url        : object_wpshpp.ajax_url,
                data       : formData,
                cache      : false,
                contentType: false,
                processData: false,
                beforeSend: function(xhr) {
                    form.find('.wc-partial-payments-field-submission').append('<div class="wpshpp-partial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                console.log(response);
                $(document).find('.wpshpp-partial-reminder-configuration-save').attr('disabled', false);
                if(response['status'] == true) {
                    form.find('.wpshpp-partial-processing-text').html(response['message']);

                    setTimeout(function() {
                        form.find('.wpshpp-partial-processing-text').remove();
                    }, 3000);
                } else {
                    form.find('.wpshpp-partial-processing-text').remove();
                }
            }).fail(function(response) {
                console.log(response);
                form.find('.wpshpp-partial-processing-text').remove();
                $(document).find('.wpshpp-partial-reminder-configuration-save').attr('disabled', false);
            });
        } else {
            form.find('.wpshpp-partial-processing-text').remove();
            $(this).find('.wpshpp-partial-reminder-configuration-save').attr('disabled', false);
        }
    });


    // Global settings data validation
    function wpshppPartialValidation( form ){
        form.find('.wpshpp-partial-error').remove();
        var error = true;
        form.find('.wpshpp-partial-input').each(function(){
            let value = $(this).val();
            
            if(value == '') {
                $(this).closest('.wc-partial-payments-field').append('<div class="wpshpp-partial-error">This field is required.</div>');
                error = false;
            }
        });

        return error;
    }

}(jQuery));
