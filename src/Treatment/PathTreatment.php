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
use Berlioz\HtmlSelector\Exception\HtmlSelectorException;
use Berlioz\HtmlSelector\HtmlSelector;

class PathTreatment implements TreatmentInterface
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
            $query = $this->htmlSelector->query($page->getContents());

            foreach (['href', 'src'] as $attribute) {
                foreach ($query->find('[' . $attribute . ']') as $link) {
                    $value = $this->resolveAttribute($link->attr($attribute), $page, $documentation);
                    $link->attr($attribute, $value);
                }
            }

            $page->setContents($query->find('html > body')->html());
        }
    }

    /**
     * Get path resolved.
     *
     * @param string $path
     * @param Page $page
     * @param Documentation $documentation
     *
     * @return string
     */
    public function getPathResolved(string $path, Page $page, Documentation $documentation): string
    {
        $url = parse_url($path);
        if (!isset($url['path']) || isset($url['scheme']) || isset($url['host'])) {
            return $path;
        }

        $absolutePath = b_resolve_absolute_path('/' . $page->getFilename(), $url['path']);
        if (null === $absolutePath) {
            return $path;
        }

        $linkedFile = $documentation->getFiles()->findByFilename($absolutePath);
        $target = $linkedFile ? '/' . $linkedFile->getPath() : $absolutePath;
        $relativePath = ltrim(b_resolve_relative_path($page->getPath(), $target), '/');

        return $relativePath . substr($path, strlen($url['path']));
    }

    /**
     * Resolve and encode the path, leaving the query string in its original URL form.
     */
    private function resolveAttribute(string $value, Page $page, Documentation $documentation): string
    {
        $url = parse_url($value);
        if (!isset($url['path']) || isset($url['scheme']) || isset($url['host'])) {
            return $value;
        }

        $path = $this->getPathResolved($url['path'], $page, $documentation);
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        if (isset($url['query'])) {
            $encoded .= '?' . $url['query'];
        }
        if (isset($url['fragment'])) {
            $encoded .= '#' . rawurlencode(rawurldecode($url['fragment']));
        }

        return $encoded;
    }
}
