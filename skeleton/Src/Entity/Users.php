<?php

use Core\Entity\Entity;

class Users extends Entity
{
    // The password is never here: it must be hashed first
    protected array $fillable = ['username', 'email', 'role', 'active'];

    private ?int $id = null;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'member';
    private int $active = 1;
    private ?DateTime $created_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }
    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getUsername(): string
    {
        return $this->username;
    }
    public function setUsername(string $username): self
    {
        $this->username = trim($username);
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
    public function setEmail(string $email): self
    {
        $this->email = trim($email);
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

    public function getRole(): string
    {
        return $this->role;
    }
    public function setRole(string $role): self
    {
        $this->role = $role;
        return $this;
    }

    public function getActive(): int
    {
        return $this->active;
    }
    public function setActive(int $active): self
    {
        $this->active = $active;
        return $this;
    }

    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }
    public function setCreatedAt(DateTime $created_at): self
    {
        $this->created_at = $created_at;
        return $this;
    }
}
