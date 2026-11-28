<?php

namespace Itstructure\GridView\Formatters;

use Itstructure\GridView\Helpers\HtmlHelper;

/**
 * Class UrlFormatter
 * @package Itstructure\GridView\Formatters
 */
class UrlFormatter extends BaseFormatter
{
    /**
     * @var string
     */
    protected $title = '';

    /**
     * Format value as url.
     * @param $value
     * @return mixed|string
     */
    public function format($value)
    {
        $value = HtmlHelper::encode((string)$value, $this->charset);

        // The title is set by a developer in the config, so it is not escaped (it can contain html, like an icon).
        return '<a href="' . $value . '" ' . $this->buildHtmlAttributes() . ' >' . (!empty($this->title) ? $this->title : $value) . '</a>';
    }
}
