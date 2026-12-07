<?php

namespace App\Admin\Definition;

use Doctrine\ORM\QueryBuilder;

/**
 * Declarative description of one admin section: the entity, its list, its form and its rules.
 */
final class ResourceDefinition
{
    public string $icon = 'file-text';
    public string $group = 'Contenu';
    public ?string $title = null;
    public ?string $help = null;
    public string $role = 'ROLE_EDITOR';
    public int $perPage = 20;

    /** @var array<string, 'ASC'|'DESC'> */
    public array $sort = ['id' => 'DESC'];
    /** @var list<string> */
    public array $searchFields = [];

    /** @var list<Field> */
    public array $fields = [];
    /** @var list<string> names of the fields shown in the list, in order */
    public array $columns = [];
    /** Show the steps one at a time with Next / Review buttons (otherwise they are plain tabs). */
    public bool $wizard = false;

    /** @var array<string, array<string, mixed>|\Closure(QueryBuilder): void|null> list "views" shown as pills */
    public array $views = [];
    /** Fixed criteria applied to every list query (property => value). */
    public array $scope = [];

    public bool $canCreate = true;
    public bool $canEdit = true;
    public bool $canDelete = true;
    public bool $hasDetail = false;
    public bool $exportable = false;
    public bool $showInMenu = true;

    /** @var \Closure(object): ?string|null public URL of a record */
    public ?\Closure $publicUrl = null;
    /** @var \Closure(): object|null creates a new record */
    public ?\Closure $factory = null;
    /** @var \Closure(): object|null single record resources (settings) */
    public ?\Closure $singleton = null;
    /** @var \Closure(): int|null number shown as a badge in the menu */
    public ?\Closure $badge = null;
    /** @var \Closure(object): string|null label of a record (delete confirmation, titles) */
    public ?\Closure $recordLabel = null;
    /** @var \Closure(object, array<string, mixed>): ?array{string, string}|null after an edit: gets the former values, may return a flash */
    public ?\Closure $afterSave = null;
    /** @var \Closure(object): ?string|null reason why the record cannot be deleted */
    public ?\Closure $deleteGuard = null;
    /** @var \Closure(object): ?array{string, string}|null field and reason why the changes cannot be saved */
    public ?\Closure $saveGuard = null;
    /** Extra buttons on the detail page: label => closure(record): url. */
    /** @var array<string, \Closure(object): string> */
    public array $detailLinks = [];

    private function __construct(
        public readonly string $key,
        public readonly string $entityClass,
        public readonly string $singular,
        public readonly string $plural,
    ) {
    }

    /** @param class-string $entityClass */
    public static function create(string $key, string $entityClass, string $singular, string $plural): self
    {
        return new self($key, $entityClass, $singular, $plural);
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function group(string $group): self
    {
        $this->group = $group;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function role(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    /** @param array<string, 'ASC'|'DESC'> $sort */
    public function sort(array $sort): self
    {
        $this->sort = $sort;

        return $this;
    }

    /** @param list<string> $fields */
    public function search(array $fields): self
    {
        $this->searchFields = $fields;

        return $this;
    }

    public function fields(Field ...$fields): self
    {
        $this->fields = array_values($fields);

        return $this;
    }

    public function wizard(): self
    {
        $this->wizard = true;

        return $this;
    }

    /** @param array<string, array<string, mixed>|\Closure|null> $views */
    public function views(array $views): self
    {
        $this->views = $views;

        return $this;
    }

    /** @param array<string, mixed> $scope */
    public function scope(array $scope): self
    {
        $this->scope = $scope;

        return $this;
    }

    public function readOnly(): self
    {
        $this->canCreate = false;
        $this->canEdit = false;

        return $this;
    }

    public function noCreate(): self
    {
        $this->canCreate = false;

        return $this;
    }

    public function noEdit(): self
    {
        $this->canEdit = false;

        return $this;
    }

    public function noDelete(): self
    {
        $this->canDelete = false;

        return $this;
    }

    public function detail(): self
    {
        $this->hasDetail = true;

        return $this;
    }

    public function exportable(): self
    {
        $this->exportable = true;

        return $this;
    }

    public function hiddenFromMenu(): self
    {
        $this->showInMenu = false;

        return $this;
    }

    public function publicUrl(\Closure $url): self
    {
        $this->publicUrl = $url;

        return $this;
    }

    public function factory(\Closure $factory): self
    {
        $this->factory = $factory;

        return $this;
    }

    public function singleton(\Closure $loader): self
    {
        $this->singleton = $loader;
        $this->canCreate = false;
        $this->canDelete = false;

        return $this;
    }

    public function badge(\Closure $count): self
    {
        $this->badge = $count;

        return $this;
    }

    public function recordLabel(\Closure $label): self
    {
        $this->recordLabel = $label;

        return $this;
    }

    public function afterSave(\Closure $hook): self
    {
        $this->afterSave = $hook;

        return $this;
    }

    public function guardDelete(\Closure $guard): self
    {
        $this->deleteGuard = $guard;

        return $this;
    }

    public function guardSave(\Closure $guard): self
    {
        $this->saveGuard = $guard;

        return $this;
    }

    public function detailLink(string $label, \Closure $url): self
    {
        $this->detailLinks[$label] = $url;

        return $this;
    }

    public function field(string $name): ?Field
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    public function columns(string ...$names): self
    {
        $this->columns = array_values($names);

        return $this;
    }

    /** @return list<Field> */
    public function listFields(): array
    {
        if ($this->columns) {
            return array_values(array_filter(array_map($this->field(...), $this->columns)));
        }

        return array_values(array_filter($this->fields, static fn (Field $f) => $f->inList));
    }

    /** The list column that carries the link to the record (first one that is not an image, switch or size). */
    public function primaryField(): ?Field
    {
        foreach ($this->listFields() as $field) {
            if (!\in_array($field->type, ['image', 'boolean', 'bytes'], true)) {
                return $field;
            }
        }

        return null;
    }

    /** @return list<Field> fields shown on the detail page (everything but passwords and collections) */
    public function detailFields(): array
    {
        return array_values(array_filter(
            $this->fields,
            static fn (Field $f) => !\in_array($f->type, ['password', 'collection'], true),
        ));
    }

    /** @return list<Field> */
    public function formFields(string $page): array
    {
        return array_values(array_filter(
            $this->fields,
            static fn (Field $f) => $f->isFormField() && (null === $f->only || $f->only === $page),
        ));
    }

    /** @return list<string> ordered step names (empty when the form has a single step) */
    public function steps(string $page): array
    {
        $steps = [];
        foreach ($this->formFields($page) as $field) {
            if (null !== $field->step && !\in_array($field->step, $steps, true)) {
                $steps[] = $field->step;
            }
        }

        return $steps;
    }

    public function titleOrPlural(): string
    {
        return $this->title ?? $this->plural;
    }
}
