<?php

namespace App\Admin\Definition;

/**
 * Describes one property of an entity in the admin: how it is listed, edited and checked.
 */
final class Field
{
    public ?string $help = null;
    public bool $required = false;
    /** @var array<string, string|int> label => value */
    public array $choices = [];
    /** @var array<string, string> value => css modifier (success, danger, warning, info) */
    public array $badges = [];

    /** Shown as a column of the list. */
    public bool $inList = false;
    /** Switch that can be flipped directly from the list (boolean fields). */
    public bool $toggle = false;
    /** Offered as a drop-down filter above the list (choice fields). */
    public bool $filter = false;

    /** Name of the step (tab) holding the field in the form. */
    public ?string $step = null;
    /** Heading drawn above the field. */
    public ?string $section = null;
    /** Width in a 12-column grid. */
    public int $span = 12;
    /** @var array<string, scalar> */
    public array $attr = [];

    /** Show the field only on the "new" or "edit" form. */
    public ?string $only = null;
    /** Read-only once the record exists (the value stays visible). */
    public bool $lockedOnEdit = false;
    /** Hidden from the form (list and detail pages only). */
    public bool $listOnly = false;
    /** Shown on the detail page only, not in the list nor the form. */
    public bool $detailOnly = false;

    // Uploads
    public ?string $folder = null;
    /** @var list<string> */
    public array $mimeTypes = [];
    public string $maxSize = '8M';
    /** Property receiving the size in bytes of the uploaded file. */
    public ?string $sizeProperty = null;

    // Relations
    public ?string $relationClass = null;
    public string $relationLabel = 'title';

    // Collections of embedded entities
    public ?string $entryClass = null;
    public ?string $entryType = null;
    public bool $isLockedPassword = false;

    /** Target field whose value seeds the slug. */
    public ?string $slugFrom = null;

    /** Choice fields: several values, shown as checkboxes. */
    public bool $multiple = false;

    private function __construct(
        public readonly string $name,
        public readonly string $type,
        public string $label,
    ) {
    }

    public static function text(string $name, string $label): self
    {
        return new self($name, 'text', $label);
    }

    public static function textarea(string $name, string $label): self
    {
        return new self($name, 'textarea', $label);
    }

    public static function richtext(string $name, string $label): self
    {
        return new self($name, 'richtext', $label);
    }

    public static function integer(string $name, string $label): self
    {
        return new self($name, 'integer', $label);
    }

    public static function boolean(string $name, string $label): self
    {
        return new self($name, 'boolean', $label);
    }

    public static function date(string $name, string $label): self
    {
        return new self($name, 'date', $label);
    }

    public static function datetime(string $name, string $label): self
    {
        return new self($name, 'datetime', $label);
    }

    /** @param array<string, string|int>|list<string> $choices */
    public static function choice(string $name, string $label, array $choices): self
    {
        $field = new self($name, 'choice', $label);
        $field->choices = array_is_list($choices) ? array_combine($choices, $choices) : $choices;

        return $field;
    }

    public static function email(string $name, string $label): self
    {
        return new self($name, 'email', $label);
    }

    public static function tel(string $name, string $label): self
    {
        return new self($name, 'tel', $label);
    }

    public static function url(string $name, string $label): self
    {
        return new self($name, 'url', $label);
    }

    public static function slug(string $name, string $label, string $from = 'title'): self
    {
        $field = new self($name, 'slug', $label);
        $field->slugFrom = $from;

        return $field;
    }

    /** File size in bytes, displayed as Ko / Mo (list and detail pages only). */
    public static function bytes(string $name, string $label): self
    {
        return (new self($name, 'bytes', $label))->listOnly();
    }

    public static function image(string $name, string $label, string $folder): self
    {
        $field = new self($name, 'image', $label);
        $field->folder = $folder;
        $field->mimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $field->help = 'JPG, PNG ou WebP, 8 Mo maximum.';

        return $field;
    }

    /** @param list<string> $mimeTypes */
    public static function file(string $name, string $label, string $folder, array $mimeTypes, string $maxSize): self
    {
        $field = new self($name, 'file', $label);
        $field->folder = $folder;
        $field->mimeTypes = $mimeTypes;
        $field->maxSize = $maxSize;

        return $field;
    }

    /** @param list<string> $names */
    public static function icon(string $name, string $label, array $names): self
    {
        $field = new self($name, 'icon', $label);
        $field->choices = array_combine($names, $names);
        $field->help = 'Pictogramme affiché dans la pastille ronde.';

        return $field;
    }

    public static function hex(string $name, string $label, string $default): self
    {
        $field = new self($name, 'hex', $label);
        $field->attr = [
            'class' => 'adm-hex',
            'placeholder' => $default,
            'maxlength' => 7,
            'pattern' => '#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})',
            'title' => 'Code hexadécimal, par exemple '.$default,
            'spellcheck' => 'false',
            'autocomplete' => 'off',
            'data-default' => $default,
        ];

        return $field;
    }

    public static function size(string $name, string $label, string $unit, int $min, int $max, int $step): self
    {
        $field = new self($name, 'integer', $label);
        $field->attr = ['min' => $min, 'max' => $max, 'step' => $step, 'data-unit' => $unit];

        return $field;
    }

    /** @param class-string $class */
    public static function relation(string $name, string $label, string $class, string $labelProperty = 'title'): self
    {
        $field = new self($name, 'relation', $label);
        $field->relationClass = $class;
        $field->relationLabel = $labelProperty;

        return $field;
    }

    /**
     * @param class-string $entryClass
     * @param class-string $entryType
     */
    public static function collection(string $name, string $label, string $entryClass, string $entryType): self
    {
        $field = new self($name, 'collection', $label);
        $field->entryClass = $entryClass;
        $field->entryType = $entryType;

        return $field;
    }

    /** Repeated password input hashed on submit (never read back). */
    public static function password(string $name, string $label): self
    {
        $field = new self($name, 'password', $label);
        $field->isLockedPassword = true;

        return $field;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    /** @param array<string, string> $badges value => success|danger|warning|info */
    public function badges(array $badges): self
    {
        $this->badges = $badges;

        return $this;
    }

    public function multiple(): self
    {
        $this->multiple = true;

        return $this;
    }

    public function list(): self
    {
        $this->inList = true;

        return $this;
    }

    public function toggle(): self
    {
        $this->toggle = true;

        return $this;
    }

    public function filter(): self
    {
        $this->filter = true;

        return $this;
    }

    public function step(string $step): self
    {
        $this->step = $step;

        return $this;
    }

    public function section(string $section): self
    {
        $this->section = $section;

        return $this;
    }

    public function span(int $span): self
    {
        $this->span = $span;

        return $this;
    }

    /** @param array<string, scalar> $attr */
    public function attr(array $attr): self
    {
        $this->attr = [...$this->attr, ...$attr];

        return $this;
    }

    public function onlyOn(string $page): self
    {
        $this->only = $page;

        return $this;
    }

    public function lockedOnEdit(): self
    {
        $this->lockedOnEdit = true;

        return $this;
    }

    public function listOnly(): self
    {
        $this->listOnly = true;
        $this->inList = true;

        return $this;
    }

    public function detailOnly(): self
    {
        $this->detailOnly = true;

        return $this;
    }

    public function sizeProperty(string $property): self
    {
        $this->sizeProperty = $property;

        return $this;
    }

    public function isFormField(): bool
    {
        return !$this->listOnly && !$this->detailOnly;
    }
}
