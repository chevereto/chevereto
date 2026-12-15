<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Rector\Config\RectorConfig;
use Rector\Php70\Rector\Assign\ListSplitStringRector;
use Rector\Php70\Rector\Break_\BreakNotInLoopOrSwitchToReturnRector;
use Rector\Php70\Rector\ClassMethod\Php4ConstructorRector;
use Rector\Php70\Rector\FuncCall\CallUserMethodRector;
use Rector\Php70\Rector\FuncCall\EregToPregMatchRector;
use Rector\Php70\Rector\List_\EmptyListRector;
use Rector\Php70\Rector\StaticCall\StaticCallOnNonStaticToInstanceCallRector;
use Rector\Php70\Rector\Variable\WrapVariableVariableNameInCurlyBracesRector;
use Rector\Php71\Rector\Assign\AssignArrayToStringRector;
use Rector\Php71\Rector\BinaryOp\BinaryOpBetweenNumberAndStringRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php72\Rector\Assign\ListEachRector;
use Rector\Php72\Rector\Assign\ReplaceEachAssignmentWithKeyCurrentRector;
use Rector\Php72\Rector\FuncCall\CreateFunctionToAnonymousFunctionRector;
use Rector\Php72\Rector\FuncCall\GetClassOnNullRector;
use Rector\Php72\Rector\FuncCall\ParseStrWithResultArgumentRector;
use Rector\Php72\Rector\FuncCall\StringsAssertNakedRector;
use Rector\Php72\Rector\Unset_\UnsetCastRector;
use Rector\Php72\Rector\While_\WhileEachToForeachRector;
use Rector\Php73\Rector\ConstFetch\SensitiveConstantNameRector;
use Rector\Php73\Rector\FuncCall\RegexDashEscapeRector;
use Rector\Php73\Rector\FuncCall\SensitiveDefineRector;
use Rector\Php73\Rector\FuncCall\StringifyStrNeedlesRector;
use Rector\Php74\Rector\ArrayDimFetch\CurlyToSquareBracketArrayStringRector;
use Rector\Php74\Rector\Double\RealToFloatTypeCastRector;
use Rector\Php74\Rector\FuncCall\ArrayKeyExistsOnPropertyRector;
use Rector\Php74\Rector\FuncCall\FilterVarToAddSlashesRector;
use Rector\Php74\Rector\FuncCall\HebrevcToNl2brHebrevRector;
use Rector\Php74\Rector\FuncCall\MbStrrposEncodingArgumentPositionRector;
use Rector\Php74\Rector\FuncCall\MoneyFormatToNumberFormatRector;
use Rector\Php74\Rector\FuncCall\RestoreIncludePathToIniRestoreRector;
use Rector\Php74\Rector\StaticCall\ExportToReflectionFunctionRector;
use Rector\Php74\Rector\Ternary\ParenthesizeNestedTernaryRector;
use Rector\ValueObject\PhpVersion;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->paths([__DIR__]);
    $rectorConfig->skip([__DIR__ . '/vendor']);
    $rectorConfig->phpVersion(PhpVersion::PHP_83);
    $rectorConfig->rules([
        // Removed / fatal in 7.x
        Php4ConstructorRector::class,
        EregToPregMatchRector::class,
        CallUserMethodRector::class,
        BreakNotInLoopOrSwitchToReturnRector::class,
        EmptyListRector::class,
        ListSplitStringRector::class,
        WrapVariableVariableNameInCurlyBracesRector::class,
        AssignArrayToStringRector::class,
        GetClassOnNullRector::class,
        RegexDashEscapeRector::class,
        // Removed / fatal / TypeError in 8.0
        WhileEachToForeachRector::class,
        ListEachRector::class,
        ReplaceEachAssignmentWithKeyCurrentRector::class,
        CreateFunctionToAnonymousFunctionRector::class,
        UnsetCastRector::class,
        RealToFloatTypeCastRector::class,
        CurlyToSquareBracketArrayStringRector::class,
        ParenthesizeNestedTernaryRector::class,
        ParseStrWithResultArgumentRector::class,
        StringsAssertNakedRector::class,
        ArrayKeyExistsOnPropertyRector::class,
        MbStrrposEncodingArgumentPositionRector::class,
        MoneyFormatToNumberFormatRector::class,
        HebrevcToNl2brHebrevRector::class,
        RestoreIncludePathToIniRestoreRector::class,
        FilterVarToAddSlashesRector::class,
        ExportToReflectionFunctionRector::class,
        SensitiveDefineRector::class,
        SensitiveConstantNameRector::class,
        StringifyStrNeedlesRector::class,
        StaticCallOnNonStaticToInstanceCallRector::class,
        BinaryOpBetweenNumberAndStringRector::class,
        RemoveExtraParametersRector::class,
    ]);
};
