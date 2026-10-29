/**
 * SMCstylus_CronManager – Jobs page: confirmations and schedule preview.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    return function (config, element) {
        var $root = $(element), timers = new WeakMap();

        // buttons that need the confirm below stay disabled until it is wired
        $root.find('[data-js-enable]').prop('disabled', false);

        // one confirm for Disable, a second one for critical jobs
        $root.on('submit', 'form[data-confirm]', function () {
            var $f = $(this);

            if (!window.confirm($f.data('confirm'))) {
                return false;
            }
            if ($f.data('confirm2')) {
                if (!window.confirm($f.data('confirm2'))) {
                    return false;
                }
                // the server refuses a critical job without this
                $f.find('input[name=confirm_critical]').remove();
                $f.append('<input type="hidden" name="confirm_critical" value="1">');
            }

            return true;
        });

        // the Reset button sends an empty expression
        $root.on('click', '[data-reset]', function () {
            $(this).closest('form').find('.smc-cron-expr').val('');
        });

        $root.on('input', '.smc-cron-expr', function () {
            var input = this, $out = $(input).closest('form').find('.smc-cron-preview');

            clearTimeout(timers.get(input));
            timers.set(input, setTimeout(function () {
                var expr = $.trim(input.value);

                if (!expr) {
                    $out.text('');

                    return;
                }
                $.getJSON(config.previewUrl, {expr: expr}).done(function (r) {
                    $out.toggleClass('smc-cron-invalid', !r.valid);
                    if (!r.valid) {
                        $out.text($t('Invalid cron expression'));
                    } else if (!r.runs.length) {
                        $out.text($t('No run within the next 31 days'));
                    } else {
                        $out.text($t('Next runs') + ': ' + r.runs.join(' · '));
                    }
                });
            }, 300));
        });
    };
});
