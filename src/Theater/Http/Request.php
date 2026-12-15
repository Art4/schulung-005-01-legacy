<?php

namespace Theater\Http;

final class Request
{
    private string $path;
    private string $method;
    private array $query;
    private array $form;

    public function __construct(string $uri, string $method, array $query, array $form)
    {
        $this->path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $this->method = $method;
        $this->query = $query;
        $this->form = $form;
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
