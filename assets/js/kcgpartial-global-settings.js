(function($) {
    "use strict";
    
    // Glogal settings save
    $('.kcg-partial-payment-global-settings form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.kcg-partial-deposit-global-save').attr('disabled', true);
        var form = $(this).closest('.kcg-partial-payment-global-settings').find('form');
        var formData = new FormData(form[0]);

        if(form.find('input[name="kcg-partial-deposit-global-status"]').prop('checked') == true){
            var status = 1;
        } else {
            var status = 0;
        }

        var error = kcgPartialValidation( form );
        
        formData.append('action', 'kcgpartial_submission_global_data_callback');
        formData.append('nonce', object_kcgpartial.nonce);
        formData.append('status', status);
        
        if(error !== false) {
            $.ajax({
                type       : 'POST',
                dataType   : 'json',
                url        : object_kcgpartial.ajax_url,
                data       : formData,
                cache      : false,
                contentType: false,
                processData: false,
                beforeSend: function(xhr) {
                    form.find('.kcg-partial-payment-field-submission').append('<div class="kcgpartial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-deposit-global-save').attr('disabled', false);
                if(response['status'] == true) {
                    form.find('.kcgpartial-processing-text').html(response['message']);

                    setTimeout(function() {
                        form.find('.kcgpartial-processing-text').remove();
                    }, 3000);
                } else {
                    form.find('.kcgpartial-processing-text').remove();
                }
            }).fail(function(response) {
                console.log(response);
                form.find('.kcgpartial-processing-text').remove();
                $(document).find('.kcg-partial-deposit-global-save').attr('disabled', false);
            });
        } else {
            form.find('.kcgpartial-processing-text').remove();
            $(this).find('.kcg-partial-deposit-global-save').attr('disabled', false);
        }
    });

    // Change deposit status
    $(document).on('change', '.kcg-partial-payment-global-settings input[name="kcg-partial-deposit-global-status"]', function(e){
        e.preventDefault();
        let status = $(this).prop('checked');

        if($(this).prop('checked') == true) {
            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_load_global_settings_options',
                    nonce: object_kcgpartial.nonce,
                    'status' : status,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-payment-global-settings').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-payment-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.kcg-partial-payment-additional-fields').append(response['fields']);
                }
                // location.reload();
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            $(document).find('.kcg-partial-payment-additional-fields').html('');
        }
    });

    // Change field based on type
    $(document).on('change', '.kcg-partial-payment-global-settings select[name="kcg-partial-deposit-global-type"]', function(e){
        e.preventDefault();
        // $(this).closest('.kcg-partial-payment-global-settings').find('.kcg-partial-payment-field').attr('style', '');
        let type = $(this).val();
        if(type != '') {
            $('.kcg-partial-payment-additional-fields .kcg-partial-payment-field').not(function () {
                return $(this).find('select[name="kcg-partial-deposit-global-type"]').closest('.kcg-partial-payment-field').length == 1;
            }).remove();

            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_load_fields_based_on_type',
                    nonce: object_kcgpartial.nonce,
                    'type' : type,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-payment-global-settings').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-payment-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.kcg-partial-payment-additional-fields').append(response['fields']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_load_global_settings_options',
                    nonce: object_kcgpartial.nonce,
                    'status' : 1,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-payment-global-settings').addClass('loader');
                }
            }).done(function(response) {
                $(document).find('.kcg-partial-payment-global-settings').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.kcg-partial-payment-additional-fields').html(response['fields']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });
    
    // Reminder settings save
    $('.kcg-partial-reminder-configuration-settings form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.kcg-partial-deposit-global-save').attr('disabled', true);
        var form = $(this);
        var formData = new FormData(form[0]);

        if(form.find('input[name="kcg-partial-reminder-status"]').prop('checked') == true){
            var status = 1;
        } else {
            var status = 0;
        }

        var error = kcgPartialValidation( form );
        
        formData.append('action', 'kcgpartial_submission_reminder_data_callback');
        formData.append('nonce', object_kcgpartial.nonce);
        formData.append('status', status);
        
        if(error !== false) {
            $.ajax({
                type       : 'POST',
                dataType   : 'json',
                url        : object_kcgpartial.ajax_url,
                data       : formData,
                cache      : false,
                contentType: false,
                processData: false,
                beforeSend: function(xhr) {
                    form.find('.kcg-partial-payment-field-submission').append('<div class="kcgpartial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                console.log(response);
                $(document).find('.kcg-partial-reminder-configuration-save').attr('disabled', false);
                if(response['status'] == true) {
                    form.find('.kcgpartial-processing-text').html(response['message']);

                    setTimeout(function() {
                        form.find('.kcgpartial-processing-text').remove();
                    }, 3000);
                } else {
                    form.find('.kcgpartial-processing-text').remove();
                }
            }).fail(function(response) {
                console.log(response);
                form.find('.kcgpartial-processing-text').remove();
                $(document).find('.kcg-partial-reminder-configuration-save').attr('disabled', false);
            });
        } else {
            form.find('.kcgpartial-processing-text').remove();
            $(this).find('.kcg-partial-reminder-configuration-save').attr('disabled', false);
        }
    });


    // Global settings data validation
    function kcgPartialValidation( form ){
        form.find('.kcg-partial-error').remove();
        var error = true;
        form.find('.kcg-partial-input').each(function(){
            let value = $(this).val();
            
            if(value == '') {
                $(this).closest('.kcg-partial-payment-field').append('<div class="kcg-partial-error">This field is required.</div>');
                error = false;
            }
        });

        return error;
    }

}(jQuery));
