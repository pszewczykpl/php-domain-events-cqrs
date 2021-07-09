<?php

declare(strict_types=1);

namespace App\Bus;

use App\Attribute\CommandHandler;
use Closure;
use ReflectionClass;
use ReflectionNamedType;

final class CommandBus
{
    /** @var array<string, Closure> */
    private array $handlers = [];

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

            $this->handlers[$commandClass] = $method->getClosure($handlerObject);
        }
    }

    public function dispatch(object $command): mixed
    {
        $class = $command::class;
        if (!isset($this->handlers[$class])) {
            throw HandlerNotFoundException::forMessage($class);
        }

        return ($this->handlers[$class])($command);
    }
}
