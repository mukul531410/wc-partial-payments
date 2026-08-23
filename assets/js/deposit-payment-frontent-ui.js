jQuery(function($){
    $(document).on('mouseenter', '.wpshpp-deposit-tooltip span.tooltip-icon', function () {
        $(this)
            .closest('.wpshpp-deposit-tooltip')
            .find('.wpshpp-deposit-tooltip-content')
            .addClass('tooltip-show');
        }
    );

    $(document).on('mouseleave', '.wpshpp-deposit-tooltip span.tooltip-icon', function () {
        $(this)
            .closest('.wpshpp-deposit-tooltip')
            .find('.wpshpp-deposit-tooltip-content')
            .removeClass('tooltip-show');
        }
    );
});
