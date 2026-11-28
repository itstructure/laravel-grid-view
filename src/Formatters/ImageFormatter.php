<?php

namespace Itstructure\GridView\Formatters;

use Itstructure\GridView\Helpers\HtmlHelper;

/**
 * Class ImageFormatter.
 * @package Itstructure\GridView\Formatters
 */
class ImageFormatter extends BaseFormatter
{
    /**
     * Format value as image.
     * @param $value
     * @return mixed|string
     */
    public function format($value)
    {
        return '<img src="' . HtmlHelper::encode((string)$value, $this->charset) . '" ' . $this->buildHtmlAttributes() . ' />';
    }
}
