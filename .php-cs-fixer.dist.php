<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return (new Config())
    ->setRules([
        '@PER-CS3x0' => true,
        'no_unused_imports' => true,
        'native_function_casing' => true,
        'magic_constant_casing' => true,
        'magic_method_casing' => true,
        'class_reference_name_casing' => true,
        'native_type_declaration_casing' => true,
        'integer_literal_case' => true,
        'no_whitespace_before_comma_in_array' => true,
        'trim_array_spaces' => true,
        'no_whitespace_in_empty_array' => true,
        'no_trailing_comma_in_singleline' => true,
        'no_multiline_whitespace_around_double_arrow' => true,
        'no_spaces_around_offset' => true,
        'object_operator_without_whitespace' => true,
        'no_singleline_whitespace_before_semicolons' => true,
        'space_after_semicolon' => true,
        'type_declaration_spaces' => true,
        'single_line_comment_spacing' => true,
        'include' => true,
        'no_leading_namespace_whitespace' => true,
        'no_empty_statement' => true,
        'no_empty_comment' => true,
        'no_empty_phpdoc' => true,
        'phpdoc_indent' => true,
        'phpdoc_trim' => true,
        'phpdoc_trim_consecutive_blank_line_separation' => true,
        'no_blank_lines_after_phpdoc' => true,
        'phpdoc_single_line_var_spacing' => true,
        'phpdoc_types' => true,
        'phpdoc_scalar' => true,
        'array_indentation' => false, // Not yet: 1 files
        'new_with_parentheses' => false, // Not yet: 1 files
        'single_line_empty_body' => false, // Not yet: 1 files
        'single_space_around_construct' => false, // Not yet: 1 files
        'ternary_operator_spaces' => false, // Not yet: 1 files
        'modifier_keywords' => false, // Not yet: 2 files
        'operator_linebreak' => false, // Not yet: 2 files
        'single_quote' => false, // Not yet: 2 files
        'no_multiple_statements_per_line' => false, // Not yet: 3 files
        'trailing_comma_in_multiline' => false, // Not yet: 6 files
        'binary_operator_spaces' => false, // Not yet: 7 files
        'control_structure_braces' => false, // Not yet: 7 files
        'method_argument_space' => false, // Not yet: 8 files
        'whitespace_after_comma_in_array' => false, // Not yet: 8 files
        'braces_position' => false, // Not yet: 9 files
        'array_syntax' => false, // Not yet: 10 files
        'statement_indentation' => false, // Not yet: 10 files
    ])
    ->setCacheFile('.php-cs-fixer.cache')
    ->setFinder(
        (new Finder())
            ->in(__DIR__ . '/src')
            ->name('*.php')
    );