(function($) {
    "use strict";
    
    // Init datepicker
    // $(document).on('focus', '.kcg-partial-plan-create-form-wrapper .datepicker', function () {
    //     $(this).datepicker({
    //         minDate: 1,
    //         dateFormat: 'yy-mm-dd'
    //     });
    // });

        // Clear button
    // $(document).on('click', '.kcg-partial-clear-date', function() {
    //     $(this).closest('.kcg-partial-plan-datepicker-wrap').find('.datepicker').val('');  // clear the input
    // });
    
    // Add new plan
    $('.kcg-partial-plan-create-form-wrapper form').on('submit', function(e) {
        e.preventDefault();
        $(this).find('.button').attr('disabled', true);

        var form = $(this);
        var instalment_score = $(this).find('.kcg-partial-instalment-statistics').text().trim();
        var planScore = instalment_score.replace(/[^0-9]/g, '');


        var error = kcgPartialInstalmnetValidation(form);

        if ( (parseInt(planScore) < 100) || (parseInt(planScore) > 100) ) {
            error = false;
            $(this).find('.kcg-partial-instalment-statistics').closest('.kcg-partial-instalment-percentage').append('<div class="kcg-partial-error">Instalment score below 100.</div>');
        } else {
            $(this).find('.kcg-partial-instalment-percentage .kcg-partial-error').remove();
        }


        if(error !== false) {
            var dataArray = [];
            $(this).find('.kcg-partial-instalment-row').each(function(){
                var instalment_value = $(this).find('input[name="kcg-partial-plan-value[]"]').val();
                var interval_value = $(this).find('input[name="kcg-partial-interval-value[]"]').val();
                var interval_time = $(this).find('select[name="kcg-partial-plan-interval-time[]"]').val();
                dataArray.push({
                    'instalment_value': instalment_value,
                    'interval_value': interval_value,
                    'interval_time': interval_time,
                });
            });

            var planName = $(this).find('input[name="kcg-partial-plan-name"]').val();
            var instalmentSize = $(this).find('input[name="kcg-partial-plan-instalment"]').val();

            var planData = {
                'plan-name': planName,
                'instalment': instalmentSize,
                'schedule-data': dataArray,
            };
            


            $.ajax({
                type       : 'POST',
                url        : object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_instalment_plan_save_callback',
                    nonce: object_kcgpartial.nonce,
                    'form-data' : planData,
                },
                beforeSend: function(xhr) {
                    form.find('.kcg-partial-payment-field-submission').append('<div class="kcgpartial-processing-text">Saving...</div>'); 
                },
            }).done(function(response) {
                // console.log(response);
                if(response['status'] == true) {
                    form.find('.kcgpartial-processing-text').remove(); 
                    form[0].reset();
                    alert(response['message']);
                    location.reload();
                }
                form.find('.button').attr('disabled', false);
            }).fail(function(response) {
                console.log(response); 
            });
        } else {
            form.find('.kcgpartial-processing-text').remove();
            $(this).find('.button').attr('disabled', false);
        }
    });


    
    
    // Edit plan- open modal
    $(document).on('click', '.kcg-partial-edit-plan', function() {
        const plan_id = $(this).data('id');

        if(plan_id) {
            // Show modal
            $('.kcg-partial-payment-editplan-popup-wrapper').addClass('popup-open').fadeIn();
            $('.kcg-partial-payment-editplan-popup-wrapper').find('input[name="kcgpartial_plan_id"]').val(plan_id);


            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_edit_plan_popup_modal_open_callback',
                    nonce: object_kcgpartial.nonce,
                    'plan-id' : plan_id,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-payment-editplan-popup-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-payment-editplan-popup-wrapper').removeClass('loader');
                if(response['status'] == true){
                    $(document).find('.kcg-partial-payment-editplan-popup-wrapper input[name="kcg-partial-plan-name"]').val(response['plan-name']);
                    $(document).find('.kcg-partial-payment-editplan-popup-wrapper input[name="kcg-partial-plan-instalment"]').val(response['instalments']);
                    $(document).find('.kcg-partial-payment-editplan-popup-wrapper .kcg-partial-payment-plan-schedule-wrap').html(response['schdule-data']);
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });


    // Update plan
    $(document).on('click', '.kcg-partial-update-plan', function(e){
        e.preventDefault();

        var form = $(this).closest('form');
        var instalment_score = form.find('.kcg-partial-instalment-statistics').text().trim();
        var planScore = instalment_score.replace(/[^0-9]/g, '');

        var plan_id = form.find('input[name="kcgpartial_plan_id"]').val();

        form.find('.button').attr('disabled', true);


        var error = kcgPartialInstalmnetValidation(form);

        if (parseInt(planScore) < 100) {
            error = false;
            form.find('.kcg-partial-instalment-statistics').closest('.kcg-partial-instalment-percentage').append('<div class="kcg-partial-error">Instalment score below 100.</div>');
        } else {
            form.find('.kcg-partial-instalment-percentage .kcg-partial-error').remove();
        }


        if(error !== false) {
            var dataArray = [];
            if(plan_id) {
                form.find('.kcg-partial-instalment-row').each(function(){
                    var instalment_value = $(this).find('input[name="kcg-partial-plan-value[]"]').val();
                    var interval_value = $(this).find('input[name="kcg-partial-interval-value[]"]').val();
                    var interval_time = $(this).find('select[name="kcg-partial-plan-interval-time[]"]').val();
                    dataArray.push({
                        'instalment_value': instalment_value,
                        'interval_value': interval_value,
                        'interval_time': interval_time,
                    });
                });

                var planName = form.find('input[name="kcg-partial-plan-name"]').val();
                var instalmentSize = form.find('input[name="kcg-partial-plan-instalment"]').val();

                var planData = {
                    'plan-name': planName,
                    'instalment': instalmentSize,
                    'schedule-data': dataArray,
                };


                $.ajax({
                    type       : 'POST',
                    url        : object_kcgpartial.ajax_url,
                    data: {
                        action: 'kcgpartial_instalment_plan_update_callback',
                        nonce: object_kcgpartial.nonce,
                        'form-data' : planData,
                        'plan_id': plan_id,
                    },
                    beforeSend: function(xhr) {
                        form.find('.kcg-partial-payment-field-submission').append('<div class="kcgpartial-processing-text">Saving...</div>'); 
                    },
                }).done(function(response) {
                    // console.log(response);
                    if(response['status'] == true) {
                        form.find('.kcgpartial-processing-text').remove(); 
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
            form.find('.kcgpartial-processing-text').remove();
            form.find('.button').attr('disabled', false);
        }
    });


    // Close edit popup
    $(document).on('click', '.kcg-partial-popup-content .close-modal', function(e){
        e.preventDefault();
        $(document).find('.kcg-partial-payment-editplan-popup-wrapper').removeClass('popup-open');
        $(document).find('.kcg-partial-payment-editplan-popup-wrapper form')[0].reset();
        $(document).find('.kcg-partial-payment-editplan-popup-wrapper .kcg-partial-payment-plan-schedule-wrap').html('');
    });


    // Load instalments fields
    $(document).on('keyup', '.kcg-partial-plan-create-form-wrapper input[name="kcg-partial-plan-instalment"]', function(e){
        e.preventDefault();
        this.value = this.value.replace(/[^0-9]/g, '');
        var instalment = $(this).val();

        if($(this).closest('.kcg-partial-payment-editplan-popup-wrapper').length > 0) {
            var popup = true;
        } else {
            var popup = false;
        }

        if(instalment) {
            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_schedule_field_callback',
                    nonce: object_kcgpartial.nonce,
                    'instalment' : instalment,
                },
                beforeSend: function(xhr) {
                    if(popup === false) {
                        $(document).find('.kcg-partial-payment-container .kcg-partial-plan-create-form-wrapper').addClass('loader');
                    } else {
                        $(document).find('.kcg-partial-payment-editplan-popup-wrapper .kcg-partial-plan-create-form-wrapper').addClass('loader');
                    }
                }
            }).done(function(response) {
                // console.log(response);
                if(popup === false) {
                    $(document).find('.kcg-partial-plan-create-form-wrapper').removeClass('loader');
                    if(response['status'] == true) {
                        $(document).find('.kcg-partial-payment-container .kcg-partial-payment-plan-schedule-wrap').html(response['fields']);
                    }
                } else {
                    $(document).find('.kcg-partial-payment-editplan-popup-wrapper .kcg-partial-plan-create-form-wrapper').removeClass('loader');
                    if(response['status'] == true) {
                        $(document).find('.kcg-partial-payment-editplan-popup-wrapper .kcg-partial-payment-plan-schedule-wrap').html(response['fields']);
                    }
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }

    });



    // Change instalment percentage calculation
    $(document).on('keyup', '.kcg-partial-payment-plan-schedule-wrap .kcg-partial-input', function(e){
        e.preventDefault();
        this.value = this.value.replace(/[^0-9]/g, '');
        let total = 0;
        
        $('.kcg-partial-payment-plan-schedule-wrap input[name="kcg-partial-plan-value[]"]').each(function () {
            let val = parseFloat($(this).val()) || 0; // convert to number, ignore empty
            total += val;
        });

        $(this).closest('.kcg-partial-payment-plan-schedule-wrap').find('.kcg-partial-instalment-statistics').html(total+'%');

    });


    // Delete plan
    $(document).on('click', '.kcg-partial-delete-plan', function(e){
        e.preventDefault();
        const plan_id = $(this).data('id');

        if(plan_id) {
            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_delete_schedule_plan_callback',
                    nonce: object_kcgpartial.nonce,
                    'plan_id' : plan_id,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-plan-list-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-plan-list-wrapper').removeClass('loader');
                if(response['status'] == true) {
                    $(document).find('.kcg-partial-plan-list-wrapper tr[data-id="'+response['plan-id']+'"]').remove();
                }
            }).fail(function(response) {
                console.log(response); 
            });
        }
    });



    // Select all plans for bulk actions
    $('input[name="kcgpartial_select_all"]').on('change', function() {
        $('.kcg-partial-plan-list-wrapper input[name="kcgpartial_plan_ids[]"]').prop('checked', this.checked);
    });


    
    
    // Bulk actions delete selected plans
    $('.bulkactions form').on('submit', function(e) {
        e.preventDefault();
        
        var planData = [];
        var action = $(this).find('select[name="action"]').val();
        $('.kcg-partial-plan-list-wrapper input[name="kcgpartial_plan_ids[]"]').each(function() {
            if($(this).prop('checked')) {
                planData.push($(this).val());
            }
        });

        
        if(action == 'delete') {
            $.ajax({
                type: 'POST',
                url: object_kcgpartial.ajax_url,
                data: {
                    action: 'kcgpartial_bulk_action_delete_callback',
                    nonce: object_kcgpartial.nonce,
                    'form-data' : planData,
                },
                beforeSend: function(xhr) {
                    $(document).find('.kcg-partial-plan-list-wrapper').addClass('loader');
                }
            }).done(function(response) {
                // console.log(response);
                $(document).find('.kcg-partial-plan-list-wrapper').removeClass('loader');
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
    function kcgPartialInstalmnetValidation( form ){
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
