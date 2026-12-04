<?php

namespace App\Admin;

use App\Admin\Definition\Field;
use App\Admin\Definition\ResourceDefinition;
use App\Twig\Icons;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig helpers of the administration: menu, list cells, icons.
 */
final class AdminExtension extends AbstractExtension
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly UrlGeneratorInterface $urls,
        private readonly RequestStack $requests,
        private readonly AuthorizationCheckerInterface $security,
        private readonly PropertyAccessorInterface $accessor,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('adm_icon', $this->icon(...), ['is_safe' => ['html']]),
            new TwigFunction('adm_menu', $this->menu(...)),
            new TwigFunction('adm_cell', $this->cell(...), ['is_safe' => ['html']]),
            new TwigFunction('adm_value', $this->value(...)),
            new TwigFunction('adm_label', $this->label(...)),
            new TwigFunction('adm_call', static fn (\Closure $callback, mixed ...$arguments): mixed => $callback(...$arguments)),
        ];
    }

    public function getFilters(): array
    {
        return [new TwigFilter('adm_initials', $this->initials(...))];
    }

    public function icon(string $name, int $size = 18, string $class = ''): string
    {
        $paths = AdminIcons::PATHS[$name] ?? Icons::PATHS[$name] ?? Icons::PATHS['file-text'];

        return \sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="adm-icon %2$s" aria-hidden="true">%3$s</svg>',
            $size,
            htmlspecialchars($class, \ENT_QUOTES),
            $paths,
        );
    }

    /**
     * Menu groups the current user can see, with the active item flagged.
     *
     * @return list<array{name: string, open: bool, items: list<array{label: string, icon: string, url: string, active: bool, badge: ?int}>}>
     */
    public function menu(): array
    {
        $current = $this->requests->getCurrentRequest()?->attributes->get('resource');
        $groups = [];

        foreach (ResourceRegistry::GROUPS as $name) {
            $items = [];
            foreach ($this->registry->all() as $definition) {
                if ($definition->group !== $name || !$definition->showInMenu || !$this->security->isGranted($definition->role)) {
                    continue;
                }
                $badge = $definition->badge ? ($definition->badge)() : null;
                $items[] = [
                    'label' => $definition->plural,
                    'icon' => $definition->icon,
                    'url' => $this->urls->generate('admin_resource_index', ['resource' => $definition->key]),
                    'active' => $current === $definition->key,
                    'badge' => $badge ?: null,
                ];
            }
            if ($items) {
                $groups[] = [
                    'name' => $name,
                    'open' => true,
                    'items' => $items,
                ];
            }
        }

        return $groups;
    }

    public function value(object $record, string $name): mixed
    {
        try {
            return $this->accessor->getValue($record, $name);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Human label of a record, for titles and delete confirmations. */
    public function label(object $record): string
    {
        foreach (['title', 'name', 'fullName', 'email', 'value'] as $property) {
            $value = $this->value($record, $property);
            if (\is_string($value) && '' !== trim($value)) {
                return trim(strip_tags($value));
            }
        }

        return '#'.($this->value($record, 'id') ?? '');
    }

    /** HTML of a list or detail cell (switches and links are drawn by the templates). */
    public function cell(object $record, Field $field, bool $full = false): Markup
    {
        $value = $this->value($record, $field->name);
        $escape = static fn (mixed $v): string => htmlspecialchars((string) $v, \ENT_QUOTES);

        if (null === $value || '' === $value || [] === $value) {
            return new Markup('<span class="adm-muted">—</span>', 'UTF-8');
        }

        $html = match ($field->type) {
            'date' => $escape($value->format('d/m/Y')),
            'datetime' => $escape($value->format('d/m/Y H:i')),
            'bytes' => $escape($this->bytes((int) $value)),
            'boolean' => $value
                ? '<span class="adm-badge is-success">Oui</span>'
                : '<span class="adm-badge">Non</span>',
            'choice', 'icon' => $this->choice($field, $value),
            'textarea' => $full ? nl2br($escape($value)) : $escape($this->excerpt((string) $value, false)),
            'richtext' => $escape($this->excerpt((string) $value, $full)),
            'relation', 'collection' => $escape(\count($value).' élément'.(\count($value) > 1 ? 's' : '')),
            'email' => '<a href="mailto:'.$escape($value).'">'.$escape($value).'</a>',
            'url' => '<a href="'.$escape($value).'" target="_blank" rel="noopener">'.$escape($value).'</a>',
            default => $escape($full ? $value : $this->excerpt((string) $value, false, 80)),
        };

        return new Markup($html, 'UTF-8');
    }

    public function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = '';
        foreach (\array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials ?: '?';
    }

    private function choice(Field $field, mixed $value): string
    {
        $labels = array_flip($field->choices);
        $render = function (mixed $v) use ($field, $labels): string {
            $label = htmlspecialchars((string) ($labels[$v] ?? $v), \ENT_QUOTES);
            $modifier = $field->badges[$v] ?? null;

            return $modifier || $field->badges
                ? '<span class="adm-badge'.($modifier ? ' is-'.$modifier : '').'">'.$label.'</span>'
                : $label;
        };

        return implode(' ', array_map($render, \is_array($value) ? $value : [$value]));
    }

    private function excerpt(string $text, bool $full, int $length = 90): string
    {
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</div>', '</p>', '<br>', '<br/>'], ' ', $text)), \ENT_QUOTES)) ?? '');

        return $full || mb_strlen($text) <= $length ? $text : mb_substr($text, 0, $length - 1).'…';
    }

    private function bytes(int $bytes): string
    {
        if ($bytes < 1024 * 1024) {
            return max(1, (int) round($bytes / 1024)).' Ko';
        }

        return number_format($bytes / 1024 / 1024, 1, ',', ' ').' Mo';
    }
}
