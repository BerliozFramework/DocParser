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

namespace Berlioz\DocParser;

use Berlioz\DocParser\Doc\Documentation;
use Berlioz\DocParser\Doc\File\FileInterface;
use Berlioz\DocParser\Doc\File\Page;
use Berlioz\HtmlSelector\Exception\HtmlSelectorException;
use Berlioz\HtmlSelector\HtmlSelector;

class DocIntegrity
{
    private HtmlSelector $htmlSelector;
    /** @var array<string, array<string, true>> Anchors by page path, for the page being checked */
    private array $anchors = [];

    public function __construct()
    {
        $this->htmlSelector = new HtmlSelector();
    }

    /**
     * Check integrity of page.
     *
     * @param Documentation $documentation
     * @param Page $page
     *
     * @return array Each error identifies the source page, the type (link or media), and the missing path.
     *               For a missing anchor on an existing page, path contains the original href with its fragment.
     * @throws HtmlSelectorException
     */
    public function checkPage(Documentation $documentation, Page $page): array
    {
        $this->anchors = [];
        $errors = [];
        $queryHtml = $this->htmlSelector->query($page->getContents());

        foreach (['link' => ['a[href]', 'href'], 'media' => ['[src]', 'src']] as $type => [$selector, $attribute]) {
            foreach ($queryHtml->find($selector) as $element) {
                $reference = $element->attr($attribute);
                $url = parse_url($reference);

                // External reference
                if (false === $url || isset($url['scheme']) || isset($url['host'])) {
                    continue;
                }

                $target = $this->findTarget($documentation, $page, $url['path'] ?? '');

                if (null === $target) {
                    $errors[] = ['page' => $page, 'type' => $type, 'path' => $url['path']];
                    continue;
                }

                if ('link' === $type && !$this->hasAnchor($target, $url['fragment'] ?? '')) {
                    $errors[] = ['page' => $page, 'type' => $type, 'path' => $reference];
                }
            }
        }

        return $errors;
    }

    /**
     * Find the file targeted by a path, without changing the navigation.
     *
     * @param Documentation $documentation
     * @param Page $page Page containing the reference
     * @param string $path
     *
     * @return FileInterface|null
     */
    private function findTarget(Documentation $documentation, Page $page, string $path): ?FileInterface
    {
        // Reference to the page itself
        if ('' === $path) {
            return $page;
        }

        $absolutePath = b_resolve_absolute_path('/' . $page->getPath(), $path);

        if (null === $absolutePath) {
            return null;
        }

        return $documentation->getFiles()->findByPath($absolutePath);
    }

    /**
     * Check that a fragment targets an anchor of the file.
     *
     * @param FileInterface $file
     * @param string $fragment
     *
     * @return bool Always true for a raw file, an empty fragment, or "top" which targets the top of any page
     * @throws HtmlSelectorException
     */
    private function hasAnchor(FileInterface $file, string $fragment): bool
    {
        $fragment = rawurldecode($fragment);

        if (!$file instanceof Page || '' === $fragment || 0 === strcasecmp($fragment, 'top')) {
            return true;
        }

        $this->anchors[$path = $file->getPath()] ??= $this->getAnchors($file);

        return isset($this->anchors[$path][$fragment]);
    }

    private function getAnchors(Page $page): array
    {
        $query = $this->htmlSelector->query($page->getContents());
        $anchors = [];
        foreach ($query->find('[id]') as $element) {
            $anchors[$element->attr('id')] = true;
        }
        foreach ($query->find('a[name]') as $anchor) {
            $anchors[$anchor->attr('name')] = true;
        }

        return $anchors;
    }

    /**
     * Check integrity of documentation.
     *
     * @param Documentation $documentation
     *
     * @return array
     * @throws HtmlSelectorException
     */
    public function check(Documentation $documentation): array
    {
        $errors = [];

        foreach ($documentation->getFiles(fn(FileInterface $file) => $file instanceof Page) as $page) {
            array_push($errors, ...$this->checkPage($documentation, $page));
        }

        return $errors;
    }
}
