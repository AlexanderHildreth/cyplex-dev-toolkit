<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Bridge\Doctrine\Types\UuidType;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Entity\OAuthClient;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['email'], message: 'Invalid email.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email = '';

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Please provide a username.')]
    #[Assert\Length(max: 150)]
    private string $username = '';

    /** @var string[] */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $passwordResetToken = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $passwordResetRequestedAt = null;

    /**
     * Store provider access tokens as a simple map: { provider: token }
     */
    // oauthTokens moved to dedicated oauth_clients table; column removed

    /**
     * @var Collection|OAuthClient[]
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: OAuthClient::class, cascade: ['persist', 'remove'])]
    private Collection $oauthClients;

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getPasswordResetToken(): ?string
    {
        return $this->passwordResetToken;
    }

    public function setPasswordResetToken(?string $token): self
    {
        $this->passwordResetToken = $token;
        return $this;
    }

    public function getPasswordResetRequestedAt(): ?\DateTimeInterface
    {
        return $this->passwordResetRequestedAt;
    }

    public function setPasswordResetRequestedAt(?\DateTimeInterface $dt): self
    {
        $this->passwordResetRequestedAt = $dt;
        return $this;
    }

    // oauth token access now stored in oauth_clients table

    public function __construct()
    {
        $this->oauthClients = new ArrayCollection();
    }

    /**
     * @return Collection|OAuthClient[]
     */
    public function getOauthClients(): Collection
    {
        return $this->oauthClients;
    }

    public function addOauthClient(OAuthClient $client): self
    {
        if (!$this->oauthClients->contains($client)) {
            $this->oauthClients->add($client);
            $client->setUser($this);
        }

        return $this;
    }

    public function removeOauthClient(OAuthClient $client): self
    {
        $this->oauthClients->removeElement($client);

        return $this;
    }

    /**
     * @return Collection|OAuthClient[]
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
