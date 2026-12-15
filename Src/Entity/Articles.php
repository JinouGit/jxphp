<?php

use Core\Entity\Entity;

class Articles extends Entity
{
    protected array $fillable = ['title', 'content', 'published'];
    
    private ?int $id = null;
    private string $title = '';
    private ?string $content = null;
    private int $published = 0;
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

    public function getTitle(): string
    {
        return $this->title;
    }
    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }
    public function setContent(?string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getPublished(): int
    {
        return $this->published;
    }
    public function setPublished(int $published): self
    {
        $this->published = $published;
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
