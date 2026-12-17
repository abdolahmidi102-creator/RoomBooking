<?php

namespace App\Entity;

use App\Repository\RoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: RoomRepository::class)]
class Room
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank, Assert\Length(max: 80)]
    private string $type = '';

    #[ORM\Column]
    #[Assert\Positive]
    private int $capacity = 1;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $description = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 1000)]
    private ?string $equipment = null;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'room', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct() { $this->reservations = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = trim($name); return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = trim($type); return $this; }
    public function getCapacity(): int { return $this->capacity; }
    public function setCapacity(int $capacity): static { $this->capacity = $capacity; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = trim((string) $description) ?: null; return $this; }
    public function getEquipment(): ?string { return $this->equipment; }
    public function setEquipment(?string $equipment): static { $this->equipment = trim((string) $equipment) ?: null; return $this; }

    #[Assert\Callback]
    public function validateConferenceCapacity(ExecutionContextInterface $context): void
    {
        if (strtolower($this->type) === 'conference room' && ($this->capacity < 4 || $this->capacity > 200)) {
            $context->buildViolation('Conference room capacity must be between 4 and 200 people.')
                ->atPath('capacity')->addViolation();
        }
    }
    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection { return $this->reservations; }
}
