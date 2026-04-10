jQuery(function($){
    $(document).on('mouseenter', '.kcg-deposit-tooltip span.tooltip-icon', function () {
        $(this)
            .closest('.kcg-deposit-tooltip')
            .find('.kcg-deposit-tooltip-content')
            .addClass('tooltip-show');
        }
    );

    $(document).on('mouseleave', '.kcg-deposit-tooltip span.tooltip-icon', function () {
        $(this)
            .closest('.kcg-deposit-tooltip')
            .find('.kcg-deposit-tooltip-content')
            .removeClass('tooltip-show');
        }
    );
});
