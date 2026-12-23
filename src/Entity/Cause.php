<?php

namespace App\Entity;

use App\Repository\CauseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CauseRepository::class)]
class Cause
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titreProjet = null;

    #[ORM\Column]
    private ?float $objectifFinancier = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitreProjet(): ?string
    {
        return $this->titreProjet;
    }

    public function setTitreProjet(string $titreProjet): static
    {
        $this->titreProjet = $titreProjet;

        return $this;
    }

    public function getObjectifFinancier(): ?float
    {
        return $this->objectifFinancier;
    }

    public function setObjectifFinancier(float $objectifFinancier): static
    {
        $this->objectifFinancier = $objectifFinancier;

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
}
