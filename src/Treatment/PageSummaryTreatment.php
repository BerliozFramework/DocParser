<?php
/**
 * This file is part of Berlioz framework.
 *
 * @license   https://opensource.org/licenses/MIT MIT License
 * @copyright 2020 Ronan GIRON
 * @author    Ronan GIRON <https://github.com/ElGigi>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, to the root.
 */

declare(strict_types=1);

namespace Berlioz\DocParser\Treatment;

use Berlioz\DocParser\Doc\Documentation;
use Berlioz\DocParser\Doc\File\Page;
use Berlioz\DocParser\Doc\Summary\Entry;
use Berlioz\HtmlSelector\Exception\HtmlSelectorException;
use Berlioz\HtmlSelector\HtmlSelector;
use Berlioz\HtmlSelector\Query\Query;

class PageSummaryTreatment implements TreatmentInterface
{
    private HtmlSelector $htmlSelector;

    public function __construct()
    {
        $this->htmlSelector = new HtmlSelector();
    }

    /**
     * @inheritDoc
     * @throws HtmlSelectorException
     */
    public function handle(Documentation $documentation): void
    {
        /** @var Page $page */
        foreach ($documentation->getFiles()->filter(fn($file) => $file instanceof Page) as $page) {
            $this->makePageSummary($page);
        }
    }

    /**
     * Get summary for a page.
     *
     * @param Page $page
     *
     * @throws HtmlSelectorException
     */
    public function makePageSummary(Page $page): void
    {
        $summary = $page->getSummary();
        $query = $this->htmlSelector->query($page->getContents());
        $headers = $query->find(':header:not(h1)');

        // Generated ids must not take an explicit id from an element later in the page.
        $reservedIds = [];
        $usedIds = [];
        foreach ($query->find('[id]') as $element) {
            $elementId = $element->attr('id');
            $reservedIds[$elementId] = true;
            if (!$element->is(':header:not(h1)')) {
                $usedIds[$elementId] = true;
            }
        }

        $entries = [];
        foreach ($headers as $header) {
            // Header level
            $headerLevel = $this->getSummaryDepth($header);

            // Remove old parent
            for ($i = count($entries) - 1; $i >= 0; $i--) {
                if ($entries[$i]['level'] >= $headerLevel) {
                    array_pop($entries);
                }
            }

            // Get or generate id for header
            $explicitId = $header->attr('id');
            $headingId = $explicitId;
            if (null === $headingId) {
                $headingId = '';
                foreach ($entries as $entry) {
                    /** @var Entry $entry */
                    $entry = $entry['entry'];
                    $headingId .= $this->prepareId($entry->getTitle()) . '-';
                }
                $headingId .= $this->prepareId($header->text());
            }

            // Only the first heading with an explicit id can claim its reservation.
            $idPattern = $headingId;
            $i = 1;
            while (isset($usedIds[$headingId]) || ($headingId !== $explicitId && isset($reservedIds[$headingId]))) {
                $headingId = sprintf('%s-%d', $idPattern, $i);
                $i++;
            }
            $usedIds[$headingId] = true;

            // Set id to header
            $header->attr('id', $headingId);

            // Create summary entry
            $entry = new Entry($header->text(), $page->getPath());
            $entry->setId($headingId);

            // Add entry to summary hierarchy
            if (($lastEntry = end($entries)) !== false) {
                /** @var Entry $lastEntry */
                $lastEntry = $lastEntry['entry'];
                $lastEntry->addEntry($entry);
            }

            $entries[] = ['entry' => $entry, 'level' => $headerLevel];

            if (count($entries) <= 1) {
                $summary->addEntry($entry);
            }
        }

        $page->setContents($query->find('html > body')->html());

        $summary->orderEntries();
    }

    /**
     * Prepare ID.
     *
     * @param string $str
     *
     * @return string
     */
    private function prepareId(string $str): string
    {
        $id = preg_replace(['/[^\w\s\-]/i', '/\s+/', '/-{2,}/'], ['', '-', '-'], $str);

        return trim(mb_strtolower($id), '-');
    }

    /**
     * Get summary nesting depth for a header element.
     *
     * Since h1 is excluded from page summaries, h2 becomes depth 1 (root),
     * h3 becomes depth 2, etc.
     *
     * @param Query $element
     *
     * @return int Depth starting at 1 for h2
     * @throws HtmlSelectorException
     */
    private function getSummaryDepth(Query $element): int
    {
        if ($element->is('h3')) {
            return 2;
        }
        if ($element->is('h4')) {
            return 3;
        }
        if ($element->is('h5')) {
            return 4;
        }
        if ($element->is('h6')) {
            return 5;
        }

        return 1;
    }
}
