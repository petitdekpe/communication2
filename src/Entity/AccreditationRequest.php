<?php

namespace App\Entity;

use App\Repository\AccreditationRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Demande d'accréditation d'un journaliste.
 */
#[ORM\Entity(repositoryClass: AccreditationRequestRepository::class)]
#[ORM\HasLifecycleCallbacks]
class AccreditationRequest
{
    public const STATUSES = ['En attente' => 'pending', 'Acceptée' => 'approved', 'Refusée' => 'rejected'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private ?string $fullName = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    private ?string $mediaOutlet = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $jobTitle = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private ?string $email = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank]
    private ?string $phone = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $pressCardNumber = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $eventName = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(length: 20)]
    private ?string $status = 'pending';

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\PrePersist]
    public function prepare(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function setFullName(?string $fullName): static
    {
        $this->fullName = $fullName;

        return $this;
    }

    public function getMediaOutlet(): ?string
    {
        return $this->mediaOutlet;
    }

    public function setMediaOutlet(?string $mediaOutlet): static
    {
        $this->mediaOutlet = $mediaOutlet;

        return $this;
    }

    public function getJobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function setJobTitle(?string $jobTitle): static
    {
        $this->jobTitle = $jobTitle;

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

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getPressCardNumber(): ?string
    {
        return $this->pressCardNumber;
    }

    public function setPressCardNumber(?string $pressCardNumber): static
    {
        $this->pressCardNumber = $pressCardNumber;

        return $this;
    }

    public function getEventName(): ?string
    {
        return $this->eventName;
    }

    public function setEventName(?string $eventName): static
    {
        $this->eventName = $eventName;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return (string) $this->fullName;
    }
}
