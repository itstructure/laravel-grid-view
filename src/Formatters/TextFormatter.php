<?php

namespace Itstructure\GridView\Formatters;

use Itstructure\GridView\Helpers\HtmlHelper;

/**
 * Class TextFormatter
 * @package Itstructure\GridView\Formatters
 */
class TextFormatter extends BaseFormatter
{
    /**
     * @var null|string
     */
    protected $allowableTags = null;

    /**
     * Format value as simple text without html tags.
     * Then special html characters are escaped. Already escaped entities (like &amp;) are not escaped twice.
     * If allowableTags are set, the value is not escaped, else the allowed tags would be shown as text.
     * @param $value
     * @return mixed
     */
    public function format($value)
    {
        $value = strip_tags((string)$value, $this->allowableTags);

        if (!empty($this->allowableTags)) {
            return $value;
        }

        return HtmlHelper::encode($value, $this->charset, false);
    }
}
