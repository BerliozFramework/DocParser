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

namespace Berlioz\DocParser\Tests\Treatment;

use Berlioz\DocParser\Doc\File\Page;
use Berlioz\DocParser\DocGenerator;
use Berlioz\DocParser\Parser\Markdown;
use Berlioz\DocParser\Treatment\PageSummaryTreatment;
use Berlioz\HtmlSelector\HtmlSelector;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;

class PageSummaryTreatmentTest extends AbstractTestCase
{
    public function testMakePageSummary()
    {
        $pageSummaryTreatment = new PageSummaryTreatment();
        $documentation = $this->getDocumentation();

        /** @var Page $page */
        $page = $documentation->getFiles()->findByPath('tamen');

        $this->assertNotNull($page);
        $this->assertEquals(0, $page->getSummary()->countRecursive());

        $pageSummaryTreatment->makePageSummary($page);

        $this->assertEquals(5, $page->getSummary()->countRecursive());
    }

    public function testExplicitHeadingIdsTakePriorityAndDuplicatesUseTheNextFreeSuffix(): void
    {
        $filesystem = new Filesystem(new InMemoryFilesystemAdapter());
        $filesystem->write('guide.md', <<<'HTML'
            <h2>Installation</h2>
            <h2 id="installation">Installer</h2>
            <h2 id="installation">Installer encore</h2>
            <h2 id="installation">Réinstaller</h2>
            <span id="installation-2">Note</span>
            <a href="#installation">Voir Installer</a>
            HTML);
        $generator = (new DocGenerator())->addParser(new Markdown());
        $page = $generator->handle('test', $filesystem)->handle('guide');
        $this->assertInstanceOf(Page::class, $page);

        $html = (new HtmlSelector())->query($page->getContents());
        $ids = [];
        foreach ($html->find('h2') as $heading) {
            $ids[] = $heading->attr('id');
        }
        $this->assertSame(['installation-1', 'installation', 'installation-3', 'installation-4'], $ids);
        $this->assertSame($ids, array_map(fn($entry) => $entry->getId(), $page->getSummary()->getEntries()));
        $this->assertSame('#installation', $html->find('a')->attr('href'));
    }
}
