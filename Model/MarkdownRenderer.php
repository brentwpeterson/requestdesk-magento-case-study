<?php
/**
 * @category    MagentoAssociation
 * @package     RequestDesk_CaseStudy
 */

declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use cebe\markdown\GithubMarkdown;
use Magento\Framework\Escaper;

/**
 * Renders the Markdown body of a case study as safe HTML.
 *
 * Case study content is submitted by members, so the parsed output is put through Escaper's tag whitelist.
 * That strips anything not listed below, escapes attribute values, and drops javascript:/data:/vbscript: hrefs.
 */
class MarkdownRenderer
{
    /** @var string[] */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'del', 's',
        'a',
        'ul', 'ol', 'li',
        'blockquote', 'code', 'pre',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    /**
     * @param \cebe\markdown\GithubMarkdown $markdown
     * @param \Magento\Framework\Escaper $escaper
     */
    public function __construct(
        private readonly GithubMarkdown $markdown,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Render Markdown to sanitised HTML
     *
     * @param string|null $markdown
     * @return string
     */
    public function render(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        return (string) $this->escaper->escapeHtml($this->markdown->parse($markdown), self::ALLOWED_TAGS);
    }
}
