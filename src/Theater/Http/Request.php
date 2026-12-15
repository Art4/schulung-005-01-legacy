<?php

namespace Theater\Http;

final readonly class Request
{
    private string $path;

    /**
     * @param array<string, string> $query
     * @param array<string, string> $form
     */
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
    /** @return array<string, string> */
    public function query(): array
    {
        return $this->query;
    }

    /** @return array<string, string> */
    public function form(): array
    {
        return $this->form;
    }
}
