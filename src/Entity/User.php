<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user', uniqueConstraints: [new ORM\UniqueConstraint(name: 'UNIQ_USER_EMAIL', columns: ['email'])])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank, Assert\Length(max: 80)]
    private string $firstName = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank, Assert\Length(max: 80)]
    private string $lastName = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private array $roles = [];

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Reservation::class)]
    private Collection $reservations;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'processedBy', targetEntity: Reservation::class)]
    private Collection $processedReservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->processedReservations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getFirstName(): string { return $this->firstName; }
    public function setFirstName(string $firstName): static { $this->firstName = trim($firstName); return $this; }
    public function getLastName(): string { return $this->lastName; }
    public function setLastName(string $lastName): static { $this->lastName = trim($lastName); return $this; }
    public function getFullName(): string { return trim($this->firstName.' '.$this->lastName); }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): static { $this->email = strtolower(trim($email)); return $this; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }
    public function getRoles(): array { return array_values(array_unique([...$this->roles, 'ROLE_USER'])); }
    public function setRoles(array $roles): static { $this->roles = array_values(array_unique($roles)); return $this; }
    public function eraseCredentials(): void {}

    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection { return $this->reservations; }
}
