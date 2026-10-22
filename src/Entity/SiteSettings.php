<?php

namespace App\Entity;

use App\Repository\SiteSettingsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Single row holding the editable identity of the site: colors, hero, contact details.
 */
#[ORM\Entity(repositoryClass: SiteSettingsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class SiteSettings
{
    public const DEFAULT_COLORS = [
        'primaryColor' => '#162233',
        'accentColor' => '#fcd116',
        'highlightColor' => '#e8112d',
        'inkColor' => '#102a2a',
        'mutedColor' => '#51605f',
        'surfaceColor' => '#f8f7f2',
        'cardColor' => '#ffffff',
        'borderColor' => '#d9e2de',
    ];

    /** Font sizes: text scale in %, headings in px (desktop size, reduced on small screens). */
    public const DEFAULT_SIZES = [
        'fontScale' => 100,
        'heroTitleSize' => 64,
        'pageTitleSize' => 48,
        'sectionTitleSize' => 36,
    ];

    private const HEX = '/^#[0-9a-fA-F]{6}$/';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    private ?string $siteName = 'Ministère de la Communication';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $siteSubtitle = 'Chargé des Médias | République du Bénin';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $footerTagline = "La voix officielle d'un Bénin informé, connecté et confiant.";

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $primaryColor = self::DEFAULT_COLORS['primaryColor'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $accentColor = self::DEFAULT_COLORS['accentColor'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $highlightColor = self::DEFAULT_COLORS['highlightColor'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $inkColor = self::DEFAULT_COLORS['inkColor'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $mutedColor = self::DEFAULT_COLORS['mutedColor'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $surfaceColor = self::DEFAULT_COLORS['surfaceColor'];

    #[ORM\Column(length: 7, options: ['default' => '#ffffff'])]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $cardColor = self::DEFAULT_COLORS['cardColor'];

    #[ORM\Column(options: ['default' => 100])]
    #[Assert\NotNull]
    #[Assert\Range(min: 80, max: 130, notInRangeMessage: 'Entre {{ min }} % et {{ max }} %.')]
    private ?int $fontScale = self::DEFAULT_SIZES['fontScale'];

    #[ORM\Column(options: ['default' => 64])]
    #[Assert\NotNull]
    #[Assert\Range(min: 32, max: 96, notInRangeMessage: 'Entre {{ min }} et {{ max }} px.')]
    private ?int $heroTitleSize = self::DEFAULT_SIZES['heroTitleSize'];

    #[ORM\Column(options: ['default' => 48])]
    #[Assert\NotNull]
    #[Assert\Range(min: 24, max: 72, notInRangeMessage: 'Entre {{ min }} et {{ max }} px.')]
    private ?int $pageTitleSize = self::DEFAULT_SIZES['pageTitleSize'];

    #[ORM\Column(options: ['default' => 36])]
    #[Assert\NotNull]
    #[Assert\Range(min: 20, max: 56, notInRangeMessage: 'Entre {{ min }} et {{ max }} px.')]
    private ?int $sectionTitleSize = self::DEFAULT_SIZES['sectionTitleSize'];

    #[ORM\Column(length: 7)]
    #[Assert\Regex(self::HEX, message: 'Couleur hexadécimale attendue (#RRGGBB).')]
    private ?string $borderColor = self::DEFAULT_COLORS['borderColor'];

    /** Rich text (HTML from the admin editor): line breaks, bold, italic. */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $heroTitle = "<div>La voix de<br><em>l'action publique.</em></div>";

    /** Rich text (HTML from the admin editor). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $heroText = '<div>Garantir une information fiable, moderniser nos médias et porter la vision gouvernementale avec transparence et innovation.</div>';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $heroImage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $consultationTitle = "Participez au dialogue national sur l'évolution de la communication";

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $consultationText = 'Le ministère invite les professionnels, la société civile et les citoyens à contribuer aux projets de réformes et aux enquêtes publiques en cours. Votre voix compte pour construire l\'avenir des médias au Bénin.';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $address = 'Avenue Jean-Paul II, Cotonou, République du Bénin';

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $phone = '+229 21 30 14 14';

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    private ?string $email = 'contact@communication.gouv.bj';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $openingHours = 'Lundi au Vendredi, 08h00 - 17h30';

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $facebookUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $xUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $youtubeUrl = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $ministerName = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $ministerFunction = 'Ministre de la Communication, chargé des Médias';

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $ministerAppointment = 'Mai 2026';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ministerPhoto = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $ministerFacebookUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $ministerXUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $ministerInstagramUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $ministerLinkedinUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $ministerYoutubeUrl = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @return array<string, string> CSS custom property name => value
     */
    public function getCssVariables(): array
    {
        $names = [
            'primary' => 'primaryColor',
            'accent' => 'accentColor',
            'highlight' => 'highlightColor',
            'ink' => 'inkColor',
            'muted' => 'mutedColor',
            'surface' => 'surfaceColor',
            'card' => 'cardColor',
            'line' => 'borderColor',
        ];

        // An invalid value (e.g. a form being corrected) falls back to the default color.
        return array_map(
            fn (string $property) => preg_match(self::HEX, (string) $this->$property) ? $this->$property : self::DEFAULT_COLORS[$property],
            $names,
        );
    }

    /**
     * Every CSS custom property of the public theme: colors, readable text colors for
     * colored backgrounds, and font sizes.
     *
     * @return array<string, string>
     */
    public function getThemeVariables(): array
    {
        $colors = $this->getCssVariables();
        $dark = self::relativeLuminance($colors['ink']) < 0.2 ? $colors['ink'] : '#111111';

        $variables = [];
        foreach ($colors as $name => $value) {
            $variables['--color-'.$name] = $value;
        }
        foreach (['primary', 'accent', 'highlight', 'ink'] as $name) {
            $variables['--color-on-'.$name] = self::readableOn($colors[$name], $dark);
        }

        $sizes = [
            'fontScale' => $this->fontScale,
            'heroTitleSize' => $this->heroTitleSize,
            'pageTitleSize' => $this->pageTitleSize,
            'sectionTitleSize' => $this->sectionTitleSize,
        ];
        foreach ($sizes as $key => $value) {
            $sizes[$key] = (int) ($value ?? self::DEFAULT_SIZES[$key]);
        }
        $variables['--font-scale'] = rtrim(rtrim(number_format($sizes['fontScale'] / 100, 2, '.', ''), '0'), '.');
        $variables['--fs-hero'] = $sizes['heroTitleSize'].'px';
        $variables['--fs-page-title'] = $sizes['pageTitleSize'].'px';
        $variables['--fs-section-title'] = $sizes['sectionTitleSize'].'px';

        return $variables;
    }

    /**
     * White or dark text, whichever contrasts most with the given background (WCAG ratio).
     */
    public static function readableOn(string $background, string $dark = '#111111'): string
    {
        $bg = self::relativeLuminance($background);
        $contrastWhite = 1.05 / ($bg + 0.05);
        $contrastDark = ($bg + 0.05) / (self::relativeLuminance($dark) + 0.05);

        return $contrastWhite >= $contrastDark ? '#ffffff' : $dark;
    }

    private static function relativeLuminance(string $hex): float
    {
        $channels = array_map(
            static function (string $c): float {
                $c = hexdec($c) / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            },
            str_split(substr($hex, 1, 6), 2),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Accepts "162233", "#162233", "#FFF" or " #ffffff " and returns "#rrggbb".
     * Anything else is returned unchanged so that validation reports it.
     */
    public static function normalizeHex(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }
        $hex = ltrim(trim($value), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return preg_match('/^[0-9a-fA-F]{6}$/', $hex) ? '#'.strtolower($hex) : trim($value);
    }

    public function resetColors(): void
    {
        foreach (self::DEFAULT_COLORS as $property => $value) {
            $this->$property = $value;
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSiteName(): ?string
    {
        return $this->siteName;
    }

    public function setSiteName(?string $siteName): static
    {
        $this->siteName = $siteName;

        return $this;
    }

    public function getSiteSubtitle(): ?string
    {
        return $this->siteSubtitle;
    }

    public function setSiteSubtitle(?string $siteSubtitle): static
    {
        $this->siteSubtitle = $siteSubtitle;

        return $this;
    }

    public function getFooterTagline(): ?string
    {
        return $this->footerTagline;
    }

    public function setFooterTagline(?string $footerTagline): static
    {
        $this->footerTagline = $footerTagline;

        return $this;
    }

    public function getPrimaryColor(): ?string
    {
        return $this->primaryColor;
    }

    public function setPrimaryColor(?string $primaryColor): static
    {
        $this->primaryColor = self::normalizeHex($primaryColor);

        return $this;
    }

    public function getAccentColor(): ?string
    {
        return $this->accentColor;
    }

    public function setAccentColor(?string $accentColor): static
    {
        $this->accentColor = self::normalizeHex($accentColor);

        return $this;
    }

    public function getHighlightColor(): ?string
    {
        return $this->highlightColor;
    }

    public function setHighlightColor(?string $highlightColor): static
    {
        $this->highlightColor = self::normalizeHex($highlightColor);

        return $this;
    }

    public function getInkColor(): ?string
    {
        return $this->inkColor;
    }

    public function setInkColor(?string $inkColor): static
    {
        $this->inkColor = self::normalizeHex($inkColor);

        return $this;
    }

    public function getMutedColor(): ?string
    {
        return $this->mutedColor;
    }

    public function setMutedColor(?string $mutedColor): static
    {
        $this->mutedColor = self::normalizeHex($mutedColor);

        return $this;
    }

    public function getSurfaceColor(): ?string
    {
        return $this->surfaceColor;
    }

    public function setSurfaceColor(?string $surfaceColor): static
    {
        $this->surfaceColor = self::normalizeHex($surfaceColor);

        return $this;
    }

    public function getBorderColor(): ?string
    {
        return $this->borderColor;
    }

    public function setBorderColor(?string $borderColor): static
    {
        $this->borderColor = self::normalizeHex($borderColor);

        return $this;
    }


    public function getHeroTitle(): ?string
    {
        return $this->heroTitle;
    }

    public function setHeroTitle(?string $heroTitle): static
    {
        $this->heroTitle = $heroTitle;

        return $this;
    }

    public function getCardColor(): ?string
    {
        return $this->cardColor;
    }

    public function setCardColor(?string $cardColor): static
    {
        $this->cardColor = self::normalizeHex($cardColor);

        return $this;
    }

    public function getFontScale(): ?int
    {
        return $this->fontScale;
    }

    public function setFontScale(?int $fontScale): static
    {
        $this->fontScale = $fontScale;

        return $this;
    }

    public function getHeroTitleSize(): ?int
    {
        return $this->heroTitleSize;
    }

    public function setHeroTitleSize(?int $heroTitleSize): static
    {
        $this->heroTitleSize = $heroTitleSize;

        return $this;
    }

    public function getPageTitleSize(): ?int
    {
        return $this->pageTitleSize;
    }

    public function setPageTitleSize(?int $pageTitleSize): static
    {
        $this->pageTitleSize = $pageTitleSize;

        return $this;
    }

    public function getSectionTitleSize(): ?int
    {
        return $this->sectionTitleSize;
    }

    public function setSectionTitleSize(?int $sectionTitleSize): static
    {
        $this->sectionTitleSize = $sectionTitleSize;

        return $this;
    }

    public function getHeroText(): ?string
    {
        return $this->heroText;
    }

    public function setHeroText(?string $heroText): static
    {
        $this->heroText = $heroText;

        return $this;
    }

    public function getHeroImage(): ?string
    {
        return $this->heroImage;
    }

    public function setHeroImage(?string $heroImage): static
    {
        $this->heroImage = $heroImage;

        return $this;
    }

    public function getConsultationTitle(): ?string
    {
        return $this->consultationTitle;
    }

    public function setConsultationTitle(?string $consultationTitle): static
    {
        $this->consultationTitle = $consultationTitle;

        return $this;
    }

    public function getConsultationText(): ?string
    {
        return $this->consultationText;
    }

    public function setConsultationText(?string $consultationText): static
    {
        $this->consultationText = $consultationText;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getOpeningHours(): ?string
    {
        return $this->openingHours;
    }

    public function setOpeningHours(?string $openingHours): static
    {
        $this->openingHours = $openingHours;

        return $this;
    }

    public function getFacebookUrl(): ?string
    {
        return $this->facebookUrl;
    }

    public function setFacebookUrl(?string $facebookUrl): static
    {
        $this->facebookUrl = $facebookUrl;

        return $this;
    }

    public function getXUrl(): ?string
    {
        return $this->xUrl;
    }

    public function setXUrl(?string $xUrl): static
    {
        $this->xUrl = $xUrl;

        return $this;
    }

    public function getYoutubeUrl(): ?string
    {
        return $this->youtubeUrl;
    }

    public function setYoutubeUrl(?string $youtubeUrl): static
    {
        $this->youtubeUrl = $youtubeUrl;

        return $this;
    }

    public function getMinisterName(): ?string
    {
        return $this->ministerName;
    }

    public function setMinisterName(?string $ministerName): static
    {
        $this->ministerName = $ministerName;

        return $this;
    }

    public function getMinisterFunction(): ?string
    {
        return $this->ministerFunction;
    }

    public function setMinisterFunction(?string $ministerFunction): static
    {
        $this->ministerFunction = $ministerFunction;

        return $this;
    }

    public function getMinisterAppointment(): ?string
    {
        return $this->ministerAppointment;
    }

    public function setMinisterAppointment(?string $ministerAppointment): static
    {
        $this->ministerAppointment = $ministerAppointment;

        return $this;
    }

    public function getMinisterPhoto(): ?string
    {
        return $this->ministerPhoto;
    }

    public function setMinisterPhoto(?string $ministerPhoto): static
    {
        $this->ministerPhoto = $ministerPhoto;

        return $this;
    }

    /**
     * @return array<string, array{url: string, label: string, icon: string}> configured networks of the minister
     */
    public function getMinisterSocialLinks(): array
    {
        $networks = [
            'facebook' => [$this->ministerFacebookUrl, 'Facebook', 'brand-facebook'],
            'x' => [$this->ministerXUrl, 'X (Twitter)', 'brand-x'],
            'instagram' => [$this->ministerInstagramUrl, 'Instagram', 'brand-instagram'],
            'linkedin' => [$this->ministerLinkedinUrl, 'LinkedIn', 'brand-linkedin'],
            'youtube' => [$this->ministerYoutubeUrl, 'YouTube', 'brand-youtube'],
        ];

        $links = [];
        foreach ($networks as $key => [$url, $label, $icon]) {
            if ($url) {
                $links[$key] = ['url' => $url, 'label' => $label, 'icon' => $icon];
            }
        }

        return $links;
    }

    public function getMinisterFacebookUrl(): ?string
    {
        return $this->ministerFacebookUrl;
    }

    public function setMinisterFacebookUrl(?string $ministerFacebookUrl): static
    {
        $this->ministerFacebookUrl = $ministerFacebookUrl;

        return $this;
    }

    public function getMinisterXUrl(): ?string
    {
        return $this->ministerXUrl;
    }

    public function setMinisterXUrl(?string $ministerXUrl): static
    {
        $this->ministerXUrl = $ministerXUrl;

        return $this;
    }

    public function getMinisterInstagramUrl(): ?string
    {
        return $this->ministerInstagramUrl;
    }

    public function setMinisterInstagramUrl(?string $ministerInstagramUrl): static
    {
        $this->ministerInstagramUrl = $ministerInstagramUrl;

        return $this;
    }

    public function getMinisterLinkedinUrl(): ?string
    {
        return $this->ministerLinkedinUrl;
    }

    public function setMinisterLinkedinUrl(?string $ministerLinkedinUrl): static
    {
        $this->ministerLinkedinUrl = $ministerLinkedinUrl;

        return $this;
    }

    public function getMinisterYoutubeUrl(): ?string
    {
        return $this->ministerYoutubeUrl;
    }

    public function setMinisterYoutubeUrl(?string $ministerYoutubeUrl): static
    {
        $this->ministerYoutubeUrl = $ministerYoutubeUrl;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function __toString(): string
    {
        return 'Paramètres du site';
    }
}
