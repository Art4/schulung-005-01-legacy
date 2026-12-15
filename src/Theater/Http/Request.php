<?php

namespace Theater\Http;

final readonly class Request
{
    private string $path;

    public function __construct(string $uri, private string $method, private array $query, private array $form)
    {
        $this->path = parse_url($uri, PHP_URL_PATH) ?: '/';
    }

    public function path(): string
    {
        return $this->path;
    }
    public function method(): string
    {
        return $this->method;
    }
    public function query(): array
    {
        return $this->query;
    }
    public function form(): array
    {
        return $this->form;
    }
}
