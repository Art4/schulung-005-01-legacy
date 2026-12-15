<?php

namespace Theater\Http;

final class Request
{
    private readonly string $path;

    public function __construct(string $uri, private readonly string $method, private readonly array $query, private readonly array $form)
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
