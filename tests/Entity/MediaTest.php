<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Entity;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\BookVideo;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Media;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Entity\StripMedia;
use c975L\UiBundle\Contract\VichImageResizableInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// Checks the whole accessor contract of UiBundle's Slider, since a missing one breaks the page
class MediaTest extends TestCase
{
    public function testAMediaReadsItsMimeTypeOffItsName(): void
    {
        $this->assertSame('image/webp', new BookMedia()->setName('medias/book/cover.webp')->getMimeType());
        $this->assertSame('video/mp4', new BookMedia()->setName('medias/book/trailer.MP4')->getMimeType());
        $this->assertSame('application/epub+zip', new BookMedia()->setName('medias/book/book.epub')->getMimeType());
    }

    // Hero, reader and video covers resized to hero width, others to block width
    public function testAnImageIsResizedToTheWidthItsKindCallsFor(): void
    {
        $this->assertInstanceOf(VichImageResizableInterface::class, new BookMedia());
        $this->assertSame(1200, new BookMedia()->setKind('background')->getImageWidth());
        $this->assertSame(1200, new BookMedia()->setKind('page')->getImageWidth());
        $this->assertSame(1200, new BookMedia()->setKind('video_cover')->getImageWidth());
        $this->assertSame(800, new BookMedia()->setKind('cover')->getImageWidth());
    }

    // A recording can also arrive as ogg: without it the "Listen" card did not see the file, its type falling back on a binary one
    public function testARecordingIsRecognizedWhateverTheAudioExtension(): void
    {
        $this->assertSame('audio/mpeg', new BookMedia()->setName('medias/book/chapter-01.mp3')->getMimeType());
        $this->assertSame('audio/ogg', new BookMedia()->setName('medias/book/chapter-01.ogg')->getMimeType());
        $this->assertSame('audio/ogg', new BookMedia()->setName('medias/book/chapter-01.OGA')->getMimeType());
        $this->assertSame('audio/mp4', new BookMedia()->setName('medias/book/chapter-01.m4a')->getMimeType());
        $this->assertSame('audio/wav', new BookMedia()->setName('medias/book/chapter-01.wav')->getMimeType());
    }

    // Ticked from the start: the privacy-respecting address is the only origin the site's security policy allows
    public function testAMediaAsksForThePrivacyRespectingAddressUntilToldOtherwise(): void
    {
        $this->assertTrue(new BookMedia()->isNoCookie());
        $this->assertFalse(new BookMedia()->setNoCookie(false)->isNoCookie());
    }

    // Whatever the Slider is handed must still be told apart from a video, so an unnamed or unknown file answers rather than breaking
    public function testAnUnknownExtensionFallsBackOnABinaryMimeType(): void
    {
        $this->assertSame('application/octet-stream', new BookMedia()->setName('medias/book/archive.xyz')->getMimeType());
        // A stored AVIF keeps being served as an image, while no new one is taken in
        $this->assertSame('image/avif', new BookMedia()->setName('medias/book/cover.avif')->getMimeType());
        $this->assertNotContains('avif', Media::FILE_UPLOAD_EXTENSIONS);
        $this->assertNotContains('image/avif', Media::IMAGE_UPLOAD_TYPES);
        $this->assertSame('application/octet-stream', new BookMedia()->getMimeType());
    }

    // A planche telling several kinds apart writes each under its own name, where a planche naming none would otherwise open its path on a dash the file carries for good
    public function testAPlancheMediaOnlyPrefixesItsPathWithAKindItHas(): void
    {
        $strip = new Strip()->setSlug('planche-1');

        $this->assertSame('medias/book/strips/planche-1', new StripMedia()->setStrip($strip)->getVichMediaPath());
        $this->assertSame('medias/book/strips/crayonne-planche-1', new StripMedia()->setStrip($strip)->setKind('crayonne')->getVichMediaPath());
    }

    public function testTheTitleStandsAsTheAlternativeText(): void
    {
        $this->assertSame('Couverture', new BookMedia()->setTitle('Couverture')->getAlt());
    }

    public function testAMediaAnswersEveryAccessorTheSliderReads(): void
    {
        $media = new BookMedia()->setName('medias/book/page-01.webp')->setTitle('Page 1');

        $this->assertNull($media->getLabel());
        $this->assertNull($media->getWidth());
        $this->assertNull($media->getHeight());
        $this->assertNull($media->getCredits());
        $this->assertSame([], $media->getCssClasses());
        $this->assertFalse($media->isAbove());
        $this->assertFalse($media->isRightsReserved());
    }

    // A cover added in the back-office and saved before any file is picked used to reach the database with no date at all, which the column refuses - it now carries one from the moment it is built
    public function testANewMediaAlreadyCarriesADate(): void
    {
        $this->assertNotNull(new BookMedia()->getUpdatedAt());
    }

    // Only validation stops empty dated rows, which templates would take instead of their placeholder
    public function testARowWithNoFileAtAllIsRefused(): void
    {
        $violations = $this->validator()->validate(new BookMedia());

        $this->assertCount(1, $violations);
        $this->assertSame('file', $violations[0]->getPropertyPath());
        $this->assertSame('label.media_without_file', $violations[0]->getMessageTemplate());
    }

    // Vich names the file after the validation has run, so a row holding the upload alone is the normal shape of a new entry
    public function testARowHoldingItsUploadOrItsNameIsAccepted(): void
    {
        $this->assertCount(0, $this->validator()->validate(new BookMedia()->setName('medias/book/cover.webp')));
    }

    // A hosted video stands for its own file, its address being what the player reads
    public function testAHostedVideoStandsForItsFile(): void
    {
        $this->assertCount(0, $this->validator()->validate(new BookVideo()->setYoutubeUrl('https://www.youtube.com/watch?v=abc')));
    }

    // Without Valid on each collection, empty entries are never validated
    public function testEveryCollectionOfMediasIsCascadedInto(): void
    {
        $owners = [
            Book::class => ['medias', 'videos', 'presses', 'marketings', 'printables'],
            Serie::class => ['medias'],
            Strip::class => ['medias'],
            Contributor::class => ['medias'],
        ];

        foreach ($owners as $owner => $properties) {
            foreach ($properties as $property) {
                $this->assertNotEmpty(
                    new \ReflectionProperty($owner, $property)->getAttributes(Assert\Valid::class),
                    sprintf('"%s::$%s" holds medias without being cascaded into', $owner, $property)
                );
            }
        }
    }

    private function validator(): ValidatorInterface
    {
        return Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }
}
