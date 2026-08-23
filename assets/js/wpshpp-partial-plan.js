(function($) {
    "use strict";
    
    
    // Add new plan
    $('.wpshpp-partial-plan-create-form-wrapper form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.button').attr('disabled', true);

        var form = $(this);
        var instalment_score = $(this).find('.wpshpp-partial-instalment-statistics').text().trim();
        var planScore = instalment_score.replace(/[^0-9]/g, '');


        var error = wpshppPartialInstalmnetValidation(form);

        if ( (parseInt(planScore) < 100) || (parseInt(planScore) > 100) ) {
            error = false;
            $(this).find('.wpshpp-partial-instalment-statistics').closest('.wpshpp-partial-instalment-percentage').append('<div class="wpshpp-partial-error">Instalment score below 100.</div>');
        } else {
            $(this).find('.wpshpp-partial-instalment-percentage .wpshpp-partial-error').remove();
        }


        if(error !== false) {
            var dataArray = [];
            $(this).find('.wpshpp-partial-instalment-row').each(function(){
                var instalment_value = $(this).find('input[name="wpshpp-partial-plan-value[]"]').val();
                var interval_value = $(this).find('input[name="wpshpp-partial-interval-value[]"]').val();
                var interval_time = $(this).find('select[name="wpshpp-partial-plan-interval-time[]"]').val();
                dataArray.push({
                    'instalment_value': instalment_value,
                    'interval_value': interval_value,
                    'interval_time': interval_time,
                });
            });

            var planName = $(this).find('input[name="wpshpp-partial-plan-name"]').val();
            var instalmentSize = $(this).find('input[name="wpshpp-partial-plan-instalment"]').val();

            var planData = {
                'plan-name': planName,
                'instalment': instalmentSize,
                'schedule-data': dataArray,
            };
            


            $.ajax({
                type       : 'POST',
                url        : object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_instalment_plan_save_callback',
                    nonce: object_wpshpp.nonce,
                    'form-data' : planData,
                },
                beforeSend: function(xhr) {
                    form.find('.wc-partial-payments-field-submission').append('<div class="wpshpp-partial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                // console.log(response);
                if(response['status'] == true) {
                    form.find('.wpshpp-partial-processing-text').remove(); 
                    form[0].reset();
                    alert(response['message']);
                    location.reload();
                }
                form.find('.button').attr('disabled', false);
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            form.find('.wpshpp-partial-processing-text').remove();
            $(this).find('.button').attr('disabled', false);
        }
    });


    
    
    // Edit plan- open modal
    $(document).on('click', '.wpshpp-partial-edit-plan', function() {
        const plan_id = $(this).data('id');

        if(plan_id) {
            // Show modal
            $('.wc-partial-payments-editplan-popup-wrapper').addClass('popup-open').fadeIn();
            $('.wc-partial-payments-editplan-popup-wrapper').find('input[name="wpshpp_partial_plan_id"]').val(plan_id);


            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_edit_plan_popup_modal_open_callback',
                    nonce: object_wpshpp.nonce,
                    'plan-id' : plan_id,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wc-partial-payments-editplan-popup-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wc-partial-payments-editplan-popup-wrapper').removeClass('loader');
                if(response['status'] == true){
                    $(document).find('.wc-partial-payments-editplan-popup-wrapper input[name="wpshpp-partial-plan-name"]').val(response['plan-name']);
                    $(document).find('.wc-partial-payments-editplan-popup-wrapper input[name="wpshpp-partial-plan-instalment"]').val(response['instalments']);
                    $(document).find('.wc-partial-payments-editplan-popup-wrapper .wc-partial-payments-plan-schedule-wrap').html(response['schdule-data']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });


    // Update plan
    $(document).on('click', '.wpshpp-partial-update-plan', function(e){
        e.preventDefault();

        var form = $(this).closest('form');
        var instalment_score = form.find('.wpshpp-partial-instalment-statistics').text().trim();
        var planScore = instalment_score.replace(/[^0-9]/g, '');

        var plan_id = form.find('input[name="wpshpp_partial_plan_id"]').val();

        form.find('.button').attr('disabled', true);


        var error = wpshppPartialInstalmnetValidation(form);

        if (parseInt(planScore) < 100) {
            error = false;
            form.find('.wpshpp-partial-instalment-statistics').closest('.wpshpp-partial-instalment-percentage').append('<div class="wpshpp-partial-error">Instalment score below 100.</div>');
        } else {
            form.find('.wpshpp-partial-instalment-percentage .wpshpp-partial-error').remove();
        }


        if(error !== false) {
            var dataArray = [];
            if(plan_id) {
                form.find('.wpshpp-partial-instalment-row').each(function(){
                    var instalment_value = $(this).find('input[name="wpshpp-partial-plan-value[]"]').val();
                    var interval_value = $(this).find('input[name="wpshpp-partial-interval-value[]"]').val();
                    var interval_time = $(this).find('select[name="wpshpp-partial-plan-interval-time[]"]').val();
                    dataArray.push({
                        'instalment_value': instalment_value,
                        'interval_value': interval_value,
                        'interval_time': interval_time,
                    });
                });

                var planName = form.find('input[name="wpshpp-partial-plan-name"]').val();
                var instalmentSize = form.find('input[name="wpshpp-partial-plan-instalment"]').val();

                var planData = {
                    'plan-name': planName,
                    'instalment': instalmentSize,
                    'schedule-data': dataArray,
                };


                $.ajax({
                    type       : 'POST',
                    url        : object_wpshpp.ajax_url,
                    data: {
                        action: 'wpshpp_instalment_plan_update_callback',
                        nonce: object_wpshpp.nonce,
                        'form-data' : planData,
                        'plan_id': plan_id,
                    },
                    beforeSend: function(xhr) {
                        form.find('.wc-partial-payments-field-submission').append('<div class="wpshpp-partial-processing-text">Saving...</div>'); 
                    },
                }).done(function(response) {
                    // console.log(response);
                    if(response['status'] == true) {
                        form.find('.wpshpp-partial-processing-text').remove(); 
                        form[0].reset();
                        alert(response['message']);
                        location.reload();
                    }
                    form.find('.button').attr('disabled', false);
                }).fail(function(response) {
                    console.log(response); 
                });
            }
        } else {
            form.find('.wpshpp-partial-processing-text').remove();
            form.find('.button').attr('disabled', false);
        }
    });


    // Close edit popup
    $(document).on('click', '.wpshpp-partial-popup-content .close-modal', function(e){
        e.preventDefault();
        $(document).find('.wc-partial-payments-editplan-popup-wrapper').removeClass('popup-open');
        $(document).find('.wc-partial-payments-editplan-popup-wrapper form')[0].reset();
        $(document).find('.wc-partial-payments-editplan-popup-wrapper .wc-partial-payments-plan-schedule-wrap').html('');
    });


    // Load instalments fields
    $(document).on('keyup', '.wpshpp-partial-plan-create-form-wrapper input[name="wpshpp-partial-plan-instalment"]', function(e){
        e.preventDefault();
        this.value = this.value.replace(/[^0-9]/g, '');
        var instalment = $(this).val();

        if($(this).closest('.wc-partial-payments-editplan-popup-wrapper').length > 0) {
            var popup = true;
        } else {
            var popup = false;
        }

        if(instalment) {
            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_partial_schedule_field_callback',
                    nonce: object_wpshpp.nonce,
                    'instalment' : instalment,
                },
                beforeSend: function(xhr) {
                    if(popup === false) {
                        $(document).find('.wc-partial-payments-container .wpshpp-partial-plan-create-form-wrapper').addClass('loader');
                    } else {
                        $(document).find('.wc-partial-payments-editplan-popup-wrapper .wpshpp-partial-plan-create-form-wrapper').addClass('loader');
                    }
                }
            }).done(function(response) {
                // console.log(response);
                if(popup === false) {
                    $(document).find('.wpshpp-partial-plan-create-form-wrapper').removeClass('loader');
                    if(response['status'] == true) {
                        $(document).find('.wc-partial-payments-container .wc-partial-payments-plan-schedule-wrap').html(response['fields']);
                    }
                } else {
                    $(document).find('.wc-partial-payments-editplan-popup-wrapper .wpshpp-partial-plan-create-form-wrapper').removeClass('loader');
                    if(response['status'] == true) {
                        $(document).find('.wc-partial-payments-editplan-popup-wrapper .wc-partial-payments-plan-schedule-wrap').html(response['fields']);
                    }
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }

    });



    // Change instalment percentage calculation
    $(document).on('keyup', '.wc-partial-payments-plan-schedule-wrap .wpshpp-partial-input', function(e){
        e.preventDefault();
        this.value = this.value.replace(/[^0-9]/g, '');
        let total = 0;
        
        $('.wc-partial-payments-plan-schedule-wrap input[name="wpshpp-partial-plan-value[]"]').each(function () {
            let val = parseFloat($(this).val()) || 0; // convert to number, ignore empty
            total += val;
        });

        $(this).closest('.wc-partial-payments-plan-schedule-wrap').find('.wpshpp-partial-instalment-statistics').html(total+'%');

    });


    // Delete plan
    $(document).on('click', '.wpshpp-partial-delete-plan', function(e){
        e.preventDefault();
        const plan_id = $(this).data('id');

        if(plan_id) {
            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_delete_schedule_plan_callback',
                    nonce: object_wpshpp.nonce,
                    'plan_id' : plan_id,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wpshpp-partial-plan-list-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wpshpp-partial-plan-list-wrapper').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.wpshpp-partial-plan-list-wrapper tr[data-id="'+response['plan-id']+'"]').remove();
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });



    // Select all plans for bulk actions
    $('input[name="wpshpp_partial_select_all"]').on('change', function() {
        $('.wpshpp-partial-plan-list-wrapper input[name="wpshpp_partial_plan_ids[]"]').prop('checked', this.checked);
    });


    
    
    // Bulk actions delete selected plans
    $('.bulkactions form').on('submit', function(e) {
        e.preventDefault();
        
        var planData = [];
        var action = $(this).find('select[name="action"]').val();
        $('.wpshpp-partial-plan-list-wrapper input[name="wpshpp_partial_plan_ids[]"]').each(function() {
            if($(this).prop('checked')) {
                planData.push($(this).val());
            }
        });

        
        if(action == 'delete') {
            $.ajax({
                type: 'POST',
                url: object_wpshpp.ajax_url,
                data: {
                    action: 'wpshpp_bulk_action_delete_callback',
                    nonce: object_wpshpp.nonce,
                    'form-data' : planData,
                },
                beforeSend: function(xhr) {
                    $(document).find('.wpshpp-partial-plan-list-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.wpshpp-partial-plan-list-wrapper').removeClass('loader');
                if(response['status'] == false) {
                    alert(response['message']);
                } else {
                    alert(response['message']);
                    location.reload();
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });



    // Validate form fields
    function wpshppPartialInstalmnetValidation( form ){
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
