<?php
/**
 * OpenFrame — Business Rules Engine
 * ---------------------------------
 * Evaluates declarative conditions against a controlled context without
 * executing arbitrary PHP or SQL. Rules are stored as nested arrays/JSON.
 *
 * A rule is either a group:
 *   ['op' => 'and'|'or', 'rules' => [ <rule>, ... ]]
 * or a single condition:
 *   ['field' => 'record.amount', 'operator' => 'gt', 'value' => 100]
 *
 * Field paths use dot notation against the context, e.g.:
 *   record.amount, record.<custom_field_key>, vars.request_amount,
 *   user.level, requester.id, task.id, instance.status
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * The whitelist of supported operators.
 *
 * @return array
 */
function rules_operators()
{
    return array(
        'eq', 'ne', 'gt', 'lt', 'gte', 'lte',
        'contains', 'ncontains', 'starts', 'ends',
        'empty', 'nempty', 'in', 'nin', 'between',
    );
}

/**
 * Resolve a dot-notated field path inside the context.
 *
 * @param string $path
 * @param array  $context
 * @return mixed|null
 */
function rules_field_value($path, array $context)
{
    $path = trim((string) $path);
    if ($path === '') {
        return null;
    }
    if (strpos($path, '.') === false) {
        return array_key_exists($path, $context) ? $context[$path] : null;
    }
    $node = $context;
    foreach (explode('.', $path) as $part) {
        if (is_array($node) && array_key_exists($part, $node)) {
            $node = $node[$part];
        } else {
            return null;
        }
    }
    return $node;
}

/**
 * Validate a rule structure. Returns an array of error strings (empty = ok).
 *
 * @param mixed $rule
 * @return array
 */
function rules_validate($rule)
{
    $errors = array();

    if ($rule === null || $rule === '') {
        return $errors; // empty rule = always true
    }
    if (!is_array($rule)) {
        $errors[] = 'Rule must be an array or object.';
        return $errors;
    }

    if (isset($rule['op'])) {
        if (!in_array($rule['op'], array('and', 'or'), true)) {
            $errors[] = "Unknown group operator '{$rule['op']}' (use and/or).";
        }
        $subs = isset($rule['rules']) && is_array($rule['rules']) ? $rule['rules'] : array();
        if (empty($subs)) {
            $errors[] = "Group '{$rule['op']}' has no rules.";
        }
        foreach ($subs as $sub) {
            foreach (rules_validate($sub) as $e) {
                $errors[] = $e;
            }
        }
        return $errors;
    }

    // single condition
    if (!array_key_exists('field', $rule) || (string) $rule['field'] === '') {
        $errors[] = 'Condition is missing a field.';
    }
    $op = isset($rule['operator']) ? (string) $rule['operator'] : 'eq';
    if (!in_array($op, rules_operators(), true)) {
        $errors[] = "Unknown operator '$op'.";
    }
    if (in_array($op, array('in', 'nin', 'between'), true)
        && (!isset($rule['value']) || !is_array($rule['value']))) {
        $errors[] = "Operator '$op' requires an array value.";
    }

    return $errors;
}

/**
 * Evaluate a single operator against actual/value.
 *
 * @param string $op
 * @param mixed  $actual
 * @param mixed  $value
 * @return bool
 */
function rules_apply_operator($op, $actual, $value)
{
    switch ($op) {
        case 'eq':
            return rules_eq($actual, $value);
        case 'ne':
            return !rules_eq($actual, $value);
        case 'gt':
            return rules_cmp($actual, $value) > 0;
        case 'lt':
            return rules_cmp($actual, $value) < 0;
        case 'gte':
            return rules_cmp($actual, $value) >= 0;
        case 'lte':
            return rules_cmp($actual, $value) <= 0;
        case 'contains':
            return rules_contains($actual, $value);
        case 'ncontains':
            return !rules_contains($actual, $value);
        case 'starts':
            return is_string($actual) && is_scalar($value) && strncmp($actual, (string) $value, strlen((string) $value)) === 0;
        case 'ends':
            if (!is_string($actual) || !is_scalar($value)) {
                return false;
            }
            $v = (string) $value;
            return $v !== '' && substr($actual, -strlen($v)) === $v;
        case 'empty':
            return rules_empty($actual);
        case 'nempty':
            return !rules_empty($actual);
        case 'in':
            return is_array($value) && in_array($actual, $value, false) || (is_string($actual) && is_array($value) && in_array($actual, $value, false));
        case 'nin':
            return is_array($value) && !in_array($actual, $value, false);
        case 'between':
            if (!is_array($value) || count($value) < 2) {
                return false;
            }
            return rules_cmp($actual, $value[0]) >= 0 && rules_cmp($actual, $value[1]) <= 0;
    }
    return false;
}

/**
 * Loose equality with numeric awareness.
 */
function rules_eq($actual, $value)
{
    if ($actual === null || $value === null) {
        return $actual === $value;
    }
    if (is_numeric($actual) && is_numeric($value)) {
        return (float) $actual === (float) $value;
    }
    if (is_array($actual) || is_array($value)) {
        return $actual == $value;
    }
    return (string) $actual === (string) $value;
}

/**
 * Compare actual vs value (-1, 0, 1). Numeric-aware.
 */
function rules_cmp($actual, $value)
{
    if (is_numeric($actual) && is_numeric($value)) {
        $a = (float) $actual;
        $b = (float) $value;
        return $a < $b ? -1 : ($a > $b ? 1 : 0);
    }
    $a = (string) $actual;
    $b = (string) $value;
    return strcmp($a, $b);
}

/**
 * Contains: substring (strings) or member (arrays).
 */
function rules_contains($actual, $value)
{
    if (is_array($actual)) {
        return in_array($value, $actual, false);
    }
    return is_string($actual) && is_scalar($value) && mb_strpos($actual, (string) $value) !== false;
}

/**
 * Empty check: null, '', empty array.
 */
function rules_empty($actual)
{
    if ($actual === null) {
        return true;
    }
    if (is_array($actual)) {
        return empty($actual);
    }
    return (string) $actual === '';
}

/**
 * Evaluate a rule against a context.
 *
 * @param mixed $rule       array structure, or null/'' (passes)
 * @param array $context    dot-notated values (record, vars, user, ...)
 * @return bool
 */
function rules_evaluate($rule, array $context = array())
{
    if (!is_array($rule) || $rule === array()) {
        return true;
    }

    if (isset($rule['op'])) {
        $subs = isset($rule['rules']) && is_array($rule['rules']) ? $rule['rules'] : array();
        if ($rule['op'] === 'and') {
            foreach ($subs as $sub) {
                if (!rules_evaluate($sub, $context)) {
                    return false;
                }
            }
            return true;
        }
        foreach ($subs as $sub) {
            if (rules_evaluate($sub, $context)) {
                return true;
            }
        }
        return false;
    }

    $field = isset($rule['field']) ? (string) $rule['field'] : '';
    $op = isset($rule['operator']) ? (string) $rule['operator'] : 'eq';
    $value = array_key_exists('value', $rule) ? $rule['value'] : null;
    $actual = rules_field_value($field, $context);

    return rules_apply_operator($op, $actual, $value);
}

/**
 * Convenience: evaluate against a record (custom fields merged) — builds a
 * context with record fields directly addressable.
 *
 * @param mixed $rule
 * @param array $record   business record row with 'fields' map
 * @param array $extra    additional context (vars, user, requester, ...)
 * @return bool
 */
function rules_evaluate_record($rule, array $record = array(), array $extra = array())
{
    $fields = isset($record['fields']) && is_array($record['fields']) ? $record['fields'] : array();
    $context = array(
        'record' => array_merge($record, $fields),
        'fields' => $fields,
    );
    foreach ($extra as $k => $v) {
        $context[$k] = $v;
    }
    return rules_evaluate($rule, $context);
}
