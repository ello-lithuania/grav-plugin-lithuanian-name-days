<?php

/**
 * @package    Lithuanian Name Days
 * @copyright  Copyright (C) 2026 Justas Arbatauskis
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin\Shortcodes;

use Grav\Common\Grav;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * [lt-name-days days="3" limit="5" show_date="0" language="lt" /]
 */
class LtNameDaysShortcode extends Shortcode
{
    public function init()
    {
        $this->shortcode->getHandlers()->add('lt-name-days', static function (ShortcodeInterface $sc): string {
            $function = Grav::instance()['twig']->twig()->getFunction('lt_name_days');

            return $function ? (string) call_user_func($function->getCallable(), array_filter($sc->getParameters(), 'is_string')) : '';
        });
    }
}
