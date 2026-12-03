<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Model;

use Magento\Framework\Escaper;

/**
 * Builds the "by Name" markup and places it inside one rendered comment row.
 */
class RowMarkup
{
    private const COMMENT_DIV = '<div class="note-list-comment">';

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * @param Escaper $escaper
     */
    public function __construct(Escaper $escaper)
    {
        $this->escaper = $escaper;
    }

    /**
     * @param string $label
     * @return string
     */
    public function span(string $label): string
    {
        return '<span class="note-list-customer mconnect-comment-author">'
            . $this->escaper->escapeHtml((string)__('by %1', $label))
            . '</span>';
    }

    /**
     * Insert markup before the row's comment text, or before the row's closing tag.
     *
     * @param string $row HTML that starts right after the row's opening li tag
     * @param string $markup
     * @return string
     */
    public function insert(string $row, string $markup): string
    {
        $end = strpos($row, '</li>');
        if ($end === false) {
            $end = strlen($row);
        }
        $comment = strpos($row, self::COMMENT_DIV);
        $pos = ($comment !== false && $comment < $end) ? $comment : $end;
        return substr($row, 0, $pos) . $markup . substr($row, $pos);
    }
}
