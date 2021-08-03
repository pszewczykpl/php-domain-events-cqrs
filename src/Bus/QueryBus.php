<?php

declare(strict_types=1);

namespace App\Bus;

use App\Attribute\QueryHandler;
use Closure;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

final class QueryBus
{
    /** @var array<string, Closure> */
    private array $handlers = [];

    /**
     * @param MiddlewareInterface[] $middlewares
     */
    public function __construct(
        private array $middlewares = [],
    ) {
    }

    public function register(object $handlerObject): void
    {
        $ref = new ReflectionClass($handlerObject);
        foreach ($ref->getMethods() as $method) {
            $attrs = $method->getAttributes(QueryHandler::class);
            if ($attrs === []) {
                continue;
            }

            /** @var QueryHandler $attr */
            $attr = $attrs[0]->newInstance();
            $queryClass = $attr->getQueryClass();

            if ($queryClass === null) {
                $params = $method->getParameters();
                if ($params === [] || !$params[0]->getType() instanceof ReflectionNamedType) {
                    throw new \InvalidArgumentException(
                        'QueryHandler method must declare a typed query parameter: ' . $method->getName()
                    );
                }
                /** @var ReflectionNamedType $type */
                $type = $params[0]->getType();
                $queryClass = $type->getName();
            }

            if (isset($this->handlers[$queryClass])) {
                throw new LogicException('Duplicate query handler for ' . $queryClass);
            }

            $this->handlers[$queryClass] = $method->getClosure($handlerObject);
        }
    }

    public function ask(object $query): mixed
    {
        $class = $query::class;
        if (!isset($this->handlers[$class])) {
            throw HandlerNotFoundException::forMessage($class);
        }

        $handler = $this->handlers[$class];
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            static fn (callable $next, MiddlewareInterface $mw): callable =>
                static fn (object $msg): mixed => $mw->handle($msg, $next),
            static fn (object $msg): mixed => $handler($msg),
        );

        return $pipeline($query);
    }
}
