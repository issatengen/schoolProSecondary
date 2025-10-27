<?php

namespace App\Entity;

use App\Repository\SpecialityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SpecialityRepository::class)]
class Speciality
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private ?string $specialityCode = null;

    #[ORM\Column(length: 30)]
    private ?string $specialityLabel = null;

    /**
     * @var Collection<int, Classe>
     */
    #[ORM\ManyToMany(targetEntity: Classe::class, inversedBy: 'specialities')]
    private Collection $class;

    /**
     * @var Collection<int, Student>
     */
    #[ORM\OneToMany(targetEntity: Student::class, mappedBy: 'speciality')]
    private Collection $students;

    public function __construct()
    {
        $this->class = new ArrayCollection();
        $this->students = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSpecialityCode(): ?string
    {
        return $this->specialityCode;
    }

    public function setSpecialityCode(string $specialityCode): static
    {
        $this->specialityCode = $specialityCode;

        return $this;
    }

    public function getSpecialityLabel(): ?string
    {
        return $this->specialityLabel;
    }

    public function setSpecialityLabel(string $specialityLabel): static
    {
        $this->specialityLabel = $specialityLabel;

        return $this;
    }

    /**
     * @return Collection<int, Classe>
     */
    public function getClass(): Collection
    {
        return $this->class;
    }

    public function addClass(Classe $class): static
    {
        if (!$this->class->contains($class)) {
            $this->class->add($class);
        }

        return $this;
    }

    public function removeClass(classe $class): static
    {
        $this->class->removeElement($class);

        return $this;
    }

    /**
     * @return Collection<int, Student>
     */
    public function getStudents(): Collection
    {
        return $this->students;
    }

    public function addStudent(Student $student): static
    {
        if (!$this->students->contains($student)) {
            $this->students->add($student);
            $student->setSpeciality($this);
        }

        return $this;
    }

    public function removeStudent(Student $student): static
    {
        if ($this->students->removeElement($student)) {
            // set the owning side to null (unless already changed)
            if ($student->getSpeciality() === $this) {
                $student->setSpeciality(null);
            }
        }

        return $this;
    }
}
