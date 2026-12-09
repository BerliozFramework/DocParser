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
        $errors = [];
        $queryHtml = $this->htmlSelector->query($page->getContents());
        $anchors = [];

        foreach (['link' => ['a[href]', 'href'], 'media' => ['[src]', 'src']] as $type => [$selector, $attribute]) {
            foreach ($queryHtml->find($selector) as $element) {
                $brokenPath = $this->getBrokenPath($element->attr($attribute), $documentation, $page, $type, $anchors);
                if (null !== $brokenPath) {
                    $errors[] = ['page' => $page, 'type' => $type, 'path' => $brokenPath];
                }
            }
        }

        return $errors;
    }

    /** @param array<string, array<string, true>> $anchors Anchor names indexed lazily for this check. */
    private function getBrokenPath(
        string $reference,
        Documentation $documentation,
        Page $page,
        string $type,
        array &$anchors
    ): ?string {
        $url = parse_url($reference);
        if (false === $url || isset($url['scheme']) || isset($url['host'])) {
            return null;
        }

        $target = $page;
        if ('' !== ($url['path'] ?? '')) {
            $path = b_resolve_absolute_path('/' . $page->getPath(), $url['path']);
            $target = null === $path ? null : $documentation->getFiles()->findByPath($path);
            if (null === $target) {
                return $url['path'];
            }
        }

        if ('link' !== $type || !$target instanceof Page || !isset($url['fragment'])) {
            return null;
        }

        // Text-fragment directives are interpreted by the browser, not as element IDs.
        $fragment = rawurldecode(explode(':~:', $url['fragment'], 2)[0]);
        if ('' === $fragment || 0 === strcasecmp($fragment, 'top')) {
            return null;
        }

        $targetPath = $target->getPath();
        $anchors[$targetPath] ??= $this->getAnchors($target);

        return isset($anchors[$targetPath][$fragment]) ? null : $reference;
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
