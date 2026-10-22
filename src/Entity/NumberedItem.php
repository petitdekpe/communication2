<?php

namespace App\Entity;

use App\Repository\NumberedItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Card of a numbered list: the ministry priorities, "Nos actions", "Domaines d'intervention".
 */
#[ORM\Entity(repositoryClass: NumberedItemRepository::class)]
#[ORM\Index(columns: ['list_key', 'position'])]
class NumberedItem
{
    public const LIST_PRIORITIES = 'priorites';
    public const LIST_ACTIONS = 'actions';
    public const LIST_DOMAINS = 'domaines';

    public const LISTS = [
        'Priorités (Le ministère → Présentation)' => self::LIST_PRIORITIES,
        'Nos actions' => self::LIST_ACTIONS,
        "Domaines d'intervention" => self::LIST_DOMAINS,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::LISTS)]
    private ?string $listKey = self::LIST_PRIORITIES;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    private ?string $title = null;

    /** Rich text (HTML from the admin editor). */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\Column]
    private ?int $position = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getListKey(): ?string
    {
        return $this->listKey;
    }

    public function setListKey(?string $listKey): static
    {
        $this->listKey = $listKey;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->title;
    }
}
