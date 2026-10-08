<?php

namespace RolfsTravelGroup\PhpStanRules\Sql;

use PHPStan\Analyser\Scope;

final class SourceFile
{
    /**
     * The file the node is written in. Collected data is filed under the analysed class, which for trait
     * code is every class using the trait, so the trait's own file has to travel with the value.
     */
    public static function of(Scope $scope): string
    {
        return $scope->getTraitReflection()?->getFileName() ?? $scope->getFile();
    }
}
