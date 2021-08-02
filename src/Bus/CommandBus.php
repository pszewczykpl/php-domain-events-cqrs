<?php

declare(strict_types=1);

namespace App\Bus;

use App\Attribute\CommandHandler;
use Closure;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

final class CommandBus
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
            $attrs = $method->getAttributes(CommandHandler::class);
            if ($attrs === []) {
                continue;
            }

            /** @var CommandHandler $attr */
            $attr = $attrs[0]->newInstance();
            $commandClass = $attr->getCommandClass();

            if ($commandClass === null) {
                $params = $method->getParameters();
                if ($params === [] || !$params[0]->getType() instanceof ReflectionNamedType) {
                    throw new \InvalidArgumentException(
                        'CommandHandler method must declare a typed command parameter: ' . $method->getName()
                    );
                }
                /** @var ReflectionNamedType $type */
                $type = $params[0]->getType();
                $commandClass = $type->getName();
            }

            if (isset($this->handlers[$commandClass])) {
                throw new LogicException('Duplicate command handler for ' . $commandClass);
            }

            $this->handlers[$commandClass] = $method->getClosure($handlerObject);
        }
    }

    public function dispatch(object $command): mixed
    {
        $class = $command::class;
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

        return $pipeline($command);
    }
}
