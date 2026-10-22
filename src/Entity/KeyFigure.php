<?php

namespace App\Entity;

use App\Repository\KeyFigureRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Chiffre clé du secteur.
 */
#[ORM\Entity(repositoryClass: KeyFigureRepository::class)]
class KeyFigure
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    private ?string $value = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $label = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $updatedLabel = null;

    #[ORM\Column]
    private ?int $position = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function getUpdatedLabel(): ?string
    {
        return $this->updatedLabel;
    }

    public function setUpdatedLabel(?string $updatedLabel): static
    {
        $this->updatedLabel = $updatedLabel;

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
        return (string) $this->label;
    }
}
