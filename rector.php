<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/protected/humhub',
    ])
    ->withSkip([
        \Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector::class,
        // add native types to public and protected methods, which modules override - enabled one by one
        \Rector\DeadCode\Rector\FunctionLike\NarrowWideUnionReturnTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassLike\AddVoidReturnTypeWhereNoReturnRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\AddMethodCallBasedStrictParamTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeFromPropertyTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationBasedOnParentClassMethodRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeFromTryCatchTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstAndStrictReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanStrictReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\KnownMagicClassMethodTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictScalarReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnNullableTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnDirectArrayRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnNewRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictConstantReturnRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictFluentReturnRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNativeCallRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNewArrayRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictParamRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedCallRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedPropertyRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\ReturnUnionTypeRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\StrictArrayParamDimFetchRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictScalarReturnsRector::class,
        \Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictStringReturnsRector::class,
        \Rector\TypeDeclaration\Rector\Class_\ReturnTypeFromStrictTernaryRector::class,
        \Rector\DeadCode\Rector\StaticCall\RemoveParentCallWithoutParentRector::class,
        \Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector::class,
        // addUser() takes a user id too, despite its docblock
        \Rector\DeadCode\Rector\If_\RemoveDeadInstanceOfRector::class => [
            __DIR__ . '/protected/humhub/modules/user/models/Group.php',
        ],
        \Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector::class => [
            __DIR__ . '/protected/humhub/modules/space/tests/codeception/functional/MailInviteCest.php',
        ],
        __DIR__ . '/protected/humhub/config/*',
        __DIR__ . '/protected/humhub/messages/*',
        __DIR__ . '/protected/humhub/modules/*/messages/*',
        __DIR__ . '/protected/humhub/modules/*/config.php',
    ])
    ->withPhpSets()
    ->withPreparedSets(deadCode: true, typeDeclarations: true)
    ->withCodeQualityLevel(0)
    ->withRules([
        \Rector\CodeQuality\Rector\FunctionLike\SimplifyUselessVariableRector::class,
        \Rector\CodeQuality\Rector\Identical\SimplifyBoolIdenticalTrueRector::class,
        \Rector\Instanceof_\Rector\Ternary\FlipNegatedTernaryInstanceofRector::class,
        \humhub\libs\rector\ForceExplicitNullableParamRector::class,
    ])
    ->withRules([
        \Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector::class,
        \Rector\EarlyReturn\Rector\If_\RemoveAlwaysElseRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\ClassMethod\DataProviderArrayItemsNewLinedRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertCompareOnCountableWithMethodToAssertCountRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertComparisonToSpecificMethodRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEmptyNullableObjectToAssertInstanceofRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsToSameRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertFalseStrposToContainsRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertInstanceOfComparisonRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertNotOperatorRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertSameBoolNullToSpecificMethodRector::class,
        \Rector\PHPUnit\CodeQuality\Rector\MethodCall\FlipAssertRector::class,
    ])
    ->withConfiguredRule(
        RenameClassRector::class,
        [
            //'OldNamespace\\OldClass' => 'NewNamespace\\NewClass',
        ],
    );
