<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Entity;

use c975L\BookBundle\Enum\BookMediaKind;
use c975L\BookBundle\Repository\MediaRepository;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Contract\VichMultiSizeImageInterface;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ORM\Table(name: 'book_media')]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'owner_type', type: 'string')]
#[ORM\DiscriminatorMap([
    'serie' => SerieMedia::class,
    'book' => BookMedia::class,
    'contributor' => ContributorMedia::class,
    'book_marketing' => BookMarketing::class,
    'book_presse' => BookPresse::class,
    'book_video' => BookVideo::class,
    'strip' => StripMedia::class,
    'character' => CharacterMedia::class,
    'book_edition_file' => BookEditionFile::class,
    'book_printable' => BookPrintable::class,
    'book_coloring' => BookColoring::class,
])]
abstract class Media implements \Stringable, TranslatedRowInterface
{
    use UserTrait;

    // Subclasses keep their relation and path since inversedBy differs and AssociationOverride is unsupported under SINGLE_TABLE

    // The root every subclass writes under (see their getVichMediaPath), and what BookBackupPathProvider declares to ConfigBundle
    public const string MEDIA_DIRECTORY = 'medias/book';

    // Image types checked on the file's bytes, only those UiMediaNamer names itself, no SVG since it runs scripts on our origin
    public const array IMAGE_UPLOAD_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    // MIME types for a row holding any media, without SVG, under the names detection gives them
    public const array FILE_UPLOAD_TYPES = [
        ...self::IMAGE_UPLOAD_TYPES,
        'application/pdf',
        'application/epub+zip',
        'audio/mpeg',
        'audio/mp4',
        'audio/x-m4a',
        'audio/ogg',
        'audio/wav',
        'audio/x-wav',
        'video/mp4',
        'video/webm',
        'text/vtt',
    ];

    // Allowed extensions, since bytes alone let an SVG pass as video and UiMediaNamer would keep ".svg", running on our origin
    public const array FILE_UPLOAD_EXTENSIONS = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif', 'pdf', 'epub', 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'mp4', 'webm', 'vtt'];

    // Accessors matching UiBundle's Media contract for Slider and Image, AVIF still served though uploads refuse it
    private const array MIME_TYPES = [
        'avif' => 'image/avif',
        'epub' => 'application/epub+zip',
        'gif' => 'image/gif',
        'jpeg' => 'image/jpeg',
        'jpg' => 'image/jpeg',
        'm4a' => 'audio/mp4',
        'mp3' => 'audio/mpeg',
        'mp4' => 'video/mp4',
        // A recording can also come in ogg: without it the "Listen" card did not see the file, its type falling back on "application/octet-stream"
        'oga' => 'audio/ogg',
        'ogg' => 'audio/ogg',
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        // The pages' timecodes (BookMediaKind::Cues), read by the Reader
        'vtt' => 'text/vtt',
        'wav' => 'audio/wav',
        'webm' => 'video/webm',
        'webp' => 'image/webp',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $position = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $kind = null;

    // 255 because Vich paths include the owner slug, and long slugs overflowed 100, failing the flush after the file was written
    #[ORM\Column(length: 255, nullable: true, unique: true)]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $title = null;

    #[ORM\Column(nullable: true)]
    private ?int $size = null;

    // The player's full address as pasted, rendered as is in the iframe once canonicalized by BookVideoNoCookieListener
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Assert\Url(protocols: ['http', 'https'])]
    private ?string $youtubeUrl = null;

    // Rewrites the address on save to a privacy-friendly one, on by default as the security policy allows only that origin
    #[ORM\Column(options: ['default' => true])]
    private bool $noCookie = true;

    // Publication day on the platform, for VideoObject, filled by "c975l:book:video-upload-dates" or typed by hand
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $uploadDate = null;

    // Upload declared once on the parent, each subclass adding only #[Vich\Uploadable] which is not inherited
    #[Vich\UploadableField(mapping: 'block_media', fileNameProperty: 'name', size: 'size')]
    protected ?File $file = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    // Translated title laid over at render, unmapped so rendering another language never writes over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    // A media row is written as soon as its owner is, whether or not a file has been picked - so it carries a date from the moment it exists, an upload simply moving that date forward (see setFile)
    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return (string) $this->getName();
    }

    // Rows exist with no file, templates must cope, and NotBlank on $name would reject uploads since Vich fills it after validation
    #[Assert\Callback]
    public function validateFileOrAddress(ExecutionContextInterface $context): void
    {
        if (null !== $this->file || null !== $this->name || null !== $this->youtubeUrl) {
            return;
        }

        $context->buildViolation('label.media_without_file')
            ->atPath('file')
            ->addViolation();
    }

    // Critical for preventing duplicates - overrides default Doctrine behavior
    public function equals(object $other): bool
    {
        if (!$other instanceof Media) {
            return false;
        }

        // If both entities have IDs, compare by ID
        if (null !== $this->getId() && null !== $other->getId()) {
            return $this->getId() === $other->getId();
        }

        // If one doesn't have an ID but both have names, compare by name
        if ($this->getName() && $other->getName()) {
            return $this->getName() === $other->getName();
        }

        // Otherwise, they're not equal
        return false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): static
    {
        $this->position = $position ?? 0;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    // Resize width for VichImageResizableInterface subclasses, 1200px for hero-type images and 800px otherwise, never enlarging
    public function getImageWidth(): int
    {
        return match ($this->kind) {
            BookMediaKind::Background->value, BookMediaKind::Page->value, BookMediaKind::VideoCover->value => 1200,
            default => 800,
        };
    }

    // The "-highres" sibling derived from the stored name, null without file or derivatives, callers still checking the disk
    public function getHighresFilename(): ?string
    {
        return $this instanceof VichMultiSizeImageInterface && null !== $this->name ? self::derivedFilename($this->name, '-highres') : null;
    }

    // The name a derivative of the stored file "$name" carries, its suffix before the extension where the listener puts it
    public static function derivedFilename(string $name, string $suffix): string
    {
        return (string) preg_replace('/(\.[^.\/]+)$/', $suffix . '$1', $name);
    }

    public function getKind(): ?string
    {
        return $this->kind;
    }

    public function setKind(?string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->translated['title'] ?? $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(?int $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file): static
    {
        $this->file = $file;

        if ($file) {
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    // Accessor for UiBundle's Slider media contract, read off the stored name to tell video from image
    public function getMimeType(): string
    {
        $extension = strtolower(pathinfo((string) $this->name, PATHINFO_EXTENSION));

        return self::MIME_TYPES[$extension] ?? 'application/octet-stream';
    }

    // The title typed in the back-office is the only text this hierarchy holds, so it stands as the alternative text too
    public function getAlt(): ?string
    {
        return $this->getTitle();
    }

    public function getLabel(): ?string
    {
        return null;
    }

    public function getWidth(): ?string
    {
        return null;
    }

    public function getHeight(): ?string
    {
        return null;
    }

    /** @return list<string> */
    public function getCssClasses(): array
    {
        return [];
    }

    public function isAbove(): bool
    {
        return false;
    }

    public function getCredits(): ?string
    {
        return null;
    }

    public function isRightsReserved(): bool
    {
        return false;
    }

    public function isNoCookie(): bool
    {
        return $this->noCookie;
    }

    public function setNoCookie(bool $noCookie): static
    {
        $this->noCookie = $noCookie;

        return $this;
    }

    public function getYoutubeUrl(): ?string
    {
        return $this->youtubeUrl;
    }

    public function setYoutubeUrl(?string $youtubeUrl): static
    {
        $this->youtubeUrl = $youtubeUrl;

        // No name is written: it is unique across the whole book_media table, and the same video may legitimately appear on two rows
        if (!empty($youtubeUrl)) {
            $this->setUpdatedAt(new \DateTimeImmutable());
        }

        return $this;
    }

    public function getUploadDate(): ?\DateTimeImmutable
    {
        return $this->uploadDate;
    }

    public function setUploadDate(?\DateTimeImmutable $uploadDate): static
    {
        $this->uploadDate = $uploadDate;

        return $this;
    }

    // Lays a translated title over the file's for one front render only, form screens having to keep the row's value
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The title the row itself carries, whatever language is being rendered - what a language screen offers as the thing to translate (see BookTranslator)
    public function getUntranslated(string $field): ?string
    {
        return 'title' === $field ? $this->title : null;
    }
}
