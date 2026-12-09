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

use Berlioz\DocParser\Doc\Documentation;
use Berlioz\DocParser\Doc\File\Page;
use Berlioz\DocParser\DocGenerator;
use Berlioz\DocParser\Parser\Markdown;
use Berlioz\DocParser\Tests\TraitFakeDocumentation;
use Berlioz\DocParser\Treatment\PathTreatment;
use Berlioz\HtmlSelector\HtmlSelector;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PHPUnit\Framework\TestCase;

class PathTreatmentTest extends TestCase
{
    use TraitFakeDocumentation;

    public function testQueryStringsSurvivePathAndAnchorResolution(): void
    {
        $filesystem = new Filesystem(new InMemoryFilesystemAdapter());
        $filesystem->write('docs/index.md', <<<'HTML'
            <a href="my%20guide.md?lang=fr&amp;tag=a%2Fb&amp;tag=c+d#installation">Guide</a>
            <img src="/assets/image.png?v=2">
            <a href="my%20guide.md?#installation">Empty query</a>
            <a href="?lang=fr">Current page</a>
            HTML);
        $filesystem->write('docs/my guide.md', "## Setup\n\n### Installation");
        $filesystem->write('assets/image.png', '');

        $generator = (new DocGenerator())->addParser(new Markdown());
        $documentation = $generator->handle('test', $filesystem);
        $page = $documentation->handle('docs/index');
        $this->assertSame(
            './my guide?lang=fr#installation',
            (new PathTreatment())->getPathResolved('/docs/my%20guide.md?lang=fr#installation', $page, $documentation)
        );
        $html = (new HtmlSelector())->query($page->getContents());

        $this->assertSame(
            './my%20guide?lang=fr&tag=a%2Fb&tag=c+d#setup-installation',
            $html->find('a:contains(Guide)')->attr('href')
        );
        $this->assertSame('../assets/image.png?v=2', $html->find('img')->attr('src'));
        $this->assertSame('./my%20guide?#setup-installation', $html->find('a:contains(Empty query)')->attr('href'));
        $this->assertSame('?lang=fr', $html->find('a:contains(Current page)')->attr('href'));
    }

    public function testLinkToPageWithSpaceIsEncoded()
    {
        $documentation = $this->getFakeDocumentation();

        /** @var Page $page */
        $page = $documentation->getFiles()->findByPath('with space/my page');
        $this->assertNotNull($page);

        $query = (new HtmlSelector())->query($page->getContents());

        // Link to a sibling page whose path contains a space must be encoded.
        $sibling = $query->find('a:contains(sibling)');
        $this->assertCount(1, $sibling);
        $this->assertEquals('./other%20page', $sibling->attr('href'));

        // Link to the home page (no space) stays unchanged.
        $home = $query->find('a:contains(home page)');
        $this->assertCount(1, $home);
        $this->assertEquals('../index', $home->attr('href'));
    }

    public function testLinkClimbingAboveRootIsKeptUnchanged()
    {
        $documentation = new Documentation('test');

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, '<a href="../../../../outside.md">Outside</a>');
        rewind($stream);
        $page = new Page($stream, 'dir/page.md', 'text/html');
        $documentation->getFiles()->addFile($page);

        // Resolution returns null (climbs above root); must not crash and the
        // original href must be preserved.
        (new PathTreatment())->handle($documentation);

        $query = (new HtmlSelector())->query($page->getContents());
        $this->assertEquals('../../../../outside.md', $query->find('a')->attr('href'));
    }

    public function testEncodedLinkResolvesToPage()
    {
        $documentation = $this->getFakeDocumentation();

        /** @var Page $page */
        $page = $documentation->getFiles()->findByPath('with space/my page');
        $this->assertNotNull($page);

        $query = (new HtmlSelector())->query($page->getContents());
        $href = $query->find('a:contains(sibling)')->attr('href');
        $this->assertNotNull($href);

        // The encoded href, once resolved against the current page, must
        // point back to an existing page in the documentation.
        $resolved = ltrim(b_resolve_absolute_path('/' . $page->getPath(), $href), '/');
        $this->assertNotNull($documentation->handle($resolved));
    }
}
