<?php

namespace App\Entity;

use App\Repository\SchoolYearRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SchoolYearRepository::class)]
class SchoolYear
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private ?string $schoolYearLabel = null;

    /**
     * @var Collection<int, Sequence>
     */
    #[ORM\OneToMany(targetEntity: Sequence::class, mappedBy: 'schoolYear')]
    private Collection $sequences;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $curentYear = null;

    public function __construct()
    {
        $this->sequences = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSchoolYearLabel(): ?string
    {
        return $this->schoolYearLabel;
    }

    public function setSchoolYearLabel(string $schoolYearLabel): static
    {
        $this->schoolYearLabel = $schoolYearLabel;

        return $this;
    }

    /**
     * @return Collection<int, Sequence>
     */
    public function getSequences(): Collection
    {
        return $this->sequences;
    }

    public function addSequence(Sequence $sequence): static
    {
        if (!$this->sequences->contains($sequence)) {
            $this->sequences->add($sequence);
            $sequence->setSchoolYear($this);
        }

        return $this;
    }

    public function removeSequence(Sequence $sequence): static
    {
        if ($this->sequences->removeElement($sequence)) {
            // set the owning side to null (unless already changed)
            if ($sequence->getSchoolYear() === $this) {
                $sequence->setSchoolYear(null);
            }
        }

        return $this;
    }

    public function getCurentYear(): ?\DateTime
    {
        return $this->curentYear;
    }

    public function setCurentYear(?\DateTime $curentYear): static
    {
        $this->curentYear = $curentYear;

        return $this;
    }
}
