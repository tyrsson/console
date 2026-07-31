<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl\Container;

use App\CommandHandler\Ddl\ColumnPluginManager;
use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Sql\Ddl\Column\BigInteger;
use PhpDb\Sql\Ddl\Column\Boolean;
use PhpDb\Sql\Ddl\Column\Date;
use PhpDb\Sql\Ddl\Column\Datetime;
use PhpDb\Sql\Ddl\Column\Decimal;
use PhpDb\Sql\Ddl\Column\Integer;
use PhpDb\Sql\Ddl\Column\Json;
use PhpDb\Sql\Ddl\Column\SmallInteger;
use PhpDb\Sql\Ddl\Column\Text;
use PhpDb\Sql\Ddl\Column\Timestamp;
use PhpDb\Sql\Ddl\Column\Varchar;
use Psr\Container\ContainerInterface;

final class ColumnPluginManagerFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): ColumnPluginManager {
        return new ColumnPluginManager($container, [
            'aliases'   => [
                'integer'       => Integer::class,
                'big_integer'   => BigInteger::class,
                'small_integer' => SmallInteger::class,
                'varchar'       => Varchar::class,
                'text'          => Text::class,
                'boolean'       => Boolean::class,
                'decimal'       => Decimal::class,
                'datetime'      => Datetime::class,
                'date'          => Date::class,
                'timestamp'     => Timestamp::class,
                'json'          => Json::class,
            ],
            'factories' => [
                Integer::class      => ColumnFactory::class,
                BigInteger::class   => ColumnFactory::class,
                SmallInteger::class => ColumnFactory::class,
                Boolean::class      => ColumnFactory::class,
                Datetime::class     => ColumnFactory::class,
                Date::class         => ColumnFactory::class,
                Timestamp::class    => ColumnFactory::class,
                Json::class         => ColumnFactory::class,
                Varchar::class      => LengthColumnFactory::class,
                Text::class         => LengthColumnFactory::class,
                Decimal::class      => PrecisionColumnFactory::class,
            ],
        ]);
    }
}
