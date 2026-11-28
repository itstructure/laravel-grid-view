<?php

namespace Itstructure\GridView\Helpers;

use Itstructure\GridView\Traits\Attributable;

/**
 * Class HtmlAttributes
 * Builds a string of html attributes from an array, the same way as for columns and actions (values are escaped).
 * @package Itstructure\GridView\Helpers
 */
class HtmlAttributes
{
    use Attributable;

    /**
     * HtmlAttributes constructor.
     * @param array $htmlAttributes
     */
    public function __construct(array $htmlAttributes = [])
    {
        $this->htmlAttributes = $htmlAttributes;
    }
}
