<?php
namespace Contabipro\ApiV1;

use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;

final class DIFactory
{
    /**
     * Constrói e retorna o container PSR-11 da aplicação.
     */
    public static function build(): ContainerInterface
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(__DIR__ . '/DIDefinitions.php');

        return $builder->build();
    }
}