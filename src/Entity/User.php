<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    // Removed array $roles property. Use ManyToMany $roll for roles.

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 70)]
    private ?string $userName = null;

    #[ORM\Column(length: 70)]
    private ?string $userLastName = null;

    #[ORM\Column]
    private ?int $phone = null;


    // #[ORM\ManyToOne(inversedBy: 'users')]
    // private ?Subject $subject = null;

    /**
     * @var Collection<int, Student>
     */
    #[ORM\OneToMany(targetEntity: Student::class, mappedBy: 'user')]
    private Collection $students;

    /**
     * @var Collection<int, Mark>
     */
    #[ORM\OneToMany(targetEntity: Mark::class, mappedBy: 'User', orphanRemoval: true)]
    private Collection $marks;

    /**
     * @var Collection<int, Subject>
     */
    #[ORM\ManyToMany(targetEntity: Subject::class, inversedBy: 'user')]
    private Collection $subjct;

    /**
     * @var Collection<int, Role>
     */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'user')]
    private Collection $roll;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $picture = null;

    #[ORM\Column(length: 10)]
    private ?string $status = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $address = null;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Language $language = null;

    /**
     * @var Collection<int, School>
     */
    #[ORM\ManyToMany(targetEntity: School::class, inversedBy: 'users')]
    private Collection $school;

    /**
     * @var Collection<int, StudentAttendance>
     */
    #[ORM\OneToMany(targetEntity: StudentAttendance::class, mappedBy: 'user')]
    private Collection $studentAttendances;

    public function __construct()
    {
        $this->students = new ArrayCollection();
        $this->marks = new ArrayCollection();
        $this->subjct = new ArrayCollection();
        $this->roll = new ArrayCollection();
        $this->school = new ArrayCollection();
        $this->studentAttendances = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string)$this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        // Map Role entities to their name for Symfony security
        $roles = $this->roll->map(function ($role) {
            return $role->getRoleCode();
        })->toArray();
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getUserName(): ?string
    {
        return $this->userName;
    }

    public function setUserName(string $userName): static
    {
        $this->userName = $userName;

        return $this;
    }

    public function getUserLastName(): ?string
    {
        return $this->userLastName;
    }

    public function setUserLastName(string $userLastName): static
    {
        $this->userLastName = $userLastName;

        return $this;
    }

    public function getPhone(): ?int
    {
        return $this->phone;
    }

    public function setPhone(int $phone): static
    {
        $this->phone = $phone;

        return $this;
    }


    // public function getSubject(): ?Subject
    // {
    //     return $this->subject;
    // }

    public function setSubject(?Subject $subject): static
    {
        $this->subject = $subject;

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
            $student->setUser($this);
        }

        return $this;
    }

    public function removeStudent(Student $student): static
    {
        if ($this->students->removeElement($student)) {
            // set the owning side to null (unless already changed)
            if ($student->getUser() === $this) {
                $student->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Mark>
     */
    public function getMarks(): Collection
    {
        return $this->marks;
    }

    public function addMark(Mark $mark): static
    {
        if (!$this->marks->contains($mark)) {
            $this->marks->add($mark);
            $mark->setUser($this);
        }

        return $this;
    }

    public function removeMark(Mark $mark): static
    {
        if ($this->marks->removeElement($mark)) {
            // set the owning side to null (unless already changed)
            if ($mark->getUser() === $this) {
                $mark->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Subject>
     */
    public function getSubjct(): Collection
    {
        return $this->subjct;
    }

    public function addSubjct(Subject $subjct): static
    {
        if (!$this->subjct->contains($subjct)) {
            $this->subjct->add($subjct);
        }

        return $this;
    }

    public function removeSubjct(Subject $subjct): static
    {
        $this->subjct->removeElement($subjct);

        return $this;
    }

    /**
     * @return Collection<int, Role>
     */
    public function getRoll(): Collection
    {
        return $this->roll;
    }

    public function addRoll(Role $roll): static
    {
        if (!$this->roll->contains($roll)) {
            $this->roll->add($roll);
        }

        return $this;
    }

    public function removeRoll(Role $roll): static
    {
        $this->roll->removeElement($roll);

        return $this;
    }

    public function getPicture(): ?string
    {
        return $this->picture;
    }

    public function setPicture(?string $picture): static
    {
        $this->picture = $picture;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getLanguage(): ?Language
    {
        return $this->language;
    }

    public function setLanguage(?Language $language): static
    {
        $this->language = $language;

        return $this;
    }

    /**
     * @return Collection<int, School>
     */
    public function getSchool(): Collection
    {
        return $this->school;
    }

    public function addSchool(School $school): static
    {
        if (!$this->school->contains($school)) {
            $this->school->add($school);
        }

        return $this;
    }

    public function removeSchool(School $school): static
    {
        $this->school->removeElement($school);

        return $this;
    }

    /**
     * @return Collection<int, StudentAttendance>
     */
    public function getStudentAttendances(): Collection
    {
        return $this->studentAttendances;
    }

    public function addStudentAttendance(StudentAttendance $studentAttendance): static
    {
        if (!$this->studentAttendances->contains($studentAttendance)) {
            $this->studentAttendances->add($studentAttendance);
            $studentAttendance->setUser($this);
        }

        return $this;
    }

    public function removeStudentAttendance(StudentAttendance $studentAttendance): static
    {
        if ($this->studentAttendances->removeElement($studentAttendance)) {
            // set the owning side to null (unless already changed)
            if ($studentAttendance->getUser() === $this) {
                $studentAttendance->setUser(null);
            }
        }

        return $this;
    }
}