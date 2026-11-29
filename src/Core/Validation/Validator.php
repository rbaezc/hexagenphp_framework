<?php
namespace HexaGen\Core\Validation;

use HexaGen\Core\Database\Grammar;

use HexaGen\Core\Database\DatabaseConnection;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules, array $messages = [], array $attributes = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $label    = $attributes[$field] ?? $field;
            $value    = $data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            // 'sometimes' — skip entire field if not present in data
            if (in_array('sometimes', $ruleList, true) && !array_key_exists($field, $data)) {
                continue;
            }

            // 'nullable' — if empty, skip remaining rules
            $nullable = in_array('nullable', $ruleList, true);

            foreach ($ruleList as $rule) {
                if ($rule === 'sometimes' || $rule === 'nullable') {
                    continue;
                }

                if ($rule === 'required') {
                    if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                        $this->addError($field, 'required', $label, [], $messages);
                        break;
                    }
                    continue;
                }

                // If empty and nullable, skip remaining rules
                if (($value === null || $value === '') && $nullable) {
                    break;
                }

                // Skip non-required rules on empty optional fields
                if ($value === null || $value === '') {
                    continue;
                }

                match (true) {
                    $rule === 'email'    => $this->validateEmail($field, $label, $value, $messages),
                    $rule === 'numeric'  => $this->validateNumeric($field, $label, $value, $messages),
                    $rule === 'integer'  => $this->validateInteger($field, $label, $value, $messages),
                    $rule === 'string'   => $this->validateString($field, $label, $value, $messages),
                    $rule === 'array'    => $this->validateArray($field, $label, $value, $messages),
                    $rule === 'boolean'  => $this->validateBoolean($field, $label, $value, $messages),
                    $rule === 'url'      => $this->validateUrl($field, $label, $value, $messages),
                    $rule === 'ip'       => $this->validateIp($field, $label, $value, $messages),
                    $rule === 'ipv4'     => $this->validateIpv4($field, $label, $value, $messages),
                    $rule === 'ipv6'     => $this->validateIpv6($field, $label, $value, $messages),
                    $rule === 'uuid'     => $this->validateUuid($field, $label, $value, $messages),
                    $rule === 'json'     => $this->validateJson($field, $label, $value, $messages),
                    $rule === 'accepted' => $this->validateAccepted($field, $label, $value, $messages),
                    $rule === 'confirmed'=> $this->validateConfirmed($field, $label, $value, $data, $messages),
                    $rule === 'date'     => $this->validateDate($field, $label, $value, 'Y-m-d', $messages),
                    str_starts_with($rule, 'min:')          => $this->validateMin($field, $label, $value, (float)substr($rule, 4), $messages),
                    str_starts_with($rule, 'max:')          => $this->validateMax($field, $label, $value, (float)substr($rule, 4), $messages),
                    str_starts_with($rule, 'size:')         => $this->validateSize($field, $label, $value, (int)substr($rule, 5), $messages),
                    str_starts_with($rule, 'between:')      => $this->validateBetween($field, $label, $value, substr($rule, 8), $messages),
                    str_starts_with($rule, 'digits:')       => $this->validateDigits($field, $label, $value, (int)substr($rule, 7), $messages),
                    str_starts_with($rule, 'digits_between:')=> $this->validateDigitsBetween($field, $label, $value, substr($rule, 15), $messages),
                    str_starts_with($rule, 'in:')           => $this->validateIn($field, $label, $value, substr($rule, 3), $messages),
                    str_starts_with($rule, 'not_in:')       => $this->validateNotIn($field, $label, $value, substr($rule, 7), $messages),
                    str_starts_with($rule, 'regex:')        => $this->validateRegex($field, $label, $value, substr($rule, 6), $messages),
                    str_starts_with($rule, 'date:')         => $this->validateDate($field, $label, $value, substr($rule, 5), $messages),
                    str_starts_with($rule, 'after:')        => $this->validateAfter($field, $label, $value, substr($rule, 6), $messages),
                    str_starts_with($rule, 'before:')       => $this->validateBefore($field, $label, $value, substr($rule, 7), $messages),
                    str_starts_with($rule, 'same:')         => $this->validateSame($field, $label, $value, substr($rule, 5), $data, $messages),
                    str_starts_with($rule, 'different:')    => $this->validateDifferent($field, $label, $value, substr($rule, 10), $data, $messages),
                    str_starts_with($rule, 'starts_with:')  => $this->validateStartsWith($field, $label, $value, substr($rule, 12), $messages),
                    str_starts_with($rule, 'ends_with:')    => $this->validateEndsWith($field, $label, $value, substr($rule, 10), $messages),
                    str_starts_with($rule, 'required_if:')  => $this->validateRequiredIf($field, $label, $value, substr($rule, 12), $data, $messages),
                    str_starts_with($rule, 'unique:')       => $this->validateUnique($field, $label, $value, substr($rule, 7), $messages),
                    str_starts_with($rule, 'exists:')       => $this->validateExists($field, $label, $value, substr($rule, 7), $messages),
                    default => null,
                };
            }
        }

        return empty($this->errors);
    }

    /**
     * Default messages (English). Translations live in lang/{locale}/validation.php;
     * a custom message passed to validate() always wins.
     */
    private const MESSAGES = [
        'required'       => 'The :attribute field is required.',
        'email'          => 'The :attribute field must be a valid email address.',
        'numeric'        => 'The :attribute field must be a number.',
        'integer'        => 'The :attribute field must be an integer.',
        'string'         => 'The :attribute field must be a string.',
        'array'          => 'The :attribute field must be an array.',
        'boolean'        => 'The :attribute field must be true or false.',
        'url'            => 'The :attribute field must be a valid URL.',
        'ip'             => 'The :attribute field must be a valid IP address.',
        'ipv4'           => 'The :attribute field must be a valid IPv4 address.',
        'ipv6'           => 'The :attribute field must be a valid IPv6 address.',
        'uuid'           => 'The :attribute field must be a valid UUID.',
        'json'           => 'The :attribute field must be a valid JSON string.',
        'accepted'       => 'The :attribute field must be accepted.',
        'confirmed'      => 'The :attribute field confirmation does not match.',
        'min'            => 'The :attribute field must be at least :min.',
        'max'            => 'The :attribute field must not be greater than :max.',
        'size'           => 'The :attribute field must be exactly :size.',
        'between'        => 'The :attribute field must be between :min and :max.',
        'digits'         => 'The :attribute field must be :digits digits.',
        'digits_between' => 'The :attribute field must be between :min and :max digits.',
        'in'             => 'The :attribute field must be one of: :values.',
        'not_in'         => 'The selected :attribute is not allowed.',
        'regex'          => 'The :attribute field format is invalid.',
        'date'           => 'The :attribute field must be a valid date (format: :format).',
        'after'          => 'The :attribute field must be a date after :date.',
        'before'         => 'The :attribute field must be a date before :date.',
        'same'           => 'The :attribute field must match :other.',
        'different'      => 'The :attribute field must be different from :other.',
        'starts_with'    => 'The :attribute field must start with one of: :values.',
        'ends_with'      => 'The :attribute field must end with one of: :values.',
        'required_if'    => 'The :attribute field is required when :other is :value.',
        'unique'         => 'The :attribute has already been taken.',
        'exists'         => 'The selected :attribute is invalid.',
        'invalid_rule'   => 'Invalid :rule rule configuration for :attribute.',
    ];

    private function addError(string $field, string $rule, string $label, array $params, array $messages, ?string $messageKey = null): void
    {
        $messageKey ??= $rule;
        $custom = $messages["{$field}.{$rule}"] ?? $messages[$field] ?? null;

        if ($custom !== null) {
            $message = $custom;
        } else {
            $translated = \HexaGen\Core\I18n\Translator::trans("validation.{$messageKey}");
            $message = $translated !== "validation.{$messageKey}"
                ? $translated
                : (self::MESSAGES[$messageKey] ?? 'The :attribute field is invalid.');
        }

        // strtr() replaces the longest placeholder first (:values before :value).
        $replace = [];
        foreach (['attribute' => $label] + $params as $name => $value) {
            $replace[':' . $name] = (string) $value;
        }

        $this->errors[$field][] = strtr($message, $replace);
    }

    private function validateEmail(string $f, string $l, mixed $v, array $m): void
    {
        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->addError($f, 'email', $l, [], $m);
        }
    }

    private function validateNumeric(string $f, string $l, mixed $v, array $m): void
    {
        if (!is_numeric($v)) {
            $this->addError($f, 'numeric', $l, [], $m);
        }
    }

    private function validateInteger(string $f, string $l, mixed $v, array $m): void
    {
        if (filter_var($v, FILTER_VALIDATE_INT) === false) {
            $this->addError($f, 'integer', $l, [], $m);
        }
    }

    private function validateString(string $f, string $l, mixed $v, array $m): void
    {
        if (!is_string($v)) {
            $this->addError($f, 'string', $l, [], $m);
        }
    }

    private function validateArray(string $f, string $l, mixed $v, array $m): void
    {
        if (!is_array($v)) {
            $this->addError($f, 'array', $l, [], $m);
        }
    }

    private function validateBoolean(string $f, string $l, mixed $v, array $m): void
    {
        if (!in_array($v, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
            $this->addError($f, 'boolean', $l, [], $m);
        }
    }

    private function validateUrl(string $f, string $l, mixed $v, array $m): void
    {
        if (!filter_var($v, FILTER_VALIDATE_URL)) {
            $this->addError($f, 'url', $l, [], $m);
        }
    }

    private function validateIp(string $f, string $l, mixed $v, array $m): void
    {
        if (!filter_var($v, FILTER_VALIDATE_IP)) {
            $this->addError($f, 'ip', $l, [], $m);
        }
    }

    private function validateIpv4(string $f, string $l, mixed $v, array $m): void
    {
        if (!filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $this->addError($f, 'ipv4', $l, [], $m);
        }
    }

    private function validateIpv6(string $f, string $l, mixed $v, array $m): void
    {
        if (!filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $this->addError($f, 'ipv6', $l, [], $m);
        }
    }

    private function validateUuid(string $f, string $l, mixed $v, array $m): void
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string)$v)) {
            $this->addError($f, 'uuid', $l, [], $m);
        }
    }

    private function validateJson(string $f, string $l, mixed $v, array $m): void
    {
        json_decode((string)$v);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->addError($f, 'json', $l, [], $m);
        }
    }

    private function validateAccepted(string $f, string $l, mixed $v, array $m): void
    {
        if (!in_array($v, ['yes', 'on', '1', 1, true, 'true'], true)) {
            $this->addError($f, 'accepted', $l, [], $m);
        }
    }

    private function validateConfirmed(string $f, string $l, mixed $v, array $data, array $m): void
    {
        if ($v !== ($data[$f . '_confirmation'] ?? null)) {
            $this->addError($f, 'confirmed', $l, [], $m);
        }
    }

    private function validateMin(string $f, string $l, mixed $v, float $min, array $m): void
    {
        $fail = is_numeric($v) ? ((float)$v < $min) : (mb_strlen((string)$v) < $min);
        if ($fail) {
            $this->addError($f, 'min', $l, ['min' => $min], $m);
        }
    }

    private function validateMax(string $f, string $l, mixed $v, float $max, array $m): void
    {
        $fail = is_numeric($v) ? ((float)$v > $max) : (mb_strlen((string)$v) > $max);
        if ($fail) {
            $this->addError($f, 'max', $l, ['max' => $max], $m);
        }
    }

    private function validateSize(string $f, string $l, mixed $v, int $size, array $m): void
    {
        $actual = is_array($v) ? count($v) : (is_numeric($v) ? (float)$v : mb_strlen((string)$v));
        if ($actual !== $size) {
            $this->addError($f, 'size', $l, ['size' => $size], $m);
        }
    }

    private function validateBetween(string $f, string $l, mixed $v, string $params, array $m): void
    {
        [$min, $max] = array_map('floatval', explode(',', $params, 2));
        $actual = is_numeric($v) ? (float)$v : mb_strlen((string)$v);
        if ($actual < $min || $actual > $max) {
            $this->addError($f, 'between', $l, ['min' => $min, 'max' => $max], $m);
        }
    }

    private function validateDigits(string $f, string $l, mixed $v, int $n, array $m): void
    {
        if (!preg_match('/^\d{' . $n . '}$/', (string)$v)) {
            $this->addError($f, 'digits', $l, ['digits' => $n], $m);
        }
    }

    private function validateDigitsBetween(string $f, string $l, mixed $v, string $params, array $m): void
    {
        [$min, $max] = explode(',', $params, 2);
        if (!preg_match('/^\d{' . (int)$min . ',' . (int)$max . '}$/', (string)$v)) {
            $this->addError($f, 'digits_between', $l, ['min' => $min, 'max' => $max], $m);
        }
    }

    private function validateIn(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $allowed = explode(',', $params);
        if (!in_array((string)$v, $allowed, true)) {
            $this->addError($f, 'in', $l, ['values' => implode(', ', $allowed)], $m);
        }
    }

    private function validateNotIn(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $forbidden = explode(',', $params);
        if (in_array((string)$v, $forbidden, true)) {
            $this->addError($f, 'not_in', $l, [], $m);
        }
    }

    private function validateRegex(string $f, string $l, mixed $v, string $pattern, array $m): void
    {
        if (!preg_match($pattern, (string)$v)) {
            $this->addError($f, 'regex', $l, [], $m);
        }
    }

    private function validateDate(string $f, string $l, mixed $v, string $format, array $m): void
    {
        $d = \DateTime::createFromFormat($format, (string)$v);
        if (!$d || $d->format($format) !== (string)$v) {
            $this->addError($f, 'date', $l, ['format' => $format], $m);
        }
    }

    private function validateAfter(string $f, string $l, mixed $v, string $date, array $m): void
    {
        $after = strtotime($date);
        $val   = strtotime((string)$v);
        if ($val === false || $after === false || $val <= $after) {
            $this->addError($f, 'after', $l, ['date' => $date], $m);
        }
    }

    private function validateBefore(string $f, string $l, mixed $v, string $date, array $m): void
    {
        $before = strtotime($date);
        $val    = strtotime((string)$v);
        if ($val === false || $before === false || $val >= $before) {
            $this->addError($f, 'before', $l, ['date' => $date], $m);
        }
    }

    private function validateSame(string $f, string $l, mixed $v, string $other, array $data, array $m): void
    {
        if ($v !== ($data[$other] ?? null)) {
            $this->addError($f, 'same', $l, ['other' => $other], $m);
        }
    }

    private function validateDifferent(string $f, string $l, mixed $v, string $other, array $data, array $m): void
    {
        if ($v === ($data[$other] ?? null)) {
            $this->addError($f, 'different', $l, ['other' => $other], $m);
        }
    }

    private function validateStartsWith(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $prefixes = explode(',', $params);
        foreach ($prefixes as $prefix) {
            if (str_starts_with((string)$v, $prefix)) return;
        }
        $this->addError($f, 'starts_with', $l, ['values' => str_replace(',', ', ', $params)], $m);
    }

    private function validateEndsWith(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $suffixes = explode(',', $params);
        foreach ($suffixes as $suffix) {
            if (str_ends_with((string)$v, $suffix)) return;
        }
        $this->addError($f, 'ends_with', $l, ['values' => str_replace(',', ', ', $params)], $m);
    }

    private function validateRequiredIf(string $f, string $l, mixed $v, string $params, array $data, array $m): void
    {
        [$otherField, $otherValue] = explode(',', $params, 2);
        if (isset($data[$otherField]) && (string)$data[$otherField] === $otherValue) {
            if ($v === null || $v === '') {
                $this->addError($f, 'required_if', $l, ['other' => $otherField, 'value' => $otherValue], $m);
            }
        }
    }

    private function validateUnique(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $parts  = explode(',', $params);
        $table  = $parts[0] ?? '';
        $column = $parts[1] ?? $f;
        $except = $parts[2] ?? null; // ID to ignore (for updates)
        $exceptColumn = $parts[3] ?? 'id';

        if (!$table || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)
            || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            $this->addError($f, 'unique', $l, ['rule' => 'unique'], $m, 'invalid_rule');
            return;
        }

        try {
            $pdo  = (new DatabaseConnection())->getPdo();
            $sql  = "SELECT COUNT(*) FROM " . Grammar::wrapFor($pdo, $table) . " WHERE " . Grammar::wrapFor($pdo, $column) . " = :val";
            $bind = [':val' => $v];

            if ($except !== null && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $exceptColumn)) {
                $sql   .= " AND " . Grammar::wrapFor($pdo, $exceptColumn) . " != :except";
                $bind[':except'] = $except;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($bind);
            if ((int)$stmt->fetchColumn() > 0) {
                $this->addError($f, 'unique', $l, [], $m, 'unique');
            }
        } catch (\Throwable) {}
    }

    private function validateExists(string $f, string $l, mixed $v, string $params, array $m): void
    {
        $parts  = explode(',', $params);
        $table  = $parts[0] ?? '';
        $column = $parts[1] ?? $f;

        if (!$table || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)
            || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            $this->addError($f, 'exists', $l, ['rule' => 'exists'], $m, 'invalid_rule');
            return;
        }

        try {
            $pdo  = (new DatabaseConnection())->getPdo();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM " . Grammar::wrapFor($pdo, $table) . " WHERE " . Grammar::wrapFor($pdo, $column) . " = :val");
            $stmt->execute([':val' => $v]);
            if ((int)$stmt->fetchColumn() === 0) {
                $this->addError($f, 'exists', $l, [], $m, 'exists');
            }
        } catch (\Throwable) {}
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
