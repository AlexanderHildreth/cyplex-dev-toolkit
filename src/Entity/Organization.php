<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Bridge\Doctrine\Types\UuidType;
use App\Repository\OrganizationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Entity\OAuthClient;

#[ORM\Entity(repositoryClass: OrganizationRepository::class)]
#[ORM\Table(name: 'organizations')]
class Organization
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    /**
     * @var Collection|OAuthClient[]
     */
    #[ORM\OneToMany(mappedBy: 'organization', targetEntity: OAuthClient::class, cascade: ['persist', 'remove'])]
    private Collection $oauthClients;

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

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
}
