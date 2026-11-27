<?php
namespace Core;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class Route
{
    public string $method;
    public string $pattern;
    public array $middleware;

    public function __construct(string $method, string $pattern, array $middleware = [])
    {
        $this->method = strtoupper($method);
        $this->pattern = $pattern;
        $this->middleware = $middleware;
    }
}