<?php

namespace App\Twig;

use App\Entity\SiteSettings;
use App\Service\Assistant;
use App\Service\Navigation;
use App\Service\SiteSettingsProvider;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        private readonly SiteSettingsProvider $settingsProvider,
        private readonly Packages $packages,
        private readonly Navigation $navigation,
        private readonly Assistant $assistant,
        #[Autowire(service: 'html_sanitizer.sanitizer.inline')]
        private readonly HtmlSanitizerInterface $inlineSanitizer,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('site', $this->site(...)),
            new TwigFunction('icon', $this->icon(...), ['is_safe' => ['html']]),
            new TwigFunction('upload', $this->upload(...)),
            new TwigFunction('theme_css', $this->themeCss(...), ['is_safe' => ['html']]),
            new TwigFunction('main_menu', $this->navigation->mainMenu(...)),
            new TwigFunction('ministry_menu', $this->navigation->ministrySection(...)),
            new TwigFunction('assistant_enabled', $this->assistant->isEnabled(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('file_size', $this->fileSize(...)),
            new TwigFilter('ago', $this->ago(...)),
            new TwigFilter('inline_html', $this->inlineHtml(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Rich text from the admin editor flattened into safe inline content (paragraphs become
     * line breaks; only bold, italic, underline and strike remain) so it fits inside a heading.
     */
    public function inlineHtml(?string $html): string
    {
        $blocks = 'div|p|h[1-6]|li|blockquote|pre|ul|ol|figure|figcaption';
        $html = preg_replace('#</(?:'.$blocks.')>#i', '<br>', (string) $html);
        $html = preg_replace('#<(?:'.$blocks.')(?:\s[^>]*)?>#i', '', $html);
        $html = $this->inlineSanitizer->sanitize($html);
        $html = preg_replace('#(?:<br\s*/?>\s*){3,}#i', '<br><br>', $html);

        return preg_replace('#^(?:\s*<br\s*/?>)+|(?:<br\s*/?>\s*)+$#i', '', trim($html));
    }

    /**
     * "Il y a 2 heures", "Hier", then the full date, as in the "Communiqués récents" widget.
     */
    public function ago(\DateTimeInterface $date): string
    {
        $seconds = time() - $date->getTimestamp();

        if ($seconds < 3600) {
            return 'Il y a '.max(1, intdiv($seconds, 60)).' min';
        }
        if ($date >= new \DateTimeImmutable('today')) {
            $hours = intdiv($seconds, 3600);

            return 'Il y a '.$hours.' heure'.($hours > 1 ? 's' : '');
        }
        if ($date >= new \DateTimeImmutable('yesterday')) {
            return 'Hier';
        }

        $formatter = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::LONG, \IntlDateFormatter::NONE);

        return ucwords((string) $formatter->format($date));
    }

    public function site(): SiteSettings
    {
        return $this->settingsProvider->get();
    }

    public function icon(string $name, int $size = 20, string $class = '', float $strokeWidth = 2): string
    {
        $paths = Icons::PATHS[$name] ?? Icons::PATHS['landmark'];

        return \sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="%2$s" stroke-linecap="round" stroke-linejoin="round" class="%3$s" aria-hidden="true">%4$s</svg>',
            $size,
            $strokeWidth,
            htmlspecialchars($class, \ENT_QUOTES),
            $paths,
        );
    }

    /**
     * Public URL of an uploaded file, or of a fallback asset when the file is missing.
     */
    public function upload(?string $filename, string $folder, ?string $fallback = null): ?string
    {
        if (!$filename) {
            return $fallback ? $this->packages->getUrl($fallback) : null;
        }
        if (preg_match('#^https?://#', $filename)) {
            return $filename;
        }

        return $this->packages->getUrl('uploads/'.$folder.'/'.$filename);
    }

    /**
     * CSS custom properties overriding the Tailwind theme with the colors and sizes chosen in the admin.
     */
    public function themeCss(): string
    {
        $css = '';
        foreach ($this->site()->getThemeVariables() as $name => $value) {
            // Only hex colors, unitless numbers and pixel sizes can reach the page.
            if (preg_match('/^(#[0-9a-fA-F]{6}|\d+(\.\d+)?(px)?)$/', $value)) {
                $css .= $name.':'.$value.';';
            }
        }

        return ':root{'.$css.'}';
    }

    public function fileSize(?int $bytes): string
    {
        if (!$bytes) {
            return '';
        }
        if ($bytes < 1024 * 1024) {
            return max(1, (int) round($bytes / 1024)).' Ko';
        }

        return number_format($bytes / 1024 / 1024, 1, ',', ' ').' Mo';
    }
}
